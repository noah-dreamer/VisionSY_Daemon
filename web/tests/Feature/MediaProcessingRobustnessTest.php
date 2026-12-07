<?php
namespace Tests\Feature;

use App\Jobs\Media\ProcessNewUpload;
use App\Models\MediaResource;
use App\Models\User;
use App\Services\Media\GalleryService;
use App\Services\Media\MediaMetadataService;
use App\Services\Media\PathResolverService;
use App\Services\Media\StorageSourceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MediaProcessingRobustnessTest extends TestCase
{
    use RefreshDatabase;
    private string $root;
    protected function setUp(): void
    {
        parent::setUp();
        $this->root = config('visionsy.media.managed_root').'/processing-'.bin2hex(random_bytes(4));
        mkdir($this->root, 0775, true);
    }
    private function video(): MediaResource
    {
        $video = $this->root.'/zero-date.mp4';
        $process = new Process(['ffmpeg', '-y', '-hide_banner', '-loglevel', 'error', '-f', 'lavfi',
            '-i', 'testsrc2=size=320x240:rate=15', '-t', '2', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $video]);
        $process->setTimeout(20);$process->mustRun();
        $admin = User::factory()->systemAdmin()->create();
        $source = app(StorageSourceService::class)->create(['name'=>'Video robustness', 'root_path'=>$this->root, 'is_writable'=>true], $admin);
        $gallery = app(GalleryService::class)->ensureRootGallery($source);
        Queue::fake();
        $this->actingAs($admin)->post('/media/upload', ['title'=>'Real MP4', 'storage_source_id'=>$source->id,
            'gallery_id'=>$gallery->id, 'file'=>new UploadedFile($video, 'zero-date.mp4', 'video/mp4', null, true)])
            ->assertSessionHasNoErrors()->assertRedirect();
        return MediaResource::sole();
    }
    private function process(MediaResource $resource): void
    {
        app()->call([new ProcessNewUpload($resource->id), 'handle']);
    }
    public function test_real_mp4_with_zero_quicktime_date_reaches_ready_and_interrupted_attempt_can_retry(): void
    {
        $resource = $this->video();
        $this->process($resource);
        $resource->refresh();
        $this->assertNull($resource->taken_at);
        $this->assertSame('ready', $resource->derivative_status);
        $this->assertTrue($resource->has_thumb);
        $this->assertTrue($resource->has_preview);
        $this->assertSame(320, $resource->width);
        $dir = app(PathResolverService::class)->ensureDerivativeDir($resource);
        foreach (['thumb.jpg', 'large.jpg', 'watermarked_jpeg.jpg', 'watermarked_png.png'] as $file) {
            $this->assertGreaterThan(0, filesize($dir.'/'.$file));
        }
        $resource->update(['derivative_status'=>'processing', 'has_preview'=>false]);
        $this->process($resource); // Equivalent to a queue redelivery after the previous process terminated.
        $this->assertSame('ready', $resource->fresh()->derivative_status);
        $this->assertTrue($resource->fresh()->has_preview);
    }
    public function test_failure_recording_does_not_resubmit_invalid_dirty_attributes_or_store_private_error_text(): void
    {
        $resource = $this->video();$resource->update(['derivative_status'=>'processing']);
        $resource->taken_at = '-0001-11-30 00:00:00';
        $method = new \ReflectionMethod(ProcessNewUpload::class, 'recordFailure');
        $method->invoke(new ProcessNewUpload($resource->id), $resource, new \RuntimeException('SQL and private-marker'));
        $fresh = $resource->fresh();
        $this->assertSame('failed', $fresh->derivative_status);
        $this->assertNull($fresh->taken_at);
        $this->assertStringNotContainsString('private-marker', $fresh->derivative_error);
        (new ProcessNewUpload($resource->id))->failed(new \RuntimeException('private-marker'));
        $this->assertSame('failed', $resource->fresh()->derivative_status);
        $this->process($fresh);
        (new ProcessNewUpload($resource->id))->failed(new \RuntimeException('late terminal callback'));
        $this->assertSame('ready', $resource->fresh()->derivative_status);
    }
    public function test_metadata_dates_reject_invalid_calendar_zero_and_offset_values(): void
    {
        $method = new \ReflectionMethod(MediaMetadataService::class, 'parseTakenAt');
        $service = app(MediaMetadataService::class);
        foreach (['0000:00:00 00:00:00', '2026:02:30 12:00:00', '2026:12:07 24:00:00',
            '2026-12-07T12:00:00+99:99', '0999-01-01T00:00:00', 'garbage'] as $date) {
            $this->assertNull($method->invoke($service, $date));
        }
        config(['app.timezone'=>'Asia/Shanghai']);
        $this->assertSame('2024-02-29 12:34:56', $method->invoke($service, '2024:02:29 12:34:56'));
        $this->assertSame('2026-12-07 20:00:00', $method->invoke($service, '2026-12-07T12:00:00.123Z'));
    }
}
