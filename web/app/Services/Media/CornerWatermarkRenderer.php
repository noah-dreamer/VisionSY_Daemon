<?php

namespace App\Services\Media;

use GdImage;

/**
 * 单角水印。保留原始相机标志的 RGBA，文字根据自身覆盖的背景独立选色。
 * 整条水印宽度不超过图宽的 43%，窄竖图放不下时可自动拆两行。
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
    /* 设置解析与校验 */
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
    /* 排版与绘制 */
    /* ------------------------------------------------------------------ */

    private function render(GdImage $image, int $width, int $height, string $position, string $text, string $logoPath): void
    {
        $font = $this->resolveFont($text);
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
            ? (int) max(2, round($logoHeight * 0.21))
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
                    $gap = $rawLogo !== null ? (int) max(1, round($logoHeight * 0.21)) : 0;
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

    private function drawLogo(GdImage $image, GdImage $logo, int $x, int $y, int $width, int $height): void
    {
        // 关闭中间层混合，保留重采样后的透明边缘；仅在贴入照片时做一次 source-over。
        $scaled = imagecreatetruecolor($width, $height);
        imagealphablending($scaled, false);
        imagecopyresampled($scaled, $logo, 0, 0, 0, 0, $width, $height, imagesx($logo), imagesy($logo));

        // 黑色相机的外轮廓在暗部需要一点反差。只根据 alpha 制作柔光，绝不改写 Logo 的 RGB。
        $pad = max(2, (int) round($height * 0.08));
        $mask = imagecreatetruecolor($width + 2 * $pad, $height + 2 * $pad);
        for ($row = 0; $row < $height; $row++) {
            for ($col = 0; $col < $width; $col++) {
                $alpha = (imagecolorat($scaled, $col, $row) >> 24) & 0x7F;
                imagesetpixel($mask, $pad + $col, $pad + $row, 255 - 2 * $alpha);
            }
        }
        $this->softContrast($image, $mask, $x - $pad, $y - $pad, $pad, true);
        imagecopy($image, $scaled, $x, $y, 0, 0, $width, $height);
    }

    /**
     * 在字形或相机剪影的柔化范围内，按局部亮度补足反差。
     * 遮罩仅保留蓝色通道，避免 GD 模糊透明 RGBA 时产生黑边。
     */
    private function softContrast(GdImage $image, GdImage $mask, int $x, int $y, int $pad, bool $light): void
    {
        // 缩小再模糊，使柔化半径随水印大小变化，同时限制卷积开销。
        $w = imagesx($mask);
        $h = imagesy($mask);
        $scale = min(1.0, 3 / $pad);
        $small = imagecreatetruecolor((int) ceil($w * $scale), (int) ceil($h * $scale));
        imagecopyresampled($small, $mask, 0, 0, 0, 0, imagesx($small), imagesy($small), $w, $h);
        imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
        imagecopyresampled($mask, $small, 0, 0, 0, 0, $w, $h, imagesx($small), imagesy($small));

        $color = $light ? 0xFFFFFF : 0x000000;
        for ($row = max(0, -$y); $row < min($h, imagesy($image) - $y); $row++) {
            for ($col = max(0, -$x); $col < min($w, imagesx($image) - $x); $col++) {
                $coverage = imagecolorat($mask, $col, $row) & 0xFF;
                if ($coverage < 3) {
                    continue;
                }
                $luma = $this->luminance($image, $x + $col, $y + $row);
                $amount = $light ? (200 - $luma) / 200 : ($luma - 55) / 200;
                $alpha = 127 - (int) round(min(100, $coverage * max(0, $amount) * 0.55));
                imagesetpixel($image, $x + $col, $y + $row, ($alpha << 24) | $color);
            }
        }
    }

    private function luminance(GdImage $image, int $x, int $y): float
    {
        $rgb = imagecolorat($image, $x, $y);

        return 0.2126 * (($rgb >> 16) & 255) + 0.7152 * (($rgb >> 8) & 255) + 0.0722 * ($rgb & 255);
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
        $pad = max(2, (int) round($fontSize * 0.13));
        $mask = imagecreatetruecolor($textWidth + 2 * $pad, $metrics['height'] + 2 * $pad);
        $lineGap = count($lines) > 1 ? (int) max(1, round($fontSize * 0.15)) : 0;
        $lineTop = 0;
        $positions = [];
        foreach ($metrics['items'] as $item) {
            $dx = intdiv(max(0, $textWidth - $item['width']), 2) - $item['x0'];
            $dy = $lineTop - $item['y0'];
            imagettftext($mask, $fontSize, 0, $pad + $dx, $pad + $dy, 0xFF, $font, $item['text']);
            $positions[] = [$textX + $dx, $top + $dy, $item['text']];
            $lineTop += $metrics['lineHeight'] + $lineGap;
        }

        // 仅对笔画实际覆盖处采样，免受相机、文字间隙以及附近高光的影响。
        $sum = $samples = 0;
        for ($y = 0; $y < min($metrics['height'], imagesy($image) - $top); $y++) {
            for ($x = 0; $x < min($textWidth, imagesx($image) - $textX); $x++) {
                if ((imagecolorat($mask, $pad + $x, $pad + $y) & 0xFF) > 64) {
                    $sum += $this->luminance($image, $textX + $x, $top + $y);
                    $samples++;
                }
            }
        }

        $darkText = $sum / max(1, $samples) >= 120;
        $ink = $darkText ? 0x080A0C : 0xFFFFFF;
        $this->softContrast($image, $mask, $textX - $pad, $top - $pad, $pad, $darkText);
        foreach ($positions as [$x, $y, $text]) {
            imagettftext($image, $fontSize, 0, $x, $y, $ink, $font, $text);
        }
    }

    /* ------------------------------------------------------------------ */
    /* Logo 准备 */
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

    private function resolveFont(string $text): ?string
    {
        // 拉丁字标用中粗字重，优先保留管理员配置和中文字体回退。
        $brandFont = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
        if ($text === self::DEFAULT_TEXT && ! config('visionsy.media.watermark_font')
            && function_exists('imagettftext') && is_readable($brandFont)) {
            return $brandFont;
        }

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
