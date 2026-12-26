<?php

namespace Tests\Feature;

use App\Models\ManagementApiKey;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryCoverTest extends TestCase
{
    use RefreshDatabase;

    private MediaStorageSource $source;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->source = MediaStorageSource::create([
            'name' => '封面测试目录',
            'driver' => 'local',
            'root_path' => sys_get_temp_dir(),
            'is_enabled' => true,
            'is_read_only' => true,
        ]);

        $admin = User::factory()->systemAdmin()->create();
        $this->token = ManagementApiKey::issue($admin, 'cover test')['token'];
    }

    public function test_manual_cover_wins_only_when_it_is_active_not_missing_and_has_a_thumbnail(): void
    {
        $gallery = $this->gallery();
        $manual = $this->resource($gallery, ['title' => '手动封面', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '更新的自动封面', 'has_thumb' => true]);
        $gallery->update(['cover_media_resource_id' => $manual->id]);

        $card = $this->nativeCard($gallery);

        $this->assertSame('manual', $card->cover_mode);
        $this->assertCount(1, $card->cover_items);
        $this->assertSame($manual->id, $card->cover_items[0]['id']);
        $this->assertSame('手动封面', $card->cover_items[0]['title']);
    }

    public function test_invalid_manual_cover_falls_back_to_auto_and_never_exposes_the_stale_resource(): void
    {
        $gallery = $this->gallery();
        $auto = $this->resource($gallery, ['title' => '可用自动封面', 'has_thumb' => true]);
        $archived = $this->resource($gallery, [
            'title' => '归档手动封面', 'status' => 'archived', 'has_thumb' => true,
        ]);
        $gallery->update(['cover_media_resource_id' => $archived->id]);

        $card = $this->nativeCard($gallery);

        $this->assertSame('fallback', $card->cover_mode);
        $this->assertSame([$auto->id], collect($card->cover_items)->pluck('id')->all());
        $this->assertNull($card->cover_media_resource_id);
        $this->assertNull($card->coverResource);

        $response = $this->managementGet('galleries/'.$gallery->id)->assertOk();
        $response->assertJsonPath('data.cover_mode', 'fallback')
            ->assertJsonPath('data.cover_media_resource_id', null)
            ->assertJsonPath('data.cover_resource', null);
        $this->assertStringNotContainsString('归档手动封面', $response->getContent());
    }

    public function test_cross_gallery_manual_cover_is_ignored(): void
    {
        $gallery = $this->gallery();
        $otherGallery = $this->gallery();
        $auto = $this->resource($gallery, ['title' => '本图库封面', 'has_thumb' => true]);
        $foreign = $this->resource($otherGallery, ['title' => '其它图库封面', 'has_thumb' => true]);
        $gallery->update(['cover_media_resource_id' => $foreign->id]);

        $card = $this->nativeCard($gallery);

        $this->assertSame('fallback', $card->cover_mode);
        $this->assertSame([$auto->id], collect($card->cover_items)->pluck('id')->all());
        $this->assertNull($card->cover_media_resource_id);
        $this->assertNull($card->coverResource);
    }

    public function test_auto_cover_uses_newest_thumbnail_when_fewer_than_four_are_available(): void
    {
        $gallery = $this->gallery();
        $first = $this->resource($gallery, ['title' => '第一张', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '第二张', 'has_thumb' => true]);
        $newest = $this->resource($gallery, ['title' => '第三张', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '归档', 'status' => 'archived', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '缺失', 'index_status' => 'missing', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '无缩略图', 'has_thumb' => false]);
        $this->resource($this->gallery(), ['title' => '跨图库', 'has_thumb' => true]);

        $card = $this->nativeCard($gallery);

        $this->assertSame('auto', $card->cover_mode);
        $this->assertCount(1, $card->cover_items);
        $this->assertSame($newest->id, $card->cover_items[0]['id']);
        $this->assertNotSame($first->id, $card->cover_items[0]['id']);
    }

    public function test_auto_cover_uses_four_newest_thumbnails_for_the_album_mosaic(): void
    {
        $gallery = $this->gallery();
        $this->resource($gallery, ['title' => '第 1 张', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '第 2 张', 'has_thumb' => true]);
        $third = $this->resource($gallery, ['title' => '第 3 张', 'has_thumb' => true]);
        $fourth = $this->resource($gallery, ['title' => '第 4 张', 'has_thumb' => true]);
        $fifth = $this->resource($gallery, ['title' => '第 5 张', 'has_thumb' => true]);
        $sixth = $this->resource($gallery, ['title' => '第 6 张', 'has_thumb' => true]);

        $card = $this->nativeCard($gallery);

        $this->assertSame('auto', $card->cover_mode);
        $this->assertSame(
            [$sixth->id, $fifth->id, $fourth->id, $third->id],
            collect($card->cover_items)->pluck('id')->all()
        );

        $response = $this->get(route('media.galleries.index'))->assertOk();
        $response->assertSee('library-gallery-card__mosaic', false);
        $this->assertSame(4, substr_count($response->getContent(), 'class="library-gallery-card__image"'));
        foreach ($card->cover_items as $item) {
            $response->assertSee($item['thumbnail_url'], false);
        }
    }

    public function test_empty_gallery_gets_a_friendly_placeholder_mode(): void
    {
        $gallery = $this->gallery(['name' => '空图库']);

        $card = $this->nativeCard($gallery);

        $this->assertSame('empty', $card->cover_mode);
        $this->assertSame([], $card->cover_items);

        $this->get(route('media.galleries.index'))
            ->assertOk()
            ->assertSee('暂无可用封面');
    }

    public function test_management_list_and_detail_return_signed_cover_items_with_only_the_public_fields(): void
    {
        $gallery = $this->gallery(['name' => '管理封面图库']);
        $manual = $this->resource($gallery, ['title' => '已选封面', 'has_thumb' => true]);
        $auto = $this->resource($gallery, ['title' => '自动封面', 'has_thumb' => true]);
        $gallery->update(['cover_media_resource_id' => $manual->id]);

        $list = $this->managementGet('galleries')->assertOk();
        $row = collect($list->json('data'))->firstWhere('id', $gallery->id);
        $this->assertNotNull($row);
        $this->assertSame('manual', $row['cover_mode']);
        $this->assertSame(['id', 'title', 'thumbnail_url'], array_keys($row['cover_items'][0]));
        $this->assertSame($manual->id, $row['cover_items'][0]['id']);
        $this->assertStringContainsString(
            '/api/management/v1/thumbnails/'.$manual->id,
            $row['cover_items'][0]['thumbnail_url']
        );
        $this->assertStringContainsString('signature=', $row['cover_items'][0]['thumbnail_url']);

        $detail = $this->managementGet('galleries/'.$gallery->id)->assertOk();
        $detail->assertJsonPath('data.cover_mode', 'manual')
            ->assertJsonPath('data.cover_items.0.id', $manual->id)
            ->assertJsonPath('data.cover_resource.id', $manual->id);
        $this->assertStringContainsString(
            '/api/management/v1/thumbnails/'.$manual->id,
            $detail->json('data.cover_items.0.thumbnail_url')
        );
        $this->assertStringContainsString('signature=', $detail->json('data.cover_resource.thumbnail_url'));

        // 自动封面同样使用签名 URL，且顺序为最新优先。
        $gallery->update(['cover_media_resource_id' => null]);
        $autoDetail = $this->managementGet('galleries/'.$gallery->id)->assertOk();
        $autoDetail->assertJsonPath('data.cover_mode', 'auto')
            ->assertJsonPath('data.cover_items.0.id', $auto->id);
        $this->assertStringContainsString('signature=', $autoDetail->json('data.cover_items.0.thumbnail_url'));
        $this->assertNull($autoDetail->json('data.cover_resource'));
    }

    public function test_saving_a_valid_manual_cover_returns_manual_mode_and_clearing_it_returns_to_auto(): void
    {
        $gallery = $this->gallery();
        $manual = $this->resource($gallery, ['title' => '手动封面', 'has_thumb' => true]);
        $auto = $this->resource($gallery, ['title' => '自动封面', 'has_thumb' => true]);

        $saved = $this->managementJson('PUT', 'galleries/'.$gallery->id, [
            'name' => '已选封面图库',
            'cover_media_resource_id' => $manual->id,
        ])->assertOk();
        $saved->assertJsonPath('data.cover_mode', 'manual')
            ->assertJsonPath('data.cover_items.0.id', $manual->id)
            ->assertJsonPath('data.cover_resource.id', $manual->id);
        $this->assertSame($manual->id, $gallery->fresh()->cover_media_resource_id);

        $cleared = $this->managementJson('PUT', 'galleries/'.$gallery->id, [
            'name' => '已选封面图库',
            'cover_media_resource_id' => null,
        ])->assertOk();
        $cleared->assertJsonPath('data.cover_mode', 'auto')
            ->assertJsonPath('data.cover_items.0.id', $auto->id);
        $this->assertNull($gallery->fresh()->cover_media_resource_id);
    }

    public function test_saving_an_ineligible_cover_is_rejected_and_keeps_the_existing_cover(): void
    {
        $gallery = $this->gallery(['name' => '原图库名', 'description' => '原描述']);
        $existing = $this->resource($gallery, ['title' => '现有手动封面', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '自动封面', 'has_thumb' => true]);
        $archived = $this->resource($gallery, [
            'title' => '归档封面', 'status' => 'archived', 'has_thumb' => true,
        ]);
        $gallery->update(['cover_media_resource_id' => $existing->id]);

        $rejected = $this->managementJson('PUT', 'galleries/'.$gallery->id, [
            'name' => '其它字段不应保存',
            'description' => '封面无效不应改动任何数据',
            'cover_media_resource_id' => $archived->id,
        ])->assertStatus(422)->assertJsonValidationErrors('cover_media_resource_id');

        $this->assertStringNotContainsString('归档封面', $rejected->getContent());

        $gallery->refresh();
        $this->assertSame('原图库名', $gallery->name);
        $this->assertSame('原描述', $gallery->description);
        $this->assertSame($existing->id, $gallery->cover_media_resource_id);

        $detail = $this->managementGet('galleries/'.$gallery->id)->assertOk();
        $detail->assertJsonPath('data.cover_mode', 'manual')
            ->assertJsonPath('data.cover_items.0.id', $existing->id)
            ->assertJsonPath('data.cover_resource.id', $existing->id);
    }

    public function test_management_save_rejects_a_cross_gallery_cover_without_changing_any_data(): void
    {
        $gallery = $this->gallery(['name' => '原图库名']);
        $existing = $this->resource($gallery, ['title' => '现有手动封面', 'has_thumb' => true]);
        $foreign = $this->resource($this->gallery(), ['title' => '其它图库封面', 'has_thumb' => true]);
        $gallery->update(['cover_media_resource_id' => $existing->id]);

        $rejected = $this->managementJson('PUT', 'galleries/'.$gallery->id, [
            'name' => '跨图库封面不应保存',
            'cover_media_resource_id' => $foreign->id,
        ])->assertStatus(422)->assertJsonValidationErrors('cover_media_resource_id');

        $this->assertStringNotContainsString('其它图库封面', $rejected->getContent());

        $gallery->refresh();
        $this->assertSame('原图库名', $gallery->name);
        $this->assertSame($existing->id, $gallery->cover_media_resource_id);
    }

    public function test_management_save_rejects_missing_unthumbed_and_nonexistent_covers(): void
    {
        $gallery = $this->gallery();
        $existing = $this->resource($gallery, ['title' => '保留封面', 'has_thumb' => true]);
        $missing = $this->resource($gallery, [
            'title' => '缺失封面', 'index_status' => 'missing', 'has_thumb' => true,
        ]);
        $noThumb = $this->resource($gallery, ['title' => '无缩略图封面', 'has_thumb' => false]);
        $gallery->update(['cover_media_resource_id' => $existing->id]);

        foreach ([$missing->id, $noThumb->id, 99999999] as $invalidId) {
            $this->managementJson('PUT', 'galleries/'.$gallery->id, [
                'name' => '不应保存',
                'cover_media_resource_id' => $invalidId,
            ])->assertStatus(422)->assertJsonValidationErrors('cover_media_resource_id');

            $gallery->refresh();
            $this->assertSame('图库', $gallery->name);
            $this->assertSame($existing->id, $gallery->cover_media_resource_id);
        }
    }

    public function test_creating_a_gallery_with_an_explicit_cover_is_rejected_without_creating_anything(): void
    {
        $foreign = $this->resource($this->gallery(), ['title' => '创建时的跨库封面', 'has_thumb' => true]);
        $before = MediaGallery::count();

        $rejected = $this->managementJson('POST', 'galleries', [
            'storage_source_id' => $this->source->id,
            'name' => '新图库',
            'folder_name' => 'new-gallery',
            'cover_media_resource_id' => $foreign->id,
        ])->assertStatus(422)->assertJsonValidationErrors('cover_media_resource_id');

        $this->assertStringNotContainsString('创建时的跨库封面', $rejected->getContent());
        $this->assertSame($before, MediaGallery::count());
    }

    public function test_omitting_cover_field_keeps_the_existing_manual_cover(): void
    {
        $gallery = $this->gallery();
        $manual = $this->resource($gallery, ['title' => '保留的封面', 'has_thumb' => true]);
        $gallery->update(['cover_media_resource_id' => $manual->id]);

        $this->managementJson('PUT', 'galleries/'.$gallery->id, ['name' => '只改名称'])
            ->assertOk()
            ->assertJsonPath('data.cover_mode', 'manual')
            ->assertJsonPath('data.cover_items.0.id', $manual->id);

        $gallery->refresh();
        $this->assertSame('只改名称', $gallery->name);
        $this->assertSame($manual->id, $gallery->cover_media_resource_id);
    }

    public function test_admin_gallery_update_rejects_an_ineligible_cover_without_saving_other_fields(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $gallery = $this->gallery(['name' => '后台原名称', 'description' => '后台原描述']);
        $existing = $this->resource($gallery, ['title' => '后台现有封面', 'has_thumb' => true]);
        $this->resource($gallery, ['title' => '自动封面', 'has_thumb' => true]);
        $missing = $this->resource($gallery, [
            'title' => '缺失封面', 'index_status' => 'missing', 'has_thumb' => true,
        ]);
        $gallery->update(['cover_media_resource_id' => $existing->id]);

        $this->actingAs($admin)
            ->from(route('admin.galleries.edit', $gallery))
            ->put(route('admin.galleries.update', $gallery), [
                'name' => '后台改名不应保存',
                'description' => '封面无效不应保存',
                'cover_media_resource_id' => $missing->id,
            ])
            ->assertRedirect(route('admin.galleries.edit', $gallery))
            ->assertSessionHasErrors('cover_media_resource_id');

        $gallery->refresh();
        $this->assertSame('后台原名称', $gallery->name);
        $this->assertSame('后台原描述', $gallery->description);
        $this->assertSame($existing->id, $gallery->cover_media_resource_id);

        $card = $this->nativeCard($gallery);
        $this->assertSame('manual', $card->cover_mode);
        $this->assertSame($existing->id, $card->cover_items[0]['id']);
        $this->assertNotSame($missing->id, $card->cover_items[0]['id']);
    }

    public function test_embedded_library_gallery_view_is_decorated_too(): void
    {
        $gallery = $this->gallery();
        $resource = $this->resource($gallery, ['title' => '嵌入视图封面', 'has_thumb' => true]);

        $response = $this->get(route('media.index', ['view' => 'galleries']))->assertOk();
        $card = $response->viewData('galleries')->getCollection()->firstWhere('id', $gallery->id);

        $this->assertNotNull($card);
        $this->assertSame('auto', $card->cover_mode);
        $this->assertSame($resource->id, $card->cover_items[0]['id']);
    }

    private function nativeCard(MediaGallery $gallery): MediaGallery
    {
        $response = $this->get(route('media.galleries.index'))->assertOk();
        $card = $response->viewData('galleries')->getCollection()->firstWhere('id', $gallery->id);

        $this->assertNotNull($card, '图库卡片未出现在原生图库列表中。');

        return $card;
    }

    private function managementGet(string $path)
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/management/v1/'.$path);
    }

    private function managementJson(string $method, string $path, array $data)
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->json($method, '/api/management/v1/'.$path, $data);
    }

    private function gallery(array $attributes = []): MediaGallery
    {
        return MediaGallery::create(array_merge([
            'storage_source_id' => $this->source->id,
            'relative_path' => 'gallery-'.bin2hex(random_bytes(6)),
            'name' => '图库',
            'is_managed' => false,
            'is_visible' => true,
            'scan_status' => 'completed',
        ], $attributes));
    }

    private function resource(MediaGallery $gallery, array $attributes = []): MediaResource
    {
        return MediaResource::create(array_merge([
            'title' => '素材',
            'type' => 'image',
            'status' => 'active',
            'index_status' => 'active',
            'has_thumb' => true,
            'original_name' => 'photo.jpg',
            'original_ext' => 'jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 1,
            'checksum_sha256' => hash('sha256', bin2hex(random_bytes(16))),
            'storage_dir' => 'resource-'.bin2hex(random_bytes(8)),
            'storage_source_id' => $this->source->id,
            'gallery_id' => $gallery->id,
            'relative_path' => 'photo-'.bin2hex(random_bytes(6)).'.jpg',
        ], $attributes));
    }
}
