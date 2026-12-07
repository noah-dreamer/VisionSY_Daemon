<?php

namespace Tests\Feature;

use App\Services\Media\ExifToolPreviewConverter;
use App\Services\Media\ExifToolRawConverter;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Exercises the installed ExifTool, including its output filename formatting. */
class ExifToolExtractionTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/visionsy-extraction-'.bin2hex(random_bytes(8));
        mkdir($this->root);
        config(['visionsy.media.raw.converter' => 'exiftool_preview']);
        $this->assertTrue((new ExifToolPreviewConverter)->available(), 'Packaged ExifTool must be available');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    private function dng(bool $withPreview): array
    {
        $image = imagecreatetruecolor(320, 240);
        for ($y = 0; $y < 240; $y++) {
            imageline($image, 0, $y, 319, $y, imagecolorallocate($image, ($y * 7) % 256, ($y * 13) % 256, ($y * 23) % 256));
        }
        ob_start();
        imagejpeg($image, null, 90);
        $jpeg = ob_get_clean();
        imagedestroy($image);
        $this->assertGreaterThan(1024, strlen($jpeg));
        $payload = $withPreview ? $jpeg : '';
        // Minimal DNG IFD with a reduced-resolution JPEG strip; no camera data required.
        $tags = [[254, 4, 1, 1], [256, 4, 1, 320], [257, 4, 1, 240], [259, 3, 1, 7],
            [262, 3, 1, 2], [273, 4, 1, 0], [277, 3, 1, 3], [278, 4, 1, 240],
            [279, 4, 1, strlen($payload)], [50706, 1, 4, 0x00000401]];
        $offset = 8 + 2 + count($tags) * 12 + 4;
        $bytes = "II*\0".pack('Vv', 8, count($tags));
        foreach ($tags as [$tag, $type, $count, $value]) {
            $bytes .= pack('vvVV', $tag, $type, $count, $tag === 273 ? $offset : $value);
        }
        $path = $this->root.'/source.dng';
        file_put_contents($path, $bytes.pack('V', 0).$payload);

        return [$path, $jpeg];
    }

    public function test_both_converters_extract_real_jpeg_to_exact_nested_unicode_and_percent_paths(): void
    {
        [$source, $jpeg] = $this->dng(true);
        $dir = $this->root.'/新目录 %f/预览';
        $result = (new ExifToolPreviewConverter)->toJpeg($source, $dir, 1000);
        $this->assertSame($jpeg, file_get_contents($result['path']));
        $this->assertSame(320, $result['width']);
        $this->assertSame(240, $result['height']);
        $this->assertSame([basename($result['path'])], array_map('basename', glob($dir.'/*')));

        $target = $this->root.'/兼容路径 %t/preview.jpg';
        $legacy = (new ExifToolRawConverter)->convert($source, $target, 1000);
        $this->assertSame($jpeg, file_get_contents($target));
        $this->assertSame(320, $legacy['width']);
        $this->assertSame(['preview.jpg'], array_map('basename', glob(dirname($target).'/*')));
    }

    public function test_missing_embedded_jpeg_fails_without_leaving_extraction_files(): void
    {
        [$source] = $this->dng(false);
        $dir = $this->root.'/empty output';
        try {
            (new ExifToolPreviewConverter)->toJpeg($source, $dir, 1000);
            $this->fail('A DNG without an embedded JPEG must fail conversion');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('RAW', $error->getMessage());
        }
        $this->assertSame([], glob($dir.'/*'));
    }
}
