<?php

namespace App\Support;

use App\Enums\MediaType;
use App\Models\MediaResource;

/**
 * 素材详情页的安全展示模型。
 *
 * 只从数据库字段和白名单元数据键中提炼可公开展示的信息。
 * 原始 metadata、路径、GPS、权限位与内部版本等内容不在此暴露。
 */
final class MediaFacts
{
    private ?array $metadata = null;

    public function __construct(private readonly MediaResource $resource) {}

    public static function from(MediaResource $resource): self
    {
        return new self($resource);
    }

    public function type(): MediaType
    {
        return $this->resource->type instanceof MediaType
            ? $this->resource->type
            : MediaType::Other;
    }

    public function isImage(): bool
    {
        return $this->type() === MediaType::Image;
    }

    public function isVideo(): bool
    {
        return $this->type() === MediaType::Video;
    }

    public function originalName(): string
    {
        return trim((string) $this->resource->original_name);
    }

    public function format(): string
    {
        $ext = strtolower(trim((string) $this->resource->original_ext));

        $label = match ($ext) {
            'jpg', 'jpeg' => 'JPEG',
            'png' => 'PNG',
            'gif' => 'GIF',
            'webp' => 'WebP',
            'avif' => 'AVIF',
            'heic' => 'HEIC',
            'heif' => 'HEIF',
            'tif', 'tiff' => 'TIFF',
            'bmp' => 'BMP',
            'svg' => 'SVG',
            'psd' => 'PSD',
            'ai' => 'AI',
            'pdf' => 'PDF',
            'mp4' => 'MP4',
            'mov' => 'MOV',
            'm4v' => 'M4V',
            'mkv' => 'MKV',
            'webm' => 'WebM',
            'avi' => 'AVI',
            'wmv' => 'WMV',
            'flv' => 'FLV',
            'mp3' => 'MP3',
            'wav' => 'WAV',
            'aac' => 'AAC',
            'flac' => 'FLAC',
            'zip' => 'ZIP',
            '' => '未知',
            default => strtoupper($ext),
        };

        return $this->resource->is_raw === true ? 'RAW · '.$label : $label;
    }

    public function mime(): ?string
    {
        $mime = strtolower(trim((string) $this->resource->mime));

        return $mime !== '' ? $mime : null;
    }

    public function resolution(): ?string
    {
        $width = $this->positiveInt($this->resource->width);
        $height = $this->positiveInt($this->resource->height);

        if ($width !== null && $height !== null) {
            return $width.'×'.$height;
        }

        $width = $this->positiveInt($this->metadataValue([
            'Video.ImageWidth',
            'QuickTime.ImageWidth',
            '*.ImageWidth',
            'EXIF.ExifImageWidth',
            'IFD0.ImageWidth',
            'File.ImageWidth',
        ]));
        $height = $this->positiveInt($this->metadataValue([
            'Video.ImageHeight',
            'QuickTime.ImageHeight',
            '*.ImageHeight',
            'EXIF.ExifImageHeight',
            'IFD0.ImageHeight',
            'File.ImageHeight',
        ]));

        if ($width !== null && $height !== null) {
            return $width.'×'.$height;
        }

        // ExifTool 的 Composite.ImageSize 常写成 “1920x1080”。
        $size = $this->metadataValue(['Composite.ImageSize', '*.ImageSize']);
        if ($size !== null && preg_match('/(\d+)\s*[x×]\s*(\d+)/u', $size, $matches)) {
            return ((int) $matches[1]).'×'.((int) $matches[2]);
        }

        return null;
    }

    public function duration(): ?string
    {
        $seconds = is_numeric($this->resource->duration_seconds)
            ? (float) $this->resource->duration_seconds
            : null;

        if ($seconds === null || $seconds <= 0) {
            $seconds = $this->ratioToFloat($this->metadataValue([
                'File.Duration',
                'QuickTime.Duration',
                '*.Duration',
                '*.MediaDuration',
            ]));
        }

        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        $total = (int) round($seconds);
        $hours = intdiv($total, 3600);
        $minutes = intdiv($total % 3600, 60);
        $remaining = $total % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $remaining)
            : sprintf('%02d:%02d', $minutes, $remaining);
    }

    public function frameRate(): ?string
    {
        if (! $this->isVideo()) {
            return null;
        }

        $fps = $this->ratioToFloat($this->metadataValue([
            'Video.FrameRate',
            'QuickTime.VideoFrameRate',
            'Video.AvgFrameRate',
            '*.VideoFrameRate',
            '*.FrameRate',
            '*.AvgFrameRate',
        ]));

        if ($fps === null || $fps <= 0 || $fps > 1000) {
            return null;
        }

        return $this->trimNumber($fps, 2).' fps';
    }

    public function videoCodec(): ?string
    {
        if (! $this->isVideo()) {
            return null;
        }

        $codec = $this->metadataValue([
            'Video.Codec',
            'QuickTime.CompressorID',
            '*.CompressorID',
            '*.VideoCodec',
            '*.CodecID',
        ]);

        if ($codec === null) {
            return null;
        }

        $normalized = strtolower($codec);

        return match ($normalized) {
            'avc1', 'avc3', 'h264', 'x264' => 'H.264',
            'hvc1', 'hev1', 'h265', 'x265' => 'H.265',
            'vp9', 'vp09' => 'VP9',
            'av01', 'av1' => 'AV1',
            'mp4v' => 'MPEG-4 Visual',
            default => $codec,
        };
    }

    public function uploaderName(): ?string
    {
        return $this->cleanDisplay($this->resource->uploader?->display_name);
    }

    /**
     * 人工补录的公开署名。优先于文件内记录的作者展示。
     */
    public function credit(): ?string
    {
        return $this->cleanDisplay($this->resource->credit);
    }

    /**
     * 活动地点（人工补录）。
     */
    public function venue(): ?string
    {
        return $this->cleanDisplay($this->resource->venue);
    }

    /**
     * 详情页最终展示的署名：人工署名优先，缺失时才回退到文件内作者。
     *
     * @return array{value: string, note: string}|null
     */
    public function attribution(): ?array
    {
        if (($credit = $this->credit()) !== null) {
            return [
                'value' => $credit,
                'note' => '人工补录',
            ];
        }

        if (($byline = $this->byline()) !== null) {
            return [
                'value' => $byline,
                'note' => '来自文件元数据',
            ];
        }

        return null;
    }

    /**
     * 文件内记录的作者 / 摄影师署名。与“投稿者”（上传账号）分开显示。
     */
    public function byline(): ?string
    {
        return $this->metadataValue([
            'XMP.Creator',
            'XMP.Author',
            'XMP.Artist',
            'IPTC.By-line',
            'IPTC.Byline',
            'IPTC.Creator',
            'IPTC.Author',
            'IFD0.Artist',
            'EXIF.Artist',
            'EXIF.Creator',
            'QuickTime.Author',
            'QuickTime.Artist',
            'Matroska.Author',
            'IPTC.Credit',
            'XMP.Credit',
            '*.XPAuthor',
            '*.Artist',
            '*.Creator',
            '*.Author',
            '*.By-line',
            '*.Byline',
            '*.Credit',
        ]);
    }

    /**
     * 拍摄时间：人工补录的 shot_date 优先（日期，不拼时间），其次文件 taken_at。
     * 两者都缺失时只显示上传 / 收录时间，绝不输出“未记录”占位。
     *
     * @return array<int, array{label: string, value: string, note: string}>
     */
    public function timeFacts(): array
    {
        if (($shotDate = $this->shotDateValue()) !== null) {
            return [[
                'label' => '拍摄日期',
                'value' => $shotDate,
                'note' => '人工补录',
            ]];
        }

        if ($this->resource->taken_at !== null) {
            return [[
                'label' => '拍摄时间',
                'value' => $this->resource->taken_at->format('Y-m-d H:i'),
                'note' => '来自文件元数据',
            ]];
        }

        $recordedAt = $this->resource->created_at?->format('Y-m-d H:i');

        if ($recordedAt === null) {
            return [];
        }

        $uploaded = $this->resource->uploaded_by !== null;

        return [[
            'label' => $uploaded ? '上传时间' : '收录时间',
            'value' => $recordedAt,
            'note' => $uploaded ? '按上传记录显示' : '按图库收录记录显示',
        ]];
    }

    private function shotDateValue(): ?string
    {
        $shotDate = $this->resource->shot_date;

        if ($shotDate instanceof \DateTimeInterface) {
            return $shotDate->format('Y-m-d');
        }

        if (is_string($shotDate)
            && preg_match('/^(\d{4}-\d{2}-\d{2})/', trim($shotDate), $matches)
            && $matches[1] !== '0000-00-00') {
            return $matches[1];
        }

        return null;
    }

    /**
     * 精简的摄影参数，仅在图片类型且确有值时返回。
     *
     * @return array<string, string>
     */
    public function photographic(): array
    {
        if (! $this->isImage()) {
            return [];
        }

        $facts = [];

        if (($camera = $this->camera()) !== null) {
            $facts['相机'] = $camera;
        }

        if (($lens = $this->lens()) !== null) {
            $facts['镜头'] = $lens;
        }

        if (($shutter = $this->shutter()) !== null) {
            $facts['快门'] = $shutter;
        }

        if (($aperture = $this->aperture()) !== null) {
            $facts['光圈'] = $aperture;
        }

        if (($iso = $this->iso()) !== null) {
            $facts['ISO'] = $iso;
        }

        if (($focalLength = $this->focalLength()) !== null) {
            $facts['焦距'] = $focalLength;
        }

        return $facts;
    }

    private function camera(): ?string
    {
        if (($camera = $this->cleanDisplay($this->resource->camera)) !== null) {
            return $camera;
        }

        $make = $this->metadataValue(['IFD0.Make', 'EXIF.Make', '*.Make']);
        $model = $this->metadataValue(['IFD0.Model', 'EXIF.Model', '*.Model']);
        $combined = trim(implode(' ', array_filter([$make, $model], static fn ($value) => $value !== null && $value !== '')));

        return $this->cleanDisplay($combined);
    }

    private function lens(): ?string
    {
        return $this->cleanDisplay($this->metadataValue([
            'EXIF.LensModel',
            'XMP.Lens',
            'Composite.LensID',
            '*.LensModel',
            '*.Lens',
            '*.LensID',
        ]));
    }

    private function shutter(): ?string
    {
        $seconds = $this->ratioToFloat($this->metadataValue([
            'EXIF.ExposureTime',
            'Composite.ExposureTime',
            '*.ExposureTime',
        ]));

        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        if ($seconds >= 1) {
            return $this->trimNumber($seconds, 2).' 秒';
        }

        $denominator = (int) round(1 / $seconds);

        return '1/'.max(1, $denominator).' 秒';
    }

    private function aperture(): ?string
    {
        $fNumber = $this->ratioToFloat($this->metadataValue([
            'EXIF.FNumber',
            'Composite.Aperture',
            '*.FNumber',
            '*.ApertureFNumber',
        ]));

        if ($fNumber === null || $fNumber <= 0) {
            return null;
        }

        return 'f/'.$this->trimNumber($fNumber, 1);
    }

    private function iso(): ?string
    {
        $iso = $this->metadataValue([
            'EXIF.ISO',
            '*.ISOSpeedRatings',
            '*.PhotographicSensitivity',
            '*.ISO',
        ]);

        return $iso !== null ? mb_substr($iso, 0, 20) : null;
    }

    private function focalLength(): ?string
    {
        $focalLength = $this->ratioToFloat($this->metadataValue([
            'EXIF.FocalLength',
            'Composite.FocalLength',
            '*.FocalLength',
        ]));

        if ($focalLength === null || $focalLength <= 0) {
            return null;
        }

        return $this->trimNumber($focalLength, 1).' mm';
    }

    /* ---------------- 元数据白名单读取 ---------------- */

    /** @return array<string, mixed> */
    private function metadata(): array
    {
        if ($this->metadata === null) {
            $metadata = $this->resource->metadata;
            $this->metadata = is_array($metadata) ? $metadata : [];
        }

        return $this->metadata;
    }

    /**
     * 按“分组.标签”候选顺序查找第一个可展示的标量值。
     * 分组名使用包含匹配，以兼容 “Tags.quicktime” 等 getID3 分组。
     *
     * @param  array<int, string>  $candidates
     */
    private function metadataValue(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || $candidate === '') {
                continue;
            }

            [$section, $tag] = array_pad(explode('.', $candidate, 2), 2, null);

            if ($tag === null) {
                $section = '*';
                $tag = $candidate;
            }

            foreach ($this->metadata() as $group => $tags) {
                if (! is_array($tags)) {
                    continue;
                }

                $groupName = (string) $group;

                if ($section !== '*'
                    && strcasecmp($groupName, (string) $section) !== 0
                    && ! str_contains(strtolower($groupName), strtolower((string) $section))) {
                    continue;
                }

                foreach ($tags as $name => $value) {
                    if (strcasecmp((string) $name, (string) $tag) !== 0) {
                        continue;
                    }

                    if (($text = $this->textValue($value)) !== null) {
                        return $text;
                    }
                }
            }
        }

        return null;
    }

    /** 把标量或标量数组转换成可安全展示的纯文本。 */
    private function textValue(mixed $value, int $depth = 0): ?string
    {
        if ($depth > 2) {
            return null;
        }

        if (is_array($value)) {
            $parts = [];

            foreach ($value as $item) {
                if (($text = $this->textValue($item, $depth + 1)) !== null) {
                    $parts[] = $text;
                }
            }

            $parts = array_values(array_unique($parts));

            return $parts === [] ? null : mb_substr(implode('、', $parts), 0, 160);
        }

        if (! is_scalar($value) || is_bool($value)) {
            return null;
        }

        $text = trim((string) $value);

        if ($text === '' || str_contains($text, "\0") || ! mb_check_encoding($text, 'UTF-8')) {
            return null;
        }

        // 元数据来自外部文件；详情页只展示纯文本，避免把标记当作 HTML 输出。
        $text = strip_tags($text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = trim($text);

        if ($text === '' || preg_match('/^(?:unknown|n\/?a|none|-+|—+)$/iu', $text)) {
            return null;
        }

        return mb_substr($text, 0, 160);
    }

    private function cleanDisplay(mixed $value, int $maxLength = 120): ?string
    {
        $text = $this->textValue($value);

        if ($text === null) {
            return null;
        }

        $text = mb_substr($text, 0, $maxLength);

        return $text !== '' ? $text : null;
    }

    private function ratioToFloat(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^([+-]?\d+(?:\.\d+)?)\s*\/\s*([+-]?\d+(?:\.\d+)?)$/', $value, $matches)) {
            $denominator = (float) $matches[2];

            return $denominator == 0.0 ? null : (float) $matches[1] / $denominator;
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function positiveInt(mixed $value): ?int
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (! is_scalar($value) || ! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number > 0 ? $number : null;
    }

    private function trimNumber(float $value, int $precision): string
    {
        $formatted = number_format($value, $precision, '.', '');
        $formatted = rtrim(rtrim($formatted, '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
