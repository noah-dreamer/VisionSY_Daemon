<?php

namespace Tests\Feature;

use App\Jobs\Media\GenerateMediaDerivatives;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Models\User;
use App\Services\Media\CornerWatermarkRenderer;
use App\Services\Media\DerivativeVariant;
use App\Services\Media\GalleryService;
use App\Services\Media\ImageDerivativeService;
use App\Services\Media\MediaScannerService;
use App\Services\Media\PathResolverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaWatermarkTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    private MediaStorageSource $source;

    private MediaGallery $gallery;

    private User $admin;

    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('PHP GD 扩展不可用。');
        }

        Storage::fake('local');

        $this->root = sys_get_temp_dir().'/visionsy-watermark-'.bin2hex(random_bytes(6));
        mkdir($this->root, 0775, true);
        config(['visionsy.media.allowed_roots' => [$this->root]]);

        $this->source = MediaStorageSource::create([
            'name' => '水印测试图库',
            'driver' => 'local',
            'root_path' => $this->root,
            'is_enabled' => true,
            'is_read_only' => false,
            'is_managed' => false,
            'scan_recursive' => true,
        ]);

        $this->gallery = app(GalleryService::class)->ensureRootGallery($this->source);
        $this->admin = User::factory()->systemAdmin()->create();
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }

        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    /* ------------------------------------------------------------------ */
    /* 上传与派生 */
    /* ------------------------------------------------------------------ */

    public function test_logo_keeps_original_black_camera_white_v_and_transparency_while_text_changes(): void
    {
        $renderer = app(CornerWatermarkRenderer::class);
        foreach ([0x111111, 0xFAFAFA] as $background) {
            $image = imagecreatetruecolor(1000, 1000);
            imagefill($image, 0, 0, $background);
            $renderer->apply($image, 'top-left', 'VisionSY');

            // 短边 1000 时，Logo 从 (28, 28) 开始，高 56。取相机右侧、V 内部、透明角落。
            $this->assertLessThan(20, imagecolorat($image, 66, 55) & 255);
            $this->assertGreaterThan(235, imagecolorat($image, 44, 46) & 255);
            $this->assertSame($background, imagecolorat($image, 73, 28));
            $textPixels = [];
            for ($x = 90; $x < 300; $x++) {
                for ($y = 28; $y < 84; $y++) {
                    $textPixels[] = imagecolorat($image, $x, $y) & 255;
                }
            }
            if ($background === 0x111111) {
                $this->assertGreaterThan(235, max($textPixels));
            } else {
                $this->assertLessThan(20, min($textPixels));
            }
        }
    }

    public function test_refresh_is_opt_in_replaces_all_variants_and_preserves_original_bytes(): void
    {
        $resource = $this->upload();
        $this->regenerate($resource);
        $paths = app(PathResolverService::class);
        $original = $paths->resolveOriginalAbsolute($resource);
        $checksum = hash_file('sha256', $original);
        $variants = [];
        foreach (DerivativeVariant::cases() as $variant) {
            $file = $paths->resolveDerivativeAbsolute($resource, $variant);
            $variants[$file] = hash_file('sha256', $file);
            file_put_contents($file, 'stale');
        }
        $args = ['--id' => [$resource->id]];
        $this->artisan('media:refresh-watermarks', $args)->assertSuccessful();
        foreach ($variants as $file => $hash) {
            $this->assertSame('stale', file_get_contents($file));
        }
        $this->artisan('media:refresh-watermarks', $args + ['--apply' => true])->assertSuccessful();
        foreach ($variants as $file => $hash) {
            $this->assertSame($hash, hash_file('sha256', $file));
        }
        $this->assertSame($checksum, hash_file('sha256', $original));
        $this->assertSame([], glob(dirname($file).'/.wm-*'));
    }

    public function test_refresh_rejects_changed_original_and_unsafe_target_without_replacing_other_variants(): void
    {
        $resource = $this->upload();
        $this->regenerate($resource);
        $paths = app(PathResolverService::class);
        $original = $paths->resolveOriginalAbsolute($resource);
        $checksum = hash_file('sha256', $original);
        $thumb = $paths->resolveDerivativeAbsolute($resource, DerivativeVariant::Thumb);
        $png = $paths->resolveDerivativeAbsolute($resource, DerivativeVariant::WatermarkedPng);
        file_put_contents($thumb, 'stale');

        $args = ['--id' => [$resource->id], '--apply' => true];
        $resource->update(['checksum_sha256' => str_repeat('0', 64)]);
        $this->artisan('media:refresh-watermarks', $args)->assertFailed();
        $this->assertSame('stale', file_get_contents($thumb));

        $resource->update(['checksum_sha256' => $checksum]);
        unlink($png);
        symlink($original, $png);
        $this->artisan('media:refresh-watermarks', $args)->assertFailed();
        $this->assertTrue(is_link($png));
        $this->assertSame($checksum, hash_file('sha256', $original));
        $this->assertSame('stale', file_get_contents($thumb));
    }

    public function test_upload_persists_selected_corner_and_renders_watermark_only_in_that_corner(): void
    {
        $resource = $this->upload([
            'watermark_position' => 'top-left',
            'watermark_text' => '校园图库',
        ]);

        $this->assertSame('top-left', $resource->watermark_position);
        $this->assertSame('校园图库', $resource->watermark_text);

        $this->regenerate($resource);
        $resource->refresh();

        $resolver = app(PathResolverService::class);

        foreach ([
            DerivativeVariant::Thumb,
            DerivativeVariant::Large,
            DerivativeVariant::WatermarkedJpeg,
            DerivativeVariant::WatermarkedPng,
        ] as $variant) {
            $path = $resolver->resolveDerivativeAbsolute($resource, $variant);
            $this->assertFileExists($path, "{$variant->value} 应已生成");
            $this->assertGreaterThan(
                200,
                $this->maxLuminance($path, 'top-left'),
                "{$variant->value} 左上角应出现白色水印"
            );
            $this->assertLessThan(
                150,
                $this->maxLuminance($path, 'bottom-right'),
                "{$variant->value} 右下角不应出现平铺水印"
            );
        }
    }

    public function test_omitted_settings_default_to_bottom_right_and_vision_sy_fallback(): void
    {
        $resource = $this->upload();

        $this->assertSame('bottom-right', $resource->watermark_position);
        $this->assertNull($resource->watermark_text);
        $this->assertSame('VisionSY', CornerWatermarkRenderer::resolveText(null));
        $this->assertSame('VisionSY', $resource->watermarkText());

        $this->regenerate($resource);
        $resource->refresh();

        $large = app(PathResolverService::class)
            ->resolveDerivativeAbsolute($resource, DerivativeVariant::Large);

        $this->assertFileExists($large);
        $this->assertGreaterThan(200, $this->maxLuminance($large, 'bottom-right'));
        $this->assertLessThan(150, $this->maxLuminance($large, 'top-left'));
    }

    public function test_scanned_records_inherit_default_watermark_settings(): void
    {
        $this->writeSolidJpeg($this->root.'/scanned.jpg', 320, 240);

        $result = app(MediaScannerService::class)->scanGallery($this->gallery);
        $this->assertSame(1, $result['indexed']);

        $resource = MediaResource::where('relative_path', 'scanned.jpg')->firstOrFail();

        $this->assertSame('bottom-right', $resource->watermark_position);
        $this->assertNull($resource->watermark_text);
    }

    /* ------------------------------------------------------------------ */
    /* 校验与页面 */
    /* ------------------------------------------------------------------ */

    public function test_watermark_validation_rejects_invalid_position_control_characters_and_overlong_text(): void
    {
        $cases = [
            ['watermark_position' => 'center', 'error' => 'watermark_position'],
            ['watermark_text' => str_repeat('水', CornerWatermarkRenderer::MAX_TEXT_LENGTH + 1), 'error' => 'watermark_text'],
            ['watermark_text' => "abc\x07def", 'error' => 'watermark_text'],
        ];

        foreach ($cases as $index => $case) {
            $this->actingAs($this->admin)->post(route('media.store'), array_merge([
                'file' => $this->uploadedJpeg(120 + $index, 90 + $index),
                'title' => '非法水印设置 '.$index,
                'storage_source_id' => $this->source->id,
                'gallery_id' => $this->gallery->id,
            ], $case))->assertSessionHasErrors($case['error']);
        }

        $this->assertSame(0, MediaResource::count());
    }

    public function test_twenty_unicode_codepoints_are_accepted(): void
    {
        $text = str_repeat('校', CornerWatermarkRenderer::MAX_TEXT_LENGTH);

        $resource = $this->upload(['watermark_text' => $text]);

        $this->assertSame($text, $resource->watermark_text);
        $this->assertSame(CornerWatermarkRenderer::MAX_TEXT_LENGTH, CornerWatermarkRenderer::textLength($resource->watermark_text));
    }

    public function test_upload_page_exposes_four_corner_choices_and_visual_preview(): void
    {
        $response = $this->actingAs($this->admin)->get(route('media.create'))->assertOk();

        $response->assertSee('水印设置')
            ->assertSee('水印位置')
            ->assertSee('左上角')
            ->assertSee('右上角')
            ->assertSee('左下角')
            ->assertSee('右下角')
            ->assertSee('水印文字')
            ->assertSee('位置预览')
            ->assertSee('name="watermark_position"', false)
            ->assertSee('value="top-left"', false)
            ->assertSee('value="top-right"', false)
            ->assertSee('value="bottom-left"', false)
            ->assertSee('value="bottom-right"', false)
            ->assertSee('0 / 20');
    }

    /* ------------------------------------------------------------------ */
    /* Legacy 路径 */
    /* ------------------------------------------------------------------ */

    public function test_legacy_generate_path_applies_selected_corner(): void
    {
        $original = $this->temporaryPath('legacy-original.jpg');
        $thumb = $this->temporaryPath('legacy-thumb.jpg');
        $preview = $this->temporaryPath('legacy-preview.jpg');

        $this->writeSolidJpeg($original, 500, 350);

        app(ImageDerivativeService::class)->generate($original, $thumb, $preview, 'top-right', '旧图水印');

        $this->assertFileExists($thumb);
        $this->assertFileExists($preview);
        $this->assertGreaterThan(200, $this->maxLuminance($thumb, 'top-right'));
        $this->assertLessThan(150, $this->maxLuminance($thumb, 'bottom-left'));
    }

    /* ------------------------------------------------------------------ */
    /* 工具 */
    /* ------------------------------------------------------------------ */

    /** @param array<string, mixed> $extra */
    private function upload(array $extra = []): MediaResource
    {
        $this->actingAs($this->admin)->post(route('media.store'), array_merge([
            'file' => $this->uploadedJpeg(),
            'title' => '水印测试素材',
            'storage_source_id' => $this->source->id,
            'gallery_id' => $this->gallery->id,
        ], $extra))->assertSessionHasNoErrors();

        return MediaResource::query()->latest('id')->firstOrFail();
    }

    private function regenerate(MediaResource $resource): void
    {
        GenerateMediaDerivatives::dispatchSync($resource->id);
    }

    private function uploadedJpeg(int $width = 640, int $height = 420): UploadedFile
    {
        $path = $this->temporaryPath('upload.jpg');
        $this->writeSolidJpeg($path, $width, $height);

        return new UploadedFile($path, 'watermark-photo.jpg', 'image/jpeg', null, true);
    }

    private function temporaryPath(string $suffix): string
    {
        $path = sys_get_temp_dir().'/visionsy-wm-'.bin2hex(random_bytes(8)).'-'.$suffix;
        $this->temporaryFiles[] = $path;

        return $path;
    }

    /** @param array{0:int,1:int,2:int} $color */
    private function writeSolidJpeg(string $path, int $width, int $height, array $color = [24, 36, 54]): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, ...$color));
        imagejpeg($image, $path, 95);
        imagedestroy($image);
    }

    /**
     * 指定角落区域的最大亮度：白色 Logo/文字会显著抬高该值；
     * 未绘制水印的角落应保持在背景亮度附近。
     */
    private function maxLuminance(string $path, string $corner): int
    {
        $info = getimagesize($path);
        $this->assertNotFalse($info, "无法读取图像：{$path}");

        $image = match ($info[2]) {
            IMAGETYPE_PNG => imagecreatefrompng($path),
            default => imagecreatefromjpeg($path),
        };

        $this->assertInstanceOf(\GdImage::class, $image);

        $width = imagesx($image);
        $height = imagesy($image);
        $fraction = 0.38;

        $left = str_contains($corner, 'left');
        $top = str_contains($corner, 'top');

        $x1 = $left ? 0 : (int) floor($width * (1 - $fraction));
        $x2 = $left ? (int) ceil($width * $fraction) : $width;
        $y1 = $top ? 0 : (int) floor($height * (1 - $fraction));
        $y2 = $top ? (int) ceil($height * $fraction) : $height;

        $max = 0;

        for ($y = $y1; $y < $y2; $y += 2) {
            for ($x = $x1; $x < $x2; $x += 2) {
                $rgb = imagecolorat($image, $x, $y);
                $luminance = (int) round(
                    0.299 * (($rgb >> 16) & 0xFF)
                    + 0.587 * (($rgb >> 8) & 0xFF)
                    + 0.114 * ($rgb & 0xFF)
                );
                $max = max($max, $luminance);
            }
        }

        imagedestroy($image);

        return $max;
    }
}
