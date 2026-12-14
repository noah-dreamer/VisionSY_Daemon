<?php

namespace Tests\Feature;

use App\Enums\DerivativeStatus;
use App\Jobs\Media\ProcessNewUpload;
use App\Models\MediaResource;
use App\Models\User;
use App\Services\Media\DerivativeVariant;
use App\Services\Media\GalleryService;
use App\Services\Media\PathResolverService;
use App\Services\Media\StorageSourceService;
use App\Services\Media\VideoFrameExtractor;
use GdImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ShortVideoPreviewTest extends TestCase
{
    use RefreshDatabase;

    private string $root = '';

    private array $originalConfig = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! extension_loaded('gd')) {
            $this->markTestSkipped('PHP GD 扩展不可用。');
        }

        $this->originalConfig = [
            'visionsy.media.allowed_roots' => config('visionsy.media.allowed_roots'),
        ];

        $this->root = sys_get_temp_dir().'/visionsy-short-video-'.bin2hex(random_bytes(8));
        File::ensureDirectoryExists($this->root);
        config(['visionsy.media.allowed_roots' => [$this->root]]);
    }

    protected function tearDown(): void
    {
        if ($this->originalConfig !== []) {
            config($this->originalConfig);
        }
        if ($this->root !== '') {
            File::deleteDirectory($this->root);
        }
        parent::tearDown();
    }

    private function ffmpeg(): string
    {
        return (string) (config('visionsy.media.ffmpeg_path') ?: 'ffmpeg');
    }

    private function makeVideo(string $path, float $seconds): void
    {
        File::ensureDirectoryExists(dirname($path));

        $process = new Process([
            $this->ffmpeg(),
            '-y', '-hide_banner', '-loglevel', 'error',
            '-f', 'lavfi', '-i', 'testsrc2=size=640x360:rate=25',
            '-t', (string) $seconds,
            '-c:v', 'libx264', '-pix_fmt', 'yuv420p',
            $path,
        ]);
        $process->setTimeout(20);
        $process->mustRun();

        $this->assertFileExists($path);
        $this->assertGreaterThan(0, (int) filesize($path));
    }

    private function createStaleJpeg(string $path): void
    {
        $image = imagecreatetruecolor(320, 180);
        imagefilledrectangle($image, 0, 0, 319, 179, imagecolorallocate($image, 10, 200, 10));
        imagejpeg($image, $path, 85);
        imagedestroy($image);
    }

    private function assertDecodableJpeg(string $path): void
    {
        $this->assertFileExists($path);
        $this->assertGreaterThan(0, (int) filesize($path));

        $info = @getimagesize($path);
        $this->assertIsArray($info);
        $this->assertSame('image/jpeg', $info['mime'] ?? null);
        $this->assertGreaterThan(0, (int) $info[0]);
        $this->assertGreaterThan(0, (int) $info[1]);

        $image = @imagecreatefromjpeg($path);
        $this->assertInstanceOf(GdImage::class, $image, '预览帧必须是可解码的 JPEG');
        if ($image instanceof GdImage) {
            imagedestroy($image);
        }
    }

    public function test_extractor_generates_decodable_frames_for_half_second_one_second_and_two_second_clips(): void
    {
        foreach (['0.2' => 0.2, '1' => 1.0, '2' => 2.0] as $label => $seconds) {
            $video = $this->root."/clip-{$label}.mp4";
            $frame = $this->root."/clip-{$label}.jpg";
            $this->makeVideo($video, $seconds);

            $result = VideoFrameExtractor::extract($video, $frame);

            $this->assertSame($frame, $result, "时长 {$seconds}s 的视频应生成预览帧");
            $this->assertDecodableJpeg($frame);
        }
    }

    public function test_invalid_video_returns_null_and_removes_stale_target_frame(): void
    {
        $video = $this->root.'/broken.mp4';
        file_put_contents($video, str_repeat("\x00", 4096));

        $frame = $this->root.'/stale.jpg';
        $this->createStaleJpeg($frame);
        $this->assertDecodableJpeg($frame);

        $result = VideoFrameExtractor::extract($video, $frame);

        $this->assertNull($result, '无效视频不得返回旧帧');
        $this->assertFileDoesNotExist($frame, '旧帧必须在尝试前被清理，不能冒充新输出');
    }

    public function test_stale_target_frame_is_replaced_by_a_fresh_video_frame(): void
    {
        $video = $this->root.'/short.mp4';
        $this->makeVideo($video, 0.2);

        $frame = $this->root.'/reused-frame.jpg';
        $this->createStaleJpeg($frame);
        $staleBytes = file_get_contents($frame);

        $result = VideoFrameExtractor::extract($video, $frame);

        $this->assertSame($frame, $result);
        $this->assertDecodableJpeg($frame);
        $this->assertNotSame($staleBytes, file_get_contents($frame), '输出必须是新生成的帧');
    }

    public function test_real_http_upload_of_one_second_h264_clip_reaches_ready_with_real_derivatives(): void
    {
        $admin = User::factory()->systemAdmin()->create();

        $source = app(StorageSourceService::class)->create([
            'name' => 'Short video source',
            'root_path' => $this->root,
            'is_writable' => true,
        ], $admin);
        $gallery = app(GalleryService::class)->ensureRootGallery($source);

        $videoPath = $this->root.'/native-short.mp4';
        $this->makeVideo($videoPath, 1.0);

        // The upload endpoint dispatches the real job; keep it from running twice.
        Queue::fake();

        $this->actingAs($admin)->post(route('media.store'), [
            'title' => '一秒短视频',
            'storage_source_id' => $source->id,
            'gallery_id' => $gallery->id,
            'file' => new UploadedFile($videoPath, 'native-short.mp4', 'video/mp4', null, true),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $resource = MediaResource::sole();
        $this->assertFileExists($this->root.'/'.$resource->relative_path, '上传原件必须保留');

        app()->call([new ProcessNewUpload($resource->id), 'handle']);

        $resource->refresh();
        $this->assertSame('video', $resource->type->value);
        $this->assertSame(DerivativeStatus::Ready->value, $resource->derivative_status);
        $this->assertTrue($resource->has_thumb);
        $this->assertTrue($resource->has_preview);
        $this->assertSame(640, $resource->width);
        $this->assertSame(360, $resource->height);

        $pathResolver = app(PathResolverService::class);
        foreach (DerivativeVariant::cases() as $variant) {
            $path = $pathResolver->resolveNewDerivativeAbsolute($resource, $variant);
            $this->assertFileExists($path, "派生文件 {$variant->value} 应真实存在");
            $this->assertGreaterThan(0, (int) filesize($path));

            $info = @getimagesize($path);
            $this->assertIsArray($info);
            $this->assertGreaterThan(0, (int) $info[0]);
            $this->assertGreaterThan(0, (int) $info[1]);
        }
    }
}
