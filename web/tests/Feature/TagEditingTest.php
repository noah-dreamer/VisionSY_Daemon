<?php

namespace Tests\Feature;

use App\Models\ManagementApiKey;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use App\Services\Media\GalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * 标签编辑必须共用 App\Support\TagList 的规则：
 * 原生编辑、管理 API 素材编辑与图库保存都不能静默截断或使用不同分隔符。
 */
class TagEditingTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    private MediaStorageSource $source;

    private MediaGallery $gallery;

    private User $admin;

    private string $managementToken;

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('PHP GD 扩展不可用。');
        }

        Queue::fake();

        $this->root = sys_get_temp_dir().'/visionsy-tag-editing-'.bin2hex(random_bytes(8));
        mkdir($this->root, 0775, true);
        config(['visionsy.media.allowed_roots' => [$this->root]]);

        $this->source = MediaStorageSource::create([
            'name' => '标签测试目录',
            'driver' => 'local',
            'root_path' => $this->root,
            'is_enabled' => true,
            'is_read_only' => false,
            'is_managed' => false,
            'scan_recursive' => true,
        ]);
        $this->gallery = app(GalleryService::class)->ensureRootGallery($this->source);

        $this->admin = User::factory()->systemAdmin()->create();
        $this->managementToken = ManagementApiKey::issue($this->admin, 'tag editing test')['token'];
    }

    protected function tearDown(): void
    {
        if (isset($this->root) && is_dir($this->root)) {
            File::deleteDirectory($this->root);
        }

        parent::tearDown();
    }

    /* ---------------- 原生素材编辑 ---------------- */

    public function test_native_edit_normalizes_chinese_separators_duplicates_and_zero_then_clears(): void
    {
        $resource = $this->uploadResource('标签规范化', '原描述', '旧标签');

        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '标签规范化',
            'description' => '保留描述',
            'tags' => "  甲，乙;丙\n甲；0  ",
        ])->assertRedirect(route('media.show', $resource))->assertSessionHasNoErrors();

        $this->assertSame(['甲', '乙', '丙', '0'], $resource->fresh()->tags);
        $this->assertSame('保留描述', $resource->fresh()->description);

        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '标签规范化',
            'description' => '保留描述',
            'tags' => '',
        ])->assertSessionHasNoErrors();

        $this->assertNull($resource->fresh()->tags);
    }

    public function test_native_edit_accepts_array_tags_and_preserves_literal_separators_inside_items(): void
    {
        $resource = $this->uploadResource('数组标签');

        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '数组标签',
            'tags' => [' a,b ', 'a,b', ' 中文，标签 '],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['a,b', '中文，标签'], $resource->fresh()->tags);
    }

    public function test_native_edit_rejects_too_many_tags_and_overlong_emoji_without_changing_metadata(): void
    {
        $resource = $this->uploadResource('不可变标题', '不可变描述', '原标签');

        $thirteen = implode(',', array_map(fn (int $i) => "标签{$i}", range(1, 13)));
        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '尝试修改',
            'description' => '尝试修改描述',
            'tags' => $thirteen,
        ])->assertSessionHasErrors('tags');

        $unchanged = $resource->fresh();
        $this->assertSame('不可变标题', $unchanged->title);
        $this->assertSame('不可变描述', $unchanged->description);
        $this->assertSame(['原标签'], $unchanged->tags);

        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '尝试修改',
            'description' => '尝试修改描述',
            'tags' => str_repeat('😀', 81),
        ])->assertSessionHasErrors('tags');

        $unchanged = $resource->fresh();
        $this->assertSame('不可变标题', $unchanged->title);
        $this->assertSame('不可变描述', $unchanged->description);
        $this->assertSame(['原标签'], $unchanged->tags);
    }

    /* ---------------- 管理 API：素材 ---------------- */

    public function test_management_resource_normalizes_tags_and_distinguishes_clear_from_omission(): void
    {
        $resource = $this->uploadResource('管理端素材', '原描述', '旧标签');

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '管理端更新',
            'tags' => [' a,b ', 'a,b', ' 中文，标签 ', '', '0'],
        ])->assertOk();

        $this->assertSame(['a,b', '中文，标签', '0'], $resource->fresh()->tags);
        $this->assertSame('原描述', $resource->fresh()->description);

        // 请求未携带 tags 时保持既有标签不变。
        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '仅改标题',
        ])->assertOk();

        $this->assertSame(['a,b', '中文，标签', '0'], $resource->fresh()->tags);

        // 显式 null 表示清空标签。
        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '仅改标题',
            'tags' => null,
        ])->assertOk();

        $this->assertNull($resource->fresh()->tags);
    }

    public function test_management_resource_validates_every_array_item_and_tag_count(): void
    {
        $resource = $this->uploadResource('校验素材');

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '校验素材',
            'tags' => array_fill(0, 13, '标签'),
        ])->assertUnprocessable()->assertJsonValidationErrors('tags');

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '校验素材',
            'tags' => ['合法', 123],
        ])->assertUnprocessable()->assertJsonValidationErrors('tags.1');

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '校验素材',
            'tags' => [str_repeat('😀', 81)],
        ])->assertUnprocessable()->assertJsonValidationErrors('tags.0');

        $this->assertNull($resource->fresh()->tags);
    }

    /* ---------------- 管理 API：图库 ---------------- */

    public function test_management_gallery_accepts_array_and_legacy_string_tags(): void
    {
        $this->managementJson('POST', 'galleries', [
            'storage_source_id' => $this->source->id,
            'name' => '数组标签图库',
            'folder_name' => 'gallery-array-'.bin2hex(random_bytes(4)),
            'tags' => [' 活动，照片 ', '活动，照片', ''],
        ])->assertOk();

        $gallery = MediaGallery::where('name', '数组标签图库')->firstOrFail();
        $this->assertSame(['活动，照片'], $gallery->tags);

        // 旧的字符串 API 继续可用。
        $this->managementJson('PUT', 'galleries/'.$gallery->id, [
            'name' => $gallery->name,
            'tags' => ' 甲, 乙 ',
        ])->assertOk();

        $this->assertSame(['甲', '乙'], $gallery->fresh()->tags);
    }

    public function test_management_gallery_rejects_invalid_tag_shapes_and_lengths(): void
    {
        $base = [
            'storage_source_id' => $this->source->id,
            'name' => '非法标签图库',
            'folder_name' => 'gallery-invalid-'.bin2hex(random_bytes(4)),
        ];

        $this->managementJson('POST', 'galleries', $base + [
            'tags' => array_fill(0, 13, '标签'),
        ])->assertUnprocessable()->assertJsonValidationErrors('tags');

        $this->managementJson('POST', 'galleries', $base + [
            'tags' => ['合法', 123],
        ])->assertUnprocessable()->assertJsonValidationErrors('tags.1');

        $this->managementJson('POST', 'galleries', $base + [
            'tags' => [str_repeat('😀', 81)],
        ])->assertUnprocessable()->assertJsonValidationErrors('tags.0');

        $this->managementJson('POST', 'galleries', $base + [
            'tags' => str_repeat('a', 1025),
        ])->assertUnprocessable()->assertJsonValidationErrors('tags');

        $this->managementJson('POST', 'galleries', $base + [
            'tags' => 123,
        ])->assertUnprocessable()->assertJsonValidationErrors('tags');

        $this->assertDatabaseMissing('media_galleries', ['name' => '非法标签图库']);
    }

    /* ---------------- 测试辅助 ---------------- */

    private function uploadResource(string $title, ?string $description = null, mixed $tags = null): MediaResource
    {
        $payload = [
            'file' => UploadedFile::fake()->image('photo-'.bin2hex(random_bytes(4)).'.jpg', 40, 30),
            'title' => $title,
            'storage_source_id' => $this->source->id,
            'gallery_id' => $this->gallery->id,
        ];

        if ($description !== null) {
            $payload['description'] = $description;
        }

        if ($tags !== null) {
            $payload['tags'] = $tags;
        }

        $this->actingAs($this->admin)->post(route('media.store'), $payload)
            ->assertSessionHasNoErrors();

        return MediaResource::where('title', $title)->firstOrFail();
    }

    private function managementJson(string $method, string $path, array $data = [])
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->managementToken)
            ->json($method, '/api/management/v1/'.$path, $data);
    }
}
