<?php

namespace Tests\Feature;

use App\Models\ManagementApiKey;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryPickerTest extends TestCase
{
    use RefreshDatabase;

    private MediaStorageSource $source;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->source = MediaStorageSource::create([
            'name' => '选择器测试目录',
            'driver' => 'local',
            'root_path' => sys_get_temp_dir(),
            'is_enabled' => true,
            'is_read_only' => true,
        ]);

        $admin = User::factory()->systemAdmin()->create();
        $this->token = ManagementApiKey::issue($admin, 'picker test')['token'];
    }

    public function test_picker_detail_endpoints_require_management_key(): void
    {
        $gallery = $this->gallery();
        $resource = $this->resource(['gallery_id' => $gallery->id]);

        $this->getJson('/api/management/v1/galleries/'.$gallery->id)->assertUnauthorized();
        $this->getJson('/api/management/v1/resources/'.$resource->id)->assertUnauthorized();
    }

    public function test_picker_detail_endpoints_resolve_selected_ids_with_names_and_signed_thumbnails(): void
    {
        $gallery = $this->gallery(['name' => '秋季运动会图库']);
        $cover = $this->resource([
            'gallery_id' => $gallery->id,
            'title' => '图库封面',
            'has_thumb' => true,
        ]);
        $gallery->update(['cover_media_resource_id' => $cover->id]);
        $resource = $this->resource([
            'gallery_id' => $gallery->id,
            'title' => '已选素材',
            'has_thumb' => true,
        ]);

        // 刷新选择器时按 ID 回查图库，并带出封面与目录信息。
        $galleryResponse = $this->callApi('GET', 'galleries/'.$gallery->id)->assertOk();
        $galleryResponse->assertJsonPath('data.id', $gallery->id)
            ->assertJsonPath('data.name', '秋季运动会图库')
            ->assertJsonPath('data.storage_source.id', $this->source->id)
            ->assertJsonPath('data.cover_resource.id', $cover->id);
        $this->assertStringContainsString(
            '/api/management/v1/thumbnails/'.$cover->id,
            $galleryResponse->json('data.cover_resource.thumbnail_url')
        );

        // 刷新选择器时按 ID 回查素材，并带出所属图库的 ID 与名称。
        $resourceResponse = $this->callApi('GET', 'resources/'.$resource->id)->assertOk();
        $resourceResponse->assertJsonPath('data.id', $resource->id)
            ->assertJsonPath('data.gallery.id', $gallery->id)
            ->assertJsonPath('data.gallery.name', '秋季运动会图库');

        $thumbnailUrl = $resourceResponse->json('data.thumbnail_url');
        $this->assertIsString($thumbnailUrl);
        $this->assertStringContainsString('/api/management/v1/thumbnails/'.$resource->id, $thumbnailUrl);
        $this->assertStringContainsString('signature=', $thumbnailUrl);
    }

    public function test_picker_detail_endpoints_leave_thumbnail_null_when_not_available(): void
    {
        $resource = $this->resource([
            'gallery_id' => $this->gallery()->id,
            'has_thumb' => false,
        ]);

        $this->callApi('GET', 'resources/'.$resource->id)
            ->assertOk()
            ->assertJsonPath('data.thumbnail_url', null);
    }

    public function test_picker_detail_endpoints_return_404_for_missing_ids(): void
    {
        $this->callApi('GET', 'galleries/999999')->assertNotFound();
        $this->callApi('GET', 'resources/999999')->assertNotFound();
    }

    private function callApi(string $method, string $path, array $data = [])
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

    private function resource(array $attributes = []): MediaResource
    {
        return MediaResource::create(array_merge([
            'title' => '素材',
            'type' => 'image',
            'status' => 'active',
            'index_status' => 'active',
            'original_name' => 'photo.jpg',
            'original_ext' => 'jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 1,
            'checksum_sha256' => hash('sha256', bin2hex(random_bytes(16))),
            'storage_dir' => 'resource-'.bin2hex(random_bytes(8)),
            'storage_source_id' => $this->source->id,
        ], $attributes));
    }
}
