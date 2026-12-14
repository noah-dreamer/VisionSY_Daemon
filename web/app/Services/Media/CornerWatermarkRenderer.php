<?php

namespace App\Services\Media;

use GdImage;

/**
 * 单角品牌水印：透明 Logo 白色化 + 柔和阴影 + 白色自定义文字。
 *
 * 采用 B 站式单行横排（左 Logo、右文字，垂直视觉居中），尺寸按图片短边
 * 等比缩放；整条水印宽度不超过图宽的 43%，窄竖图放不下时可自动拆两行。
 * 浅色背景只绘制贴合水印的轻微圆角衬底，避免出现大片深色块。
 */
final class CornerWatermarkRenderer
{
    public const POSITIONS = ['top-left', 'top-right', 'bottom-left', 'bottom-right'];

    public const DEFAULT_POSITION = 'bottom-right';

    public const DEFAULT_TEXT = 'VisionSY';

    /** 前后端统一限制：20 个 Unicode 码点。 */
    public const MAX_TEXT_LENGTH = 20;

    /** Logo 高度约为图片短边的 5.6%。 */
    private const LOGO_HEIGHT_RATIO = 0.056;

    /** 正文字形实际高度约为短边的 3.4%。 */
    private const TEXT_HEIGHT_RATIO = 0.034;

    /** GD 的 imagettftext 字号单位为 pt（默认 96 DPI）：1pt = 96/72 px。 */
    private const GD_POINT_TO_PIXEL = 0.75;

    /** 整条水印（Logo + 间距 + 文字）最大占图宽比例。 */
    private const MAX_WIDTH_RATIO = 0.43;

    /** 高宽比超过该值视为窄竖图，允许文字拆成两行。 */
    private const PORTRAIT_WRAP_RATIO = 1.15;

    /** C0 / DEL / C1 控制字符（不含 ZWJ 等格式字符，以免破坏 emoji 组合）。 */
    private const CONTROL_PATTERN = '/[\x00-\x1F\x7F\x{0080}-\x{009F}]/u';

    /** @var array<string, GdImage|null> 已裁剪透明边的原始 Logo（同一请求内复用） */
    private array $rawLogoCache = [];

    /** @var array<string, array{0: GdImage, 1: GdImage}> 指定尺寸的白色 Logo 与剪影阴影 */
    private array $preparedLogoCache = [];

    private bool $fontResolved = false;

    private ?string $fontPath = null;

    public function apply(
        GdImage $image,
        ?string $position = null,
        ?string $text = null,
        ?string $logoPath = null,
    ): void {
        $width = imagesx($image);
        $height = imagesy($image);

        if ($width < 8 || $height < 8) {
            return;
        }

        $position = self::normalizePosition($position);
        $text = self::resolveText($text);
        $logoPath ??= public_path('images/brand/logo.png');

        $this->render($image, $width, $height, $position, $text, $logoPath);
    }

    /* ------------------------------------------------------------------ */
    /* 设置解析与校验                                                      */
    /* ------------------------------------------------------------------ */

    public static function normalizePosition(?string $position): string
    {
        return is_string($position) && in_array($position, self::POSITIONS, true)
            ? $position
            : self::DEFAULT_POSITION;
    }

    /**
     * 适合写入数据库的文本：去除控制字符、首尾空白；空文本返回 null。
     * 超过 20 码点时截断（HTTP 层会先以校验错误拒绝，这里是纵深防御）。
     */
    public static function storedText(?string $text): ?string
    {
        if (! is_string($text) || ! mb_check_encoding($text, 'UTF-8')) {
            return null;
        }

        $clean = preg_replace(self::CONTROL_PATTERN, '', $text);

        if (! is_string($clean)) {
            return null;
        }

        $clean = trim($clean);

        if ($clean === '') {
            return null;
        }

        if (mb_strlen($clean, 'UTF-8') > self::MAX_TEXT_LENGTH) {
            $clean = mb_substr($clean, 0, self::MAX_TEXT_LENGTH, 'UTF-8');
        }

        return $clean;
    }

    /**
     * 实际绘制用文本：未填写时回退到站点默认值（VisionSY）。
     */
    public static function resolveText(?string $text): string
    {
        return self::storedText($text) ?? self::defaultText();
    }

    public static function defaultText(): string
    {
        $configured = config('visionsy.media.watermark_text', self::DEFAULT_TEXT);

        return self::storedText(is_string($configured) ? $configured : null) ?? self::DEFAULT_TEXT;
    }

    public static function textLength(?string $text): int
    {
        return is_string($text) ? mb_strlen($text, 'UTF-8') : 0;
    }

    public static function containsControlCharacters(?string $text): bool
    {
        return is_string($text) && preg_match(self::CONTROL_PATTERN, $text) === 1;
    }

    /* ------------------------------------------------------------------ */
    /* 排版与绘制                                                          */
    /* ------------------------------------------------------------------ */

    private function render(GdImage $image, int $width, int $height, string $position, string $text, string $logoPath): void
    {
        $font = $this->resolveFont();
        $rawLogo = $this->loadLogo($logoPath);

        $minEdge = min($width, $height);
        $margin = max(1, (int) round($minEdge * 0.028));
        $maxWidth = max(1, $width - $margin * 2);
        $maxHeight = max(1, $height - $margin * 2);

        if ($maxWidth < 4 || $maxHeight < 4) {
            return;
        }

        $logoAspect = $rawLogo !== null
            ? imagesx($rawLogo) / max(1, imagesy($rawLogo))
            : 0.0;

        $logoHeight = $rawLogo !== null
            ? (int) max(2, round($minEdge * self::LOGO_HEIGHT_RATIO))
            : 0;
        if ($rawLogo !== null) {
            $logoHeight = min($logoHeight, (int) max(2, floor($maxHeight * 0.5)));
        }

        $logoWidth = $rawLogo !== null
            ? (int) max(1, round($logoAspect * $logoHeight))
            : 0;

        // 43% 图宽是整条水印（Logo + 间距 + 文字）的硬上限。
        $maxBlockWidth = min($maxWidth, (int) max(1, floor($width * self::MAX_WIDTH_RATIO)));

        // Logo 比例过宽时收窄 Logo，给正文留出空间。
        if ($rawLogo !== null && $text !== '') {
            $logoWidthLimit = (int) max(1, floor($maxBlockWidth * 0.5));
            if ($logoWidth > $logoWidthLimit) {
                $logoWidth = $logoWidthLimit;
                $logoHeight = (int) max(2, round($logoWidth / max(0.0001, $logoAspect)));
            }
        }
        $logoWidth = min($logoWidth, $maxBlockWidth);

        $gap = ($rawLogo !== null && $font !== null)
            ? (int) max(2, round($logoHeight * 0.32))
            : 0;

        // GD 字号是 pt（96 DPI），实际字形像素高约为 pt 的 4/3。
        $targetTextPx = $minEdge * self::TEXT_HEIGHT_RATIO;
        $fontSize = $font !== null
            ? (int) max(4, round($targetTextPx * self::GD_POINT_TO_PIXEL))
            : 0;

        $lines = [];
        $textMetrics = ['width' => 0, 'height' => 0, 'lineHeight' => 0, 'items' => []];

        if ($font !== null) {
            $textBudget = (int) max(1, $maxBlockWidth - $logoWidth - $gap);
            $allowWrap = $height > $width * self::PORTRAIT_WRAP_RATIO
                && mb_strlen($text, 'UTF-8') > 2;

            [$fontSize, $lines, $textMetrics] = $this->fitText(
                $font,
                $fontSize,
                $text,
                $textBudget,
                $allowWrap,
            );
        }

        $hasText = $font !== null && $lines !== [] && $textMetrics['width'] > 0;
        $gap = $hasText ? $gap : 0;

        $blockWidth = (int) ($logoWidth + $gap + $textMetrics['width']);
        $blockHeight = (int) max($logoHeight, $textMetrics['height']);

        if ($blockWidth <= 0 || $blockHeight <= 0) {
            return;
        }

        // 极小图兜底：整体等比收缩，避免越界。
        if ($blockWidth > $maxWidth || $blockHeight > $maxHeight) {
            $scale = min(
                $maxWidth / max(1, $blockWidth),
                $maxHeight / max(1, $blockHeight),
            );

            if ($scale < 1.0) {
                if ($rawLogo !== null) {
                    $logoWidth = (int) max(1, floor($logoWidth * $scale));
                    $logoHeight = (int) max(1, floor($logoHeight * $scale));
                }
                if ($hasText) {
                    $fontSize = (int) max(4, floor($fontSize * $scale));
                    $textMetrics = $this->measureLines($font, $fontSize, $lines);
                    $gap = $rawLogo !== null ? (int) max(1, round($logoHeight * 0.32)) : 0;
                }
                $blockWidth = (int) ($logoWidth + ($hasText ? $gap : 0) + $textMetrics['width']);
                $blockHeight = (int) max($logoHeight, $textMetrics['height']);
            }
        }

        $x = str_ends_with($position, '-left')
            ? $margin
            : $width - $margin - $blockWidth;
        $y = str_starts_with($position, 'top-')
            ? $margin
            : $height - $margin - $blockHeight;

        $x = max(0, min($x, $width - $blockWidth));
        $y = max(0, min($y, $height - $blockHeight));

        imagealphablending($image, true);

        $this->maybeDrawScrim($image, $width, $height, $x, $y, $blockWidth, $blockHeight, $minEdge);

        if ($rawLogo !== null && $logoWidth > 0 && $logoHeight > 0) {
            $logoY = $y + intdiv(max(0, $blockHeight - $logoHeight), 2);
            $this->drawLogo($image, $rawLogo, $x, $logoY, $logoWidth, $logoHeight);
        }

        if ($hasText) {
            $textX = $x + $logoWidth + $gap;
            $textTop = $y + intdiv(max(0, $blockHeight - $textMetrics['height']), 2);
            $this->drawText(
                $image,
                $font,
                $fontSize,
                $lines,
                $textMetrics,
                $textX,
                $textMetrics['width'],
                $textTop,
            );
        }
    }

    /**
     * 在可用宽度内缩放字号；窄竖图单行放不下时平衡拆成两行。
     *
     * @return array{0: int, 1: list<string>, 2: array{width:int,height:int,lineHeight:int,items:list<array>}}
     */
    private function fitText(
        string $font,
        int $preferredSize,
        string $text,
        int $maxWidth,
        bool $allowWrap,
    ): array {
        $maxWidth = max(1, $maxWidth);
        $lines = [$text];
        $metrics = $this->measureLines($font, $preferredSize, $lines);

        if ($metrics['width'] <= $maxWidth || $metrics['width'] <= 0) {
            return [$preferredSize, $lines, $metrics];
        }

        if ($allowWrap && mb_strlen($text, 'UTF-8') > 2) {
            $wrapped = $this->splitEvenly($text);
            $wrappedMetrics = $this->measureLines($font, $preferredSize, $wrapped);

            if ($wrappedMetrics['width'] <= $maxWidth || $wrappedMetrics['width'] <= 0) {
                return [$preferredSize, $wrapped, $wrappedMetrics];
            }

            $size = max(4, (int) floor($preferredSize * $maxWidth / $wrappedMetrics['width']));

            return [$size, $wrapped, $this->measureLines($font, $size, $wrapped)];
        }

        $size = max(4, (int) floor($preferredSize * $maxWidth / $metrics['width']));

        return [$size, $lines, $this->measureLines($font, $size, $lines)];
    }

    /**
     * @param  list<string>  $lines
     * @return array{width:int,height:int,lineHeight:int,items:list<array{text:string,bbox:array,width:int,height:int,x0:int,y0:int}>}
     */
    private function measureLines(string $font, int $size, array $lines): array
    {
        $items = [];
        $maxWidth = 0;
        $maxLineHeight = 0;

        foreach ($lines as $line) {
            $bbox = imagettfbbox($size, 0, $font, $line);

            if ($bbox === false) {
                return ['width' => 0, 'height' => 0, 'lineHeight' => 0, 'items' => []];
            }

            $x0 = (int) min($bbox[0], $bbox[2], $bbox[4], $bbox[6]);
            $x1 = (int) max($bbox[0], $bbox[2], $bbox[4], $bbox[6]);
            $y0 = (int) min($bbox[1], $bbox[3], $bbox[5], $bbox[7]);
            $y1 = (int) max($bbox[1], $bbox[3], $bbox[5], $bbox[7]);

            $lineWidth = max(0, $x1 - $x0);
            $lineHeight = max(0, $y1 - $y0);

            $items[] = [
                'text' => $line,
                'bbox' => $bbox,
                'width' => $lineWidth,
                'height' => $lineHeight,
                'x0' => $x0,
                'y0' => $y0,
            ];

            $maxWidth = max($maxWidth, $lineWidth);
            $maxLineHeight = max($maxLineHeight, $lineHeight);
        }

        $lineGap = count($items) > 1 ? (int) max(1, round($size * 0.15)) : 0;
        $totalHeight = count($items) * $maxLineHeight + max(0, count($items) - 1) * $lineGap;

        return [
            'width' => $maxWidth,
            'height' => $totalHeight,
            'lineHeight' => $maxLineHeight,
            'items' => $items,
        ];
    }

    /** @return list<string> */
    private function splitEvenly(string $text): array
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);

        if (! is_array($chars) || count($chars) <= 1) {
            return [$text];
        }

        $mid = (int) ceil(count($chars) / 2);

        return [
            implode('', array_slice($chars, 0, $mid)),
            implode('', array_slice($chars, $mid)),
        ];
    }

    /**
     * 浅色背景只加贴合水印的轻微圆角衬底，保证白色文字可读；深色背景保持干净。
     */
    private function maybeDrawScrim(
        GdImage $image,
        int $width,
        int $height,
        int $x,
        int $y,
        int $blockWidth,
        int $blockHeight,
        int $minEdge,
    ): void {
        // 衬底紧贴水印，不做大片深色底。
        $pad = max(1, (int) round($minEdge * 0.006));
        $x1 = max(0, $x - $pad);
        $y1 = max(0, $y - $pad);
        $x2 = min($width - 1, $x + $blockWidth + $pad);
        $y2 = min($height - 1, $y + $blockHeight + $pad);

        if ($x2 <= $x1 || $y2 <= $y1) {
            return;
        }

        $luminance = $this->averageLuminance($image, $x1, $y1, $x2, $y2);

        if ($luminance <= 170.0) {
            return;
        }

        // 背景越亮略增不透明度，但最高约 20%，保持“轻微衬底”。
        $alpha = (int) max(96, min(114, 114 - ($luminance - 170.0) * 0.15));
        $color = imagecolorallocatealpha($image, 8, 12, 20, $alpha);
        $radius = max(3, min(10, (int) round($blockHeight * 0.28)));

        $this->fillRoundedRect($image, $x1, $y1, $x2, $y2, $radius, $color);
    }

    private function averageLuminance(GdImage $image, int $x1, int $y1, int $x2, int $y2): float
    {
        $width = imagesx($image);
        $height = imagesy($image);

        $x1 = max(0, min($x1, $width - 1));
        $y1 = max(0, min($y1, $height - 1));
        $x2 = max($x1, min($x2, $width - 1));
        $y2 = max($y1, min($y2, $height - 1));

        $stepX = max(1, intdiv(max(1, $x2 - $x1 + 1), 28));
        $stepY = max(1, intdiv(max(1, $y2 - $y1 + 1), 28));

        $sum = 0.0;
        $samples = 0;

        for ($y = $y1; $y <= $y2; $y += $stepY) {
            for ($x = $x1; $x <= $x2; $x += $stepX) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $sum += 0.299 * $r + 0.587 * $g + 0.114 * $b;
                $samples++;
            }
        }

        return $samples > 0 ? $sum / $samples : 0.0;
    }

    private function fillRoundedRect(GdImage $image, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        if ($x2 <= $x1 || $y2 <= $y1) {
            imagefilledrectangle($image, $x1, $y1, $x2, $y2, $color);

            return;
        }

        $radius = max(0, min($radius, intdiv(min($x2 - $x1, $y2 - $y1), 2)));

        if ($radius === 0) {
            imagefilledrectangle($image, $x1, $y1, $x2, $y2, $color);

            return;
        }

        // 每一横行只调用一次 imageline：半透明衬底只与底图混合一次，
        // 不会因矩形与圆角叠加而出现深浅条纹和圆斑。
        $radiusSquared = $radius * $radius;
        $topCenter = $y1 + $radius;
        $bottomCenter = $y2 - $radius;

        for ($y = $y1; $y <= $y2; $y++) {
            $inset = 0;

            if ($y < $topCenter) {
                $dy = $topCenter - $y;
                $inset = $radius - (int) floor(sqrt((float) max(0, $radiusSquared - $dy * $dy)));
            } elseif ($y > $bottomCenter) {
                $dy = $y - $bottomCenter;
                $inset = $radius - (int) floor(sqrt((float) max(0, $radiusSquared - $dy * $dy)));
            }

            $startX = $x1 + $inset;
            $endX = $x2 - $inset;

            if ($endX < $startX) {
                continue;
            }

            imageline($image, $startX, $y, $endX, $y, $color);
        }
    }

    private function drawLogo(GdImage $image, GdImage $rawLogo, int $x, int $y, int $width, int $height): void
    {
        if ($width < 1 || $height < 1) {
            return;
        }

        [$white, $shadow] = $this->prepareLogo($rawLogo, $width, $height);
        $offset = max(1, (int) round(min($width, $height) * 0.035));

        // 两圈偏移剪影叠加 = 柔和描边 + 阴影；深色阴影在深浅背景上都有效。
        foreach ([1, 2] as $ring) {
            $delta = $offset * $ring;
            foreach ([
                [-1, 0], [1, 0], [0, -1], [0, 1],
                [-1, -1], [1, -1], [-1, 1], [1, 1],
            ] as [$dx, $dy]) {
                imagecopy($image, $shadow, $x + $dx * $delta, $y + $dy * $delta, 0, 0, $width, $height);
            }
        }

        imagecopy($image, $white, $x, $y, 0, 0, $width, $height);
    }

    /**
     * @param  list<string>  $lines
     * @param  array{width:int,height:int,lineHeight:int,items:list<array>}  $metrics
     */
    private function drawText(
        GdImage $image,
        string $font,
        int $fontSize,
        array $lines,
        array $metrics,
        int $textX,
        int $textWidth,
        int $top,
    ): void {
        $white = imagecolorallocatealpha($image, 255, 255, 255, 0);
        $nearShadow = imagecolorallocatealpha($image, 0, 0, 0, 82);
        $farShadow = imagecolorallocatealpha($image, 0, 0, 0, 108);

        $offset = max(1, (int) round($fontSize * 0.08));
        $lineGap = count($metrics['items']) > 1 ? (int) max(1, round($fontSize * 0.15)) : 0;
        $lineTop = $top;

        foreach ($metrics['items'] as $item) {
            $left = $textX + intdiv(max(0, $textWidth - $item['width']), 2);
            $drawX = $left - $item['x0'];
            $drawY = $lineTop - $item['y0'];

            foreach ([1, 2] as $ring) {
                $color = $ring === 1 ? $nearShadow : $farShadow;
                $delta = $offset * $ring;

                foreach ([
                    [-1, 0], [1, 0], [0, -1], [0, 1],
                    [-1, -1], [1, -1], [-1, 1], [1, 1],
                ] as [$dx, $dy]) {
                    imagettftext(
                        $image,
                        $fontSize,
                        0,
                        $drawX + $dx * $delta,
                        $drawY + $dy * $delta,
                        $color,
                        $font,
                        $item['text'],
                    );
                }
            }

            imagettftext($image, $fontSize, 0, $drawX, $drawY, $white, $font, $item['text']);

            $lineTop += $metrics['lineHeight'] + $lineGap;
        }
    }

    /* ------------------------------------------------------------------ */
    /* Logo 准备                                                           */
    /* ------------------------------------------------------------------ */

    private function loadLogo(string $path): ?GdImage
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $cacheKey = $path.'|'.(@filemtime($path) ?: 0).'|'.(@filesize($path) ?: 0);

        if (array_key_exists($cacheKey, $this->rawLogoCache)) {
            return $this->rawLogoCache[$cacheKey];
        }

        $info = @getimagesize($path);

        if ($info === false || $info[2] !== IMAGETYPE_PNG) {
            return $this->rawLogoCache[$cacheKey] = null;
        }

        $logo = @imagecreatefrompng($path);

        if (! $logo instanceof GdImage) {
            return $this->rawLogoCache[$cacheKey] = null;
        }

        if (function_exists('imagepalettetotruecolor')) {
            @imagepalettetotruecolor($logo);
        }

        imagealphablending($logo, false);
        imagesavealpha($logo, true);

        $bounds = $this->opaqueBounds($logo);

        if ($bounds === null) {
            imagedestroy($logo);

            return $this->rawLogoCache[$cacheKey] = null;
        }

        if ($bounds['width'] < imagesx($logo) || $bounds['height'] < imagesy($logo)) {
            $cropped = imagecrop($logo, $bounds);

            if ($cropped instanceof GdImage) {
                imagedestroy($logo);
                $logo = $cropped;
                imagealphablending($logo, false);
                imagesavealpha($logo, true);
            }
        }

        return $this->rawLogoCache[$cacheKey] = $logo;
    }

    /** @return array{x:int,y:int,width:int,height:int}|null */
    private function opaqueBounds(GdImage $image): ?array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;

                if ($alpha >= 127) {
                    continue;
                }

                if ($x < $minX) {
                    $minX = $x;
                }
                if ($y < $minY) {
                    $minY = $y;
                }
                if ($x > $maxX) {
                    $maxX = $x;
                }
                if ($y > $maxY) {
                    $maxY = $y;
                }
            }
        }

        if ($maxX < 0 || $maxY < 0) {
            return null;
        }

        return [
            'x' => $minX,
            'y' => $minY,
            'width' => $maxX - $minX + 1,
            'height' => $maxY - $minY + 1,
        ];
    }

    /**
     * 生成反色版与深色剪影版 Logo（保持原始透明通道）。
     *
     * 关键点是不要把所有不透明像素压成纯白：先按面积重采样到目标尺寸，
     * 再逐像素反转 RGB（原黑线变白、原白细节变深），从而保留相机本体的
     * 明暗纹理；完全透明的区域继续透明，剪影阴影也只在原不透明处生成。
     *
     * @return array{0: GdImage, 1: GdImage}
     */
    private function prepareLogo(GdImage $rawLogo, int $width, int $height): array
    {
        $cacheKey = spl_object_hash($rawLogo).'|'.$width.'x'.$height;

        if (isset($this->preparedLogoCache[$cacheKey])) {
            return $this->preparedLogoCache[$cacheKey];
        }

        // 真正按面积重采样（而非简单缩放），并让目标画布完整保留 alpha。
        $scaled = imagecreatetruecolor($width, $height);
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagefilledrectangle(
            $scaled,
            0,
            0,
            $width - 1,
            $height - 1,
            imagecolorallocatealpha($scaled, 0, 0, 0, 127),
        );
        imagecopyresampled(
            $scaled,
            $rawLogo,
            0,
            0,
            0,
            0,
            $width,
            $height,
            imagesx($rawLogo),
            imagesy($rawLogo),
        );

        $white = imagecreatetruecolor($width, $height);
        $shadow = imagecreatetruecolor($width, $height);

        foreach ([$white, $shadow] as $canvas) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefilledrectangle($canvas, 0, 0, $width - 1, $height - 1, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        }

        $whiteColors = [];
        $shadowColors = [];

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($scaled, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;

                if ($alpha >= 127) {
                    continue;
                }

                // 反转 RGB，但保留原 alpha：黑线变白，白底细节变深。
                $red = 255 - (($rgba >> 16) & 0xFF);
                $green = 255 - (($rgba >> 8) & 0xFF);
                $blue = 255 - ($rgba & 0xFF);
                $colorKey = ($red << 24) | ($green << 16) | ($blue << 8) | $alpha;

                if (! isset($whiteColors[$colorKey])) {
                    $whiteColors[$colorKey] = imagecolorallocatealpha($white, $red, $green, $blue, $alpha);
                }
                imagesetpixel($white, $x, $y, $whiteColors[$colorKey]);

                $shadowAlpha = min(127, $alpha + 68);
                if (! isset($shadowColors[$shadowAlpha])) {
                    $shadowColors[$shadowAlpha] = imagecolorallocatealpha($shadow, 0, 0, 0, $shadowAlpha);
                }
                imagesetpixel($shadow, $x, $y, $shadowColors[$shadowAlpha]);
            }
        }

        imagesavealpha($white, true);
        imagesavealpha($shadow, true);
        imagedestroy($scaled);

        return $this->preparedLogoCache[$cacheKey] = [$white, $shadow];
    }

    private function resolveFont(): ?string
    {
        if ($this->fontResolved) {
            return $this->fontPath;
        }

        $this->fontResolved = true;

        if (! function_exists('imagettftext')) {
            return $this->fontPath = null;
        }

        $candidates = [];
        $configured = config('visionsy.media.watermark_font');

        if (is_string($configured) && $configured !== '') {
            $candidates[] = $configured;
        }

        $candidates = array_merge($candidates, [
            '/usr/share/fonts/truetype/wqy/wqy-zenhei.ttc',
            '/usr/share/fonts/truetype/wqy/wqy-zenhei.ttf',
            '/usr/share/fonts/truetype/wqy/wqy-microhei.ttc',
            '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ]);

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && is_file($candidate) && is_readable($candidate)) {
                return $this->fontPath = $candidate;
            }
        }

        return $this->fontPath = null;
    }
}
