<?php

namespace Tests\Feature;

use App\Jobs\Media\ProcessNewUpload;
use App\Models\ManagementApiKey;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use App\Services\Media\GalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 选片公开元数据：署名 / 人工校正拍摄日期。
 * 这些字段只能手工填写，不从上传播账号、路径或 GPS 推断；
 * 不从 EXIF 覆盖 taken_at，重建预览时也必须保留。
 */
class PublicResourceMetadataTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    private MediaStorageSource $source;

    private MediaGallery $gallery;

    private User $admin;

    private string $managementToken;

    private int $uploadSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/visionsy-public-meta-'.bin2hex(random_bytes(8));
        mkdir($this->root, 0775, true);
        config(['visionsy.media.allowed_roots' => [$this->root]]);

        $this->source = MediaStorageSource::create([
            'name' => '公开元数据测试目录',
            'driver' => 'local',
            'root_path' => $this->root,
            'is_enabled' => true,
            'is_read_only' => false,
            'is_managed' => false,
            'scan_recursive' => true,
        ]);
        $this->gallery = app(GalleryService::class)->ensureRootGallery($this->source);

        $this->admin = User::factory()->systemAdmin()->create(['display_name' => '上传账号']);
        $this->managementToken = ManagementApiKey::issue($this->admin, 'public metadata test')['token'];
    }

    protected function tearDown(): void
    {
        if (isset($this->root) && is_dir($this->root)) {
            File::deleteDirectory($this->root);
        }

        parent::tearDown();
    }

    /* ---------------- 上传 ---------------- */

    public function test_location_tags_are_filtered_without_removing_camera_data(): void
    {
        $tags = ["GPS" => ["GPSLatitude" => 30], "EXIF" => ["Make" => "Camera", "GPSLongitude" => 114],
            "QuickTime" => ["com.apple.quicktime.location.ISO6709" => "+30+114/", "Duration" => 2]];
        $this->assertSame(["EXIF" => ["Make" => "Camera"], "QuickTime" => ["Duration" => 2]],
            \App\Support\MediaLocationFilter::strip($tags));
    }

    public function test_only_contributor_can_edit_even_when_an_admin_manages_the_library(): void
    {
        $owner = User::factory()->create();
        $resource = $this->directResource(['uploaded_by' => $owner->id]);
        $url = route('media.edit', $resource);
        $this->actingAs($owner)->get($url)->assertOk()->assertDontSee('name="venue"', false);
        $this->put(route('media.update', $resource), ['title' => '本人作品'])->assertRedirect();
        $this->actingAs($this->admin)->get($url)->assertForbidden();
        $this->put(route('media.update', $resource), ['title' => '代改'])->assertForbidden();
        $this->get(route('media.show', $resource))->assertSee($owner->display_name)->assertDontSee('编辑信息');
        $path = 'resources/'.$resource->id;
        $this->managementJson('GET', $path)->assertJsonPath('data.can_edit_metadata', false);
        $this->managementJson('PUT', $path, ['title' => '代改', 'status' => 'archived'])->assertForbidden();
        $this->managementJson('PUT', $path, ['status' => 'archived'])->assertOk();
        $this->assertSame('本人作品', $resource->refresh()->title);
        $this->assertSame('archived', $resource->status->value);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('media_resources', 'venue'));
        $this->assertFalse($this->admin->can('update', $this->directResource(['uploaded_by' => null])));
    }

    public function test_upload_stores_manual_public_metadata_without_inferring_it(): void
    {
        $this->requireGd();

        $filled = $this->upload([
            'title' => '开幕式署名素材',
            'credit' => '摄影社 李明',
            'shot_date' => '2026-05-06',
        ]);
        $filled = $filled->fresh();

        $this->assertSame('摄影社 李明', $filled->credit);
        $this->assertSame('2026-05-06', $filled->shot_date->format('Y-m-d'));
        // 上传账号是操作者，不是摄影师，不能被自动当作署名。
        $this->assertNotSame($this->admin->display_name, $filled->credit);

        $plain = $this->upload(['title' => '无公开信息素材'])->fresh();
        $this->assertNull($plain->credit);
        $this->assertNull($plain->shot_date);
    }

    public function test_strict_shot_date_and_length_limits_are_enforced_on_upload(): void
    {
        $this->requireGd();

        foreach (['2026-1-1', '2026-01-1', '2026/01/01', '2026-02-30', '06-01-2026'] as $invalid) {
            $this->actingAs($this->admin)->post(route('media.store'), [
                'file' => UploadedFile::fake()->image('bad-date-'.bin2hex(random_bytes(4)).'.jpg', 48, 36),
                'title' => '非法日期',
                'storage_source_id' => $this->source->id,
                'gallery_id' => $this->gallery->id,
                'shot_date' => $invalid,
            ])->assertSessionHasErrors('shot_date');

            $this->assertDatabaseMissing('media_resources', ['title' => '非法日期']);
        }

        $this->actingAs($this->admin)->post(route('media.store'), [
            'file' => UploadedFile::fake()->image('too-long-'.bin2hex(random_bytes(4)).'.jpg', 48, 36),
            'title' => '超长公开信息',
            'storage_source_id' => $this->source->id,
            'gallery_id' => $this->gallery->id,
            'credit' => str_repeat('摄', 61),
        ])->assertSessionHasErrors(['credit']);
    }

    /* ---------------- 原生编辑 ---------------- */

    public function test_native_edit_updates_clears_and_preserves_omitted_public_metadata(): void
    {
        $resource = $this->directResource([
            'credit' => '旧署名',
            'shot_date' => '2026-01-02',
            'taken_at' => '2025-12-31 08:30:00',
        ]);

        // 请求未携带公开字段时保持原值。
        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '仅改标题',
        ])->assertSessionHasNoErrors();

        $resource->refresh();
        $this->assertSame('旧署名', $resource->credit);
        $this->assertSame('2026-01-02', $resource->shot_date->format('Y-m-d'));

        // 显式提交新值。
        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '更新公开信息',
            'credit' => '新署名',
            'shot_date' => '2026-03-04',
        ])->assertSessionHasNoErrors();

        $resource->refresh();
        $this->assertSame('新署名', $resource->credit);
        $this->assertSame('2026-03-04', $resource->shot_date->format('Y-m-d'));

        // 显式 null 表示清空；taken_at 是文件元数据，不受校正字段影响。
        $this->actingAs($this->admin)->put(route('media.update', $resource), [
            'title' => '清空公开信息',
            'credit' => null,
            'shot_date' => null,
        ])->assertSessionHasNoErrors();

        $resource->refresh();
        $this->assertNull($resource->credit);
        $this->assertNull($resource->shot_date);
        $this->assertSame('2025-12-31 08:30:00', $resource->taken_at->format('Y-m-d H:i:s'));
    }

    /* ---------------- 管理 API ---------------- */

    public function test_management_resource_updates_clears_and_preserves_omitted_public_metadata(): void
    {
        $resource = $this->directResource([
            'credit' => '旧署名',
            'shot_date' => '2026-01-02',
        ]);

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '管理端仅改标题',
        ])->assertOk();

        $resource->refresh();
        $this->assertSame('旧署名', $resource->credit);
        $this->assertSame('2026-01-02', $resource->shot_date->format('Y-m-d'));

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '管理端更新',
            'credit' => '摄影社 王芳',
            'shot_date' => '2026-04-05',
        ])->assertOk();

        $resource->refresh();
        $this->assertSame('摄影社 王芳', $resource->credit);
        $this->assertSame('2026-04-05', $resource->shot_date->format('Y-m-d'));

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '管理端清空',
            'credit' => null,
            'shot_date' => null,
        ])->assertOk();

        $resource->refresh();
        $this->assertNull($resource->credit);
        $this->assertNull($resource->shot_date);
    }

    public function test_management_resource_rejects_non_strict_dates_and_overlong_text(): void
    {
        $resource = $this->directResource([
            'credit' => '原署名',
            'shot_date' => '2026-01-02',
        ]);

        foreach (['2026-1-1', '2026/01/01', '2026-02-30'] as $invalid) {
            $this->managementJson('PUT', 'resources/'.$resource->id, [
                'title' => '非法日期',
                'shot_date' => $invalid,
            ])->assertUnprocessable()->assertJsonValidationErrors('shot_date');
        }

        $this->managementJson('PUT', 'resources/'.$resource->id, [
            'title' => '超长字段',
            'credit' => str_repeat('摄', 61),
        ])->assertUnprocessable()->assertJsonValidationErrors(['credit']);

        $resource->refresh();
        $this->assertSame('原署名', $resource->credit);
        $this->assertSame('2026-01-02', $resource->shot_date->format('Y-m-d'));
    }

    /* ---------------- 检索与展示 ---------------- */

    public function test_search_covers_credit_and_effective_date_with_correction_priority(): void
    {
        $a = $this->directResource([
            'title' => '甲素材',
            'credit' => '摄影社李明',
            'shot_date' => '2026-05-06',
            'taken_at' => '2025-01-02 10:00:00',
        ]);
        $b = $this->directResource([
            'title' => '乙素材',
            'credit' => '摄影社王芳',
            'shot_date' => null,
            'taken_at' => '2025-01-02 10:00:00',
        ]);
        $c = $this->directResource([
            'title' => '丙素材',
            'credit' => '100%摄影',
            'description' => 'file_name',
            'taken_at' => null,
        ]);

        $cases = [
            ['李明', [$a->id]],
            ['2026-05-06', [$a->id]],
            // 有校正日期时不再回退匹配 taken_at 的日期。
            ['2025-01-02', [$b->id]],
            ['100%', [$c->id]],
            ['file_name', [$c->id]],
            ['fileXname', []],
        ];

        foreach ($cases as [$keyword, $expected]) {
            $response = $this->get(route('media.index', [
                'view' => 'photos', 'q' => $keyword,
            ]))->assertOk();

            $this->assertEquals(
                $expected,
                $this->resourceIds($response),
                "关键词 [{$keyword}] 未按公开元数据正确检索。"
            );
        }
    }

    public function test_resource_card_shows_credit_and_effective_date(): void
    {
        $this->directResource([
            'title' => '卡片公开信息',
            'credit' => '摄影社 李明',
            'shot_date' => '2026-05-06',
            'taken_at' => '2025-01-02 10:00:00',
        ]);

        $this->get(route('media.index', ['view' => 'photos']))
            ->assertOk()
            ->assertSee('署名：摄影社 李明')
            ->assertSee('2026-05-06')
            ->assertDontSee('2025-01-02');
    }

    /* ---------------- 重建预览 ---------------- */

    public function test_rebuilding_derivatives_keeps_manual_public_metadata(): void
    {
        $this->requireGd();

        $resource = $this->upload([
            'title' => '重建保留公开信息',
            'credit' => '摄影社 李明',
            'shot_date' => '2026-05-06',
        ]);

        $resource->update([
            'derivative_status' => 'pending',
            'has_thumb' => false,
            'has_preview' => false,
        ]);

        app()->call([new ProcessNewUpload($resource->id), 'handle']);

        $resource->refresh();
        $this->assertSame('摄影社 李明', $resource->credit);
        $this->assertSame('2026-05-06', $resource->shot_date->format('Y-m-d'));
    }

    /* ---------------- 测试辅助 ---------------- */

    private function requireGd(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('PHP GD 扩展不可用。');
        }
    }

    private function upload(array $overrides = []): MediaResource
    {
        $this->uploadSequence++;
        $title = $overrides['title'] ?? '素材';

        $payload = array_merge([
            'file' => UploadedFile::fake()->image(
                'photo-'.bin2hex(random_bytes(4)).'.jpg',
                40 + $this->uploadSequence * 7,
                30 + $this->uploadSequence * 5
            ),
            'title' => $title,
            'storage_source_id' => $this->source->id,
            'gallery_id' => $this->gallery->id,
        ], $overrides);

        $this->actingAs($this->admin)->post(route('media.store'), $payload)
            ->assertSessionHasNoErrors();

        return MediaResource::where('title', $title)->latest('id')->firstOrFail();
    }

    private function directResource(array $attributes = []): MediaResource
    {
        return MediaResource::create(array_merge([
            'uploaded_by' => $this->admin->id, 'title' => '素材',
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

    private function managementJson(string $method, string $path, array $data = [])
    {
        return $this->withHeader('Authorization', 'Bearer '.$this->managementToken)
            ->json($method, '/api/management/v1/'.$path, $data);
    }

    private function resourceIds($response): array
    {
        return $response->viewData('resources')->getCollection()->pluck('id')->all();
    }
}
