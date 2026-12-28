<?php

namespace App\Console\Commands;

use App\Enums\DerivativeStatus;
use App\Enums\MediaType;
use App\Models\MediaResource;
use App\Services\Media\ImageDerivativeService;
use App\Services\Media\MediaPreviewConverter;
use App\Services\Media\PathResolverService;
use App\Services\Media\VideoFrameExtractor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class RefreshMediaWatermarksCommand extends Command
{
    protected $signature = 'media:refresh-watermarks {--id=* : 限定素材 ID，可重复} {--apply : 实际替换派生文件}';

    protected $description = '检查并重建已存在的照片和视频封面水印，默认只读。';

    public function handle(
        PathResolverService $paths,
        ImageDerivativeService $images,
        MediaPreviewConverter $converter,
    ): int {
        $ids = array_unique($this->option('id'));
        foreach ($ids as $id) {
            if (! preg_match('/^[1-9][0-9]*$/D', (string) $id)) {
                $this->error('素材 ID 必须为正整数。');

                return self::INVALID;
            }
        }
        $apply = $this->option('apply');
        $resources = MediaResource::query()->with(['storageSource', 'gallery'])
            ->notMissing()->whereIn('type', [MediaType::Image->value, MediaType::Video->value])
            ->where(fn ($query) => $query->where('has_thumb', true)->orWhere('has_preview', true))
            ->when($ids, fn ($query) => $query->whereIn('id', $ids));

        $count = $resources->count();
        if ($ids && count($ids) !== $count) {
            $this->error('部分 ID 不存在、已缺失或无可刷新派生图，未执行。');

            return self::FAILURE;
        }
        $this->info(($apply ? '重建' : '只读检查，使用 --apply 重建').' · '.$count.' 项');
        $failed = 0;
        foreach ($resources->lazyById(25) as $resource) {
            try {
                $original = $paths->resolveOriginalAbsolute($resource);
                $directory = $this->directory($resource, $paths);
                $files = $this->targets($resource, $original, $directory);
                $checksum = hash_file('sha256', $original);
                if ($checksum === false || ($resource->checksum_sha256 && ! hash_equals($resource->checksum_sha256, $checksum))) {
                    throw new RuntimeException('原件校验未通过，请核对索引。');
                }
                if ($resource->source_identity && ! $resource->isLegacy()) {
                    $identity = hash('sha256', str_replace('\\', '/', $resource->relative_path).'|'.filesize($original).'|'.filemtime($original));
                    if (! hash_equals($resource->source_identity, $identity)) {
                        throw new RuntimeException('文件大小或时间已变化，请核对索引。');
                    }
                }
                if (! $apply) {
                    $this->line("#{$resource->id} 可重建");

                    continue;
                }

                $updated = $this->refresh($resource, $original, $checksum, $directory, $files, $images, $converter);
                $this->line("#{$resource->id} 替换 {$updated} 个文件");
            } catch (Throwable $error) {
                $failed++;
                $this->error("#{$resource->id} ".$error->getMessage());
            }
        }
        $this->info("完成 {$count} 项，失败 {$failed} 项。");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function directory(MediaResource $resource, PathResolverService $paths): string
    {
        if ($resource->derivative_status === DerivativeStatus::Processing->value) {
            throw new RuntimeException('正在生成预览，请在队列完成后重试。');
        }
        if ($resource->isLegacy()) {
            $paths->validateRelativePath($resource->storage_dir);

            $directory = dirname($paths->resolveLegacyOriginalAbsolute($resource));
            $paths->validateWithinRoot($directory, Storage::disk('local')->path('media'));

            return $directory;
        }
        $source = $resource->storageSource;
        if (! $source->is_enabled || $source->is_read_only) {
            throw new RuntimeException('存储源已禁用或只读。');
        }
        $gallery = $paths->resolvePath($source->root_path, $resource->gallery->relative_path);
        $base = $gallery.'/'.PathResolverService::DERIVATIVE_DIR;
        if (is_link($base) || is_link($base.'/'.$resource->id)) {
            throw new RuntimeException('派生目录不能为符号链接。');
        }

        return $base.'/'.$resource->id;
    }

    /** @return list<string> */
    private function targets(MediaResource $resource, string $original, string $directory): array
    {
        $files = $resource->isLegacy()
            ? ['thumb.jpg', 'preview.jpg']
            : ['thumb.jpg', 'large.jpg', 'watermarked_jpeg.jpg', 'watermarked_png.png'];
        foreach ($files as $name) {
            $target = $directory.'/'.$name;
            if (is_link($target) || (file_exists($target) && (! is_file($target) || realpath($target) === realpath($original)))) {
                throw new RuntimeException('派生目标异常，已拒绝写入。');
            }
        }

        return $files;
    }

    /** @param list<string> $files */
    private function refresh(
        MediaResource $resource,
        string $original,
        string $checksum,
        string $directory,
        array $files,
        ImageDerivativeService $images,
        MediaPreviewConverter $converter,
    ): int {
        // 暂存文件和最终目标位于同一挂载点。失败时不向用户暴露写到一半的图。
        $stage = $directory.'/.wm-'.bin2hex(random_bytes(10));
        if (! mkdir($stage, 0775, true)) {
            throw new RuntimeException('无法创建暂存目录。');
        }
        try {
            $input = $original;
            if ($resource->type === MediaType::Video) {
                $input = VideoFrameExtractor::extract($original, $stage.'/frame.jpg')
                    ?? throw new RuntimeException('视频抽帧失败。');
            } elseif ($resource->is_raw) {
                $input = $converter->toJpeg($original, $stage, (int) config('visionsy.media.preview_max_edge', 1600))['path'];
            }

            $staged = array_map(fn ($file) => $stage.'/'.$file, $files);
            if ($resource->isLegacy()) {
                $images->generate($input, $staged[0], $staged[1], $resource->watermarkPosition(), $resource->watermark_text);
            } else {
                $images->generateVariants($input, $resource, ...$staged);
            }

            // 全部可解码、格式正确、原件校验一致后才逐个原子替换。重复执行跳过未变化的文件。
            $changes = [];
            foreach ($files as $name) {
                $file = $stage.'/'.$name;
                $decoded = str_ends_with($name, '.png') ? imagecreatefrompng($file) : imagecreatefromjpeg($file);
                if (! $decoded || min(imagesx($decoded), imagesy($decoded)) < 8) {
                    throw new RuntimeException("派生图校验失败 {$name}");
                }
                unset($decoded);
                $target = $directory.'/'.$name;
                if (! is_file($target) || hash_file('sha256', $file) !== hash_file('sha256', $target)) {
                    $changes[$file] = $target;
                }
            }
            if (! hash_equals($checksum, hash_file('sha256', $original))) {
                throw new RuntimeException('原件在重建期间发生变化。');
            }
            foreach ($changes as $file => $target) {
                if (! rename($file, $target)) {
                    throw new RuntimeException('派生图替换失败，请重试。');
                }
            }

            return count($changes);
        } finally {
            File::deleteDirectory($stage);
        }
    }
}
