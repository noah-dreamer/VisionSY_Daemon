<?php

namespace App\Services\Media;

use Symfony\Component\Process\Process;
use Throwable;

/**
 * Extracts a single representative still frame from a video for preview generation.
 *
 * Short clips (<= 1 second) have no frame at exactly 1 second, so the first
 * attempt may legitimately produce nothing. A second attempt at 0 seconds then
 * captures the opening frame instead of failing the whole upload.
 */
final class VideoFrameExtractor
{
    /** Keep the combined runtime within the original single-process budget. */
    private const TOTAL_TIMEOUT_SECONDS = 30;

    /** Each of the two attempts may use at most half of the total budget. */
    private const ATTEMPT_TIMEOUT_SECONDS = 15;

    public static function extract(string $videoPath, string $framePath): ?string
    {
        // Only local files are supported; never treat the input as a URL.
        if (! is_file($videoPath) || ! is_readable($videoPath)) {
            return null;
        }

        // A frame left over from an earlier run must never pass as this run's output.
        if (is_file($framePath) && ! @unlink($framePath)) {
            return null;
        }

        $bin = (string) (config('visionsy.media.ffmpeg_path') ?: 'ffmpeg');
        $deadline = microtime(true) + self::TOTAL_TIMEOUT_SECONDS;

        // Prefer a representative frame at 1s; fall back to the opening frame.
        foreach ([1, 0] as $seekSeconds) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                break;
            }

            $process = new Process([
                $bin,
                '-nostdin',
                '-hide_banner',
                '-loglevel', 'error',
                '-y',
                '-ss', (string) $seekSeconds,
                '-i', $videoPath,
                '-frames:v', '1',
                '-q:v', '3',
                $framePath,
            ]);
            $process->setTimeout(min(self::ATTEMPT_TIMEOUT_SECONDS, $remaining));

            try {
                $process->run();
            } catch (Throwable) {
                // Timeout or launch failure: discard whatever may have been written.
            }

            if ($process->isSuccessful() && self::isUsableFrame($framePath)) {
                return $framePath;
            }

            // Never let a failed or partial attempt be reused by the next attempt.
            if (is_file($framePath)) {
                @unlink($framePath);
            }
        }

        return null;
    }

    private static function isUsableFrame(string $framePath): bool
    {
        if (! is_file($framePath) || (int) filesize($framePath) < 1) {
            return false;
        }

        $info = @getimagesize($framePath);

        return is_array($info)
            && (int) ($info[0] ?? 0) > 0
            && (int) ($info[1] ?? 0) > 0
            && ($info['mime'] ?? '') === 'image/jpeg';
    }
}
