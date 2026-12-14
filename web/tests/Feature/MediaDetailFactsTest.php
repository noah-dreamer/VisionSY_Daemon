<?php

namespace Tests\Feature;

use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 素材详情页的层级与元数据展示：
 * - 拍摄日期 / 署名 / 活动地点 / 活动图库紧贴标题展示；
 * - 人工署名优先于文件内作者，日期优先 shot_date 且不拼时间；
 * - 拍摄时间缺失时只显示上传 / 收录时间，不输出“未记录”占位；
 * - 只展示白名单字段，原始 metadata / GPS / 路径 / 权限不会出现在 HTML；
 * - SHA-256 与下载统计仅管理者可见且默认折叠。
 */
class MediaDetailFactsTest extends TestCase
{
    use RefreshDatabase;

    private MediaStorageSource $source;

    protected function setUp(): void
    {
        parent::setUp();

        $this->source = MediaStorageSource::create([
            'name' => '详情页测试图库',
            'driver' => 'local',
            'root_path' => sys_get_temp_dir(),
            'is_enabled' => true,
            'is_read_only' => true,
        ]);
    }

    public function test_detail_shows_clear_specs_gallery_attribution_and_hides_raw_metadata(): void
    {
        $uploader = User::factory()->create(['display_name' => '王投稿']);
        $gallery = $this->gallery(['name' => '2024 秋季运动会']);
        $checksum = hash('sha256', 'detail-facts-image');

        $resource = $this->resource([
            'title' => '秋季运动会素材',
            'description' => '校运会现场说明',
            'tags' => ['校运会', '田径'],
            'gallery_id' => $gallery->id,
            'uploaded_by' => $uploader->id,
            'checksum_sha256' => $checksum,
            'taken_at' => '2024-10-01 09:30:00',
            'shot_date' => '2024-09-30',
            'credit' => '校党委宣传部',
            'venue' => '东区田径场',
            'width' => 1920,
            'height' => 1080,
            'camera' => 'Canon EOS R6',
            'metadata' => [
                'EXIF' => [
                    'DateTimeOriginal' => '2024:10:01 09:30:00',
                    'ExposureTime' => '1/200',
                    'FNumber' => 2.8,
                    'ISO' => 100,
                    'FocalLength' => '50/1',
                    'LensModel' => 'RF24-70mm F2.8 L IS USM',
                ],
                'IFD0' => [
                    'Make' => 'Canon',
                    'Model' => 'EOS R6',
                    'Artist' => '李摄影',
                ],
                'XMP' => [
                    'Creator' => ['李摄影'],
                    'CreatorTool' => 'Lightroom',
                ],
                'Composite' => [
                    'GPSLatitude' => 30.123456,
                    'GPSLongitude' => 120.123456,
                    'ImageSize' => '1920x1080',
                    'Directory' => '/srv/private/media',
                    'Permissions' => 'rw-r--r--',
                ],
                'ExifTool' => [
                    'ExifToolVersion' => 12.76,
                ],
                'File' => [
                    'Directory' => '/srv/private/media',
                    'FilePermissions' => '100644',
                ],
            ],
        ]);

        $response = $this->get(route('media.show', $resource))->assertOk();

        $response
            ->assertSee('秋季运动会素材')
            ->assertSee('校运会现场说明')
            ->assertSee('校运会')
            ->assertSee('活动图库')
            ->assertSee('2024 秋季运动会')
            ->assertSee(route('media.galleries.show', $gallery), false)
            ->assertSee('拍摄日期')
            ->assertSee('2024-09-30')
            ->assertSee('人工补录')
            ->assertDontSee('2024-10-01 09:30')
            ->assertSee('署名')
            ->assertSee('校党委宣传部')
            ->assertSee(route('media.index', ['view' => 'photos', 'q' => '校党委宣传部']))
            ->assertDontSee('李摄影')
            ->assertSee('活动地点')
            ->assertSee('东区田径场')
            ->assertSee(route('media.index', ['view' => 'photos', 'q' => '东区田径场']))
            ->assertSee('投稿者')
            ->assertSee('王投稿')
            ->assertSee('技术信息')
            ->assertSee('1920×1080')
            ->assertSee('JPEG')
            ->assertSee('1/200 秒')
            ->assertSee('f/2.8')
            ->assertSee('ISO')
            ->assertSee('50 mm')
            ->assertSee('摄影参数')
            ->assertSee('Canon EOS R6')
            ->assertDontSee('所属活动图库')
            ->assertDontSee('未记录')
            ->assertDontSee('无上传账号')
            ->assertDontSee('title="查看素材所属图库"', false);

        // 原始 metadata dump 以及其中的路径、权限、GPS、内部版本均不得输出。
        $response
            ->assertDontSee('全部元数据')
            ->assertDontSee('GPSLatitude')
            ->assertDontSee('30.123456')
            ->assertDontSee('/srv/private/media')
            ->assertDontSee('rw-r--r--')
            ->assertDontSee('ExifToolVersion')
            ->assertDontSee('CreatorTool')
            ->assertDontSee($checksum)
            ->assertDontSee('SHA-256')
            ->assertDontSee('原图下载次数');
    }

    public function test_missing_capture_time_uses_explicitly_labelled_upload_time(): void
    {
        $uploader = User::factory()->create(['display_name' => '陈上传']);

        $resource = $this->resource([
            'title' => '缺少日期信息的素材',
            'uploaded_by' => $uploader->id,
            'taken_at' => null,
        ]);

        $resource->forceFill([
            'created_at' => '2025-03-04 10:25:00',
            'updated_at' => '2025-03-04 10:25:00',
        ])->saveQuietly();

        $this->get(route('media.show', $resource))->assertOk()
            ->assertSee('上传时间')
            ->assertSee('2025-03-04 10:25')
            ->assertDontSee('按上传记录显示')
            ->assertDontSee('拍摄日期')
            ->assertDontSee('拍摄时间')
            ->assertDontSee('未记录')
            ->assertDontSee('文件未包含可识别的拍摄时间');
    }

    public function test_missing_capture_time_for_scanned_asset_uses_collection_time(): void
    {
        $resource = $this->resource([
            'title' => '图库扫描收录素材',
            'uploaded_by' => null,
            'taken_at' => null,
        ]);

        $resource->forceFill([
            'created_at' => '2025-04-05 08:10:00',
            'updated_at' => '2025-04-05 08:10:00',
        ])->saveQuietly();

        $this->get(route('media.show', $resource))->assertOk()
            ->assertSee('收录时间')
            ->assertSee('2025-04-05 08:10')
            ->assertDontSee('按图库收录记录显示')
            ->assertDontSee('上传时间')
            ->assertDontSee('拍摄日期')
            ->assertDontSee('拍摄时间')
            ->assertDontSee('未记录')
            ->assertDontSee('无上传账号');
    }

    public function test_video_specs_include_duration_frame_rate_and_codec_without_photo_parameters(): void
    {
        $resource = $this->resource([
            'title' => '迎新晚会短片',
            'type' => 'video',
            'mime' => 'video/mp4',
            'original_name' => 'welcome-night.mp4',
            'original_ext' => 'mp4',
            'width' => 1920,
            'height' => 1080,
            'duration_seconds' => 90.2,
            'has_preview' => true,
            'metadata' => [
                'QuickTime' => [
                    'Duration' => 90.2,
                    'VideoFrameRate' => '30000/1001',
                    'CompressorID' => 'avc1',
                ],
            ],
        ]);

        $this->actingAs(User::factory()->systemAdmin()->create())
            ->get(route('media.show', $resource))->assertOk()
            ->assertSee('时长')
            ->assertSee('01:30')
            ->assertSee('帧率')
            ->assertSee('29.97 fps')
            ->assertSee('编码')
            ->assertSee('H.264')
            ->assertSee('1920×1080')
            ->assertSee('可下载无水印原文件')
            ->assertSee('下载无水印原文件')
            ->assertDontSee('下载无水印原图')
            ->assertSee('可下载带水印预览图')
            ->assertSee('下载带水印预览图')
            ->assertDontSee('下载带水印压缩图')
            ->assertDontSee('摄影参数');
    }

    public function test_file_byline_and_taken_at_are_used_when_manual_values_are_missing(): void
    {
        $resource = $this->resource([
            'title' => '文件署名素材',
            'credit' => null,
            'shot_date' => null,
            'taken_at' => '2024-11-02 14:05:00',
            'metadata' => [
                'IFD0' => [
                    'Artist' => '张摄影',
                ],
            ],
        ]);

        $this->get(route('media.show', $resource))->assertOk()
            ->assertSee('拍摄时间')
            ->assertSee('2024-11-02 14:05')
            ->assertSee('署名')
            ->assertSee('张摄影')
            ->assertSee('来自文件元数据')
            ->assertDontSee('人工补录');
    }

    public function test_hidden_gallery_name_and_link_are_not_rendered(): void
    {
        $gallery = $this->gallery([
            'name' => '不可见活动图库',
            'is_visible' => false,
        ]);
        $resource = $this->resource([
            'title' => '不可见图库素材',
            'gallery_id' => $gallery->id,
        ]);

        $this->get(route('media.show', $resource))->assertOk()
            ->assertSee('不可见图库素材')
            ->assertDontSee('不可见活动图库')
            ->assertDontSee(route('media.galleries.show', $gallery), false)
            ->assertDontSee('活动图库')
            ->assertDontSee(route('media.index', ['view' => 'photos', 'q' => '不可见图库素材']))
            ->assertDontSee('title="查看素材所属图库"', false);
    }

    public function test_checksum_and_download_stats_are_admin_only_and_collapsed(): void
    {
        $admin = User::factory()->systemAdmin()->create();
        $checksum = str_repeat('a', 64);

        $resource = $this->resource([
            'title' => '管理校验素材',
            'uploaded_by' => $admin->id,
            'checksum_sha256' => $checksum,
        ]);

        $resource->forceFill([
            'download_count_original' => 7,
            'download_count_watermarked' => 3,
        ])->saveQuietly();

        $adminResponse = $this->actingAs($admin)->get(route('media.show', $resource))->assertOk();

        $adminResponse
            ->assertSee('校验与统计')
            ->assertSee('SHA-256')
            ->assertSee($checksum)
            ->assertSee('原图下载次数')
            ->assertSee('水印图下载次数');

        $this->assertStringNotContainsString(
            '<details class="group rounded-2xl border border-ink-100 bg-ink-50/60" open',
            $adminResponse->getContent()
        );

        $this->actingAs(User::factory()->create())
            ->get(route('media.show', $resource))
            ->assertOk()
            ->assertDontSee('校验与统计')
            ->assertDontSee('SHA-256')
            ->assertDontSee($checksum)
            ->assertDontSee('原图下载次数')
            ->assertDontSee('水印图下载次数');
    }

    private function gallery(array $attributes = []): MediaGallery
    {
        return MediaGallery::create(array_merge([
            'storage_source_id' => $this->source->id,
            'relative_path' => 'gallery-'.bin2hex(random_bytes(6)),
            'name' => '测试图库',
            'is_managed' => false,
            'is_visible' => true,
            'scan_status' => 'completed',
        ], $attributes));
    }

    private function resource(array $attributes = []): MediaResource
    {
        // 详情页扩展字段由独立分支提供；用 forceFill 赋值以兼容不同的 fillable 配置。
        $detailFacts = [];
        foreach (['credit', 'venue', 'shot_date'] as $field) {
            if (array_key_exists($field, $attributes)) {
                $detailFacts[$field] = $attributes[$field];
                unset($attributes[$field]);
            }
        }

        $resource = MediaResource::create(array_merge([
            'title' => '素材',
            'type' => 'image',
            'status' => 'active',
            'index_status' => 'active',
            'original_name' => 'IMG_0001.JPG',
            'original_ext' => 'jpg',
            'mime' => 'image/jpeg',
            'size_bytes' => 2_400_000,
            'checksum_sha256' => hash('sha256', bin2hex(random_bytes(16))),
            'storage_dir' => 'resource-'.bin2hex(random_bytes(8)),
            'storage_source_id' => $this->source->id,
            'width' => 1920,
            'height' => 1080,
        ], $attributes));

        if ($detailFacts !== []) {
            $resource->forceFill($detailFacts)->save();
        }

        return $resource;
    }
}
