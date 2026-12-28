<?php

namespace App\Models;

use App\Enums\DerivativeStatus;
use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Enums\UserRole;
use App\Services\Media\CornerWatermarkRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class MediaResource extends Model
{
    protected $table = 'media_resources';

    /**
     * 旧记录（或扫描新记录未显式赋值时）默认右下角水印。
     */
    protected $attributes = [
        'watermark_position' => CornerWatermarkRenderer::DEFAULT_POSITION,
    ];

    protected $fillable = [
        'title',
        'description',
        'credit',
        'shot_date',
        'tags',
        'metadata',
        'taken_at',
        'camera',
        'duration_seconds',
        'type',
        'status',
        'original_name',
        'original_ext',
        'mime',
        'size_bytes',
        'checksum_sha256',
        'width',
        'height',
        'storage_dir',
        'has_thumb',
        'has_preview',
        'uploaded_by',
        'storage_source_id',
        'gallery_id',
        'relative_path',
        'relative_path_hash',
        'source_size_bytes',
        'source_modified_at',
        'source_identity',
        'is_raw',
        'is_system_managed',
        'watermark_position',
        'watermark_text',
        'index_status',
        'derivative_status',
        'derivative_error',
        'derivative_thumb_at',
        'derivative_large_at',
        'derivative_wm_jpeg_at',
        'derivative_wm_png_at',
        'derivative_attempts',
        'derivative_converter',
        'derivative_converter_version',
        'missing_at',
        'last_seen_at',
    ];

    /**
     * 计算 relative_path 的稳定哈希，用作图库内资源身份的等价唯一约束。
     * relative_path 为 varchar(1024)，在 MySQL/MariaDB utf8mb4 下无法直接建唯一索引
     * （超过 3072 字节索引上限），改用 SHA-256 哈希列 + 唯一索引 (gallery_id, relative_path_hash)。
     */
    public static function hashRelativePath(string $relativePath): string
    {
        return hash('sha256', str_replace('\\', '/', $relativePath));
    }

    /**
     * 公开可选元数据的统一校验规则（上传、原生编辑、管理 API 共用）。
     * shot_date 必须是零填充的严格 Y-m-d，不做宽松日期归一化。
     *
     * @return array<string, array<int, string>>
     */
    public static function publicMetadataRules(): array
    {
        return [
            'credit' => ['nullable', 'string', 'max:60'],
            'shot_date' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}-\d{2}$/', 'date_format:Y-m-d'],
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MediaResource $resource): void {
            if ($resource->relative_path !== null && $resource->relative_path !== '') {
                $resource->relative_path_hash = self::hashRelativePath($resource->relative_path);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'metadata' => 'array',
            'taken_at' => 'datetime',
            'shot_date' => 'date:Y-m-d',
            'duration_seconds' => 'float',
            'source_modified_at' => 'datetime',
            'missing_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'type' => MediaType::class,
            'status' => MediaStatus::class,
            'index_status' => MediaStatus::class,
            'has_thumb' => 'boolean',
            'has_preview' => 'boolean',
            'is_raw' => 'boolean',
            'is_system_managed' => 'boolean',
            'derivative_thumb_at' => 'datetime',
            'derivative_large_at' => 'datetime',
            'derivative_wm_jpeg_at' => 'datetime',
            'derivative_wm_png_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function storageSource(): BelongsTo
    {
        return $this->belongsTo(MediaStorageSource::class, 'storage_source_id');
    }

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(MediaGallery::class, 'gallery_id');
    }

    /* ---------- 兼容旧路径（storage_source_id === null） ---------- */

    public function isLegacy(): bool
    {
        return $this->storage_source_id === null;
    }

    /** 水印位置（旧记录 / 空值回退右下角）。 */
    public function watermarkPosition(): string
    {
        return CornerWatermarkRenderer::normalizePosition($this->watermark_position);
    }

    /** 实际绘制的水印文字（空值回退站点默认 VisionSY）。 */
    public function watermarkText(): string
    {
        return CornerWatermarkRenderer::resolveText($this->watermark_text);
    }

    public function originalRelativePath(): string
    {
        return "media/{$this->storage_dir}/original.{$this->original_ext}";
    }

    public function previewRelativePath(): string
    {
        return "media/{$this->storage_dir}/preview.jpg";
    }

    public function thumbRelativePath(): string
    {
        return "media/{$this->storage_dir}/thumb.jpg";
    }

    /* ---------- 查询作用域 ---------- */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', MediaStatus::Active->value);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', MediaStatus::Archived->value);
    }

    public function scopeNotMissing(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('index_status', '!=', MediaStatus::Missing->value)
                ->orWhereNull('index_status');
        });
    }

    /**
     * 限定为用户实际可管理的素材范围，逐项对齐 MediaResourcePolicy::manage()：
     * 系统管理员、已激活且组内可管理全部素材的用户可见全部；已激活的宣传部
     * 成员仅见自己上传的；其余用户不返回任何记录。
     *
     * 该作用域只用于把归档列表收敛到调用者本就有权管理的记录，不授予管理能力。
     */
    public function scopeManageableBy(Builder $query, User $user): Builder
    {
        if ($user->isSystemAdmin()) {
            return $query;
        }

        if ($user->isActive() && ($user->mediaGroupFlag('can_manage_media') ?? false)) {
            return $query;
        }

        if ($user->isActive() && $user->role === UserRole::PropagandaMember) {
            return $query->where('uploaded_by', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * 关键词检索：标题、描述、原始文件名、相机、公开的署名、
     * 有效拍摄日期与标签文本子串，彼此为 OR。
     * 有效日期优先取人工校正的 shot_date，未填写时才使用 taken_at 的日期部分。
     * 文本条件使用显式 ESCAPE '!'，保证 % / _ / 反斜杠按字面量匹配。
     * 标签先经 JSON 解码再做大小写不敏感子串匹配（见 whereTagKeyword），
     * 因此 q 既能命中完整标签，也能命中标签片段（含 CJK / emoji）。
     */
    public function scopeSearch(Builder $query, ?string $keyword, bool $withGallery = false): Builder
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return $query;
        }

        $pattern = '%'.self::escapeLike($keyword).'%';
        $table = $query->getModel()->getTable();

        return $query->where(function (Builder $q) use ($table, $pattern, $keyword, $withGallery) {
            $q->whereRaw("{$table}.title LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$table}.description LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$table}.original_name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$table}.camera LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$table}.credit LIKE ? ESCAPE '!'", [$pattern])
                // DATE()/COALESCE 在 MySQL/MariaDB 与 SQLite 下均可把日期列或
                // datetime 归一为 Y-m-d，便于按选片日期直接检索。
                ->orWhereRaw(
                    "DATE(COALESCE({$table}.shot_date, {$table}.taken_at)) LIKE ? ESCAPE '!'",
                    [$pattern]
                )
                ->when($withGallery, fn ($q) => $q->orWhereHas('gallery',
                    fn ($g) => $g->visible()->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])))
                ->orWhere(fn (Builder $tagged) => self::whereTagKeyword($tagged, $keyword, 'or'));
        });
    }

    /** 标签精确匹配，空白参数不施加任何条件。 */
    public function scopeTagged(Builder $query, ?string $tag): Builder
    {
        $tag = trim((string) $tag);

        if ($tag === '') {
            return $query;
        }

        return self::whereTagged($query, $tag);
    }

    /**
     * MariaDB 11.4.14 的 JSON_CONTAINS 无法用未转义 Unicode 参数匹配 Eloquent
     * 写入的转义 Unicode JSON（MDEV-41893）；JSON_NORMALIZE 同样无效。
     * 因此 MySQL/MariaDB 改用 JSON_SEARCH 搜索标签标量。search_str 按 LIKE
     * 解释，需用 '!' 显式转义 % / _ / !；SQLite 等驱动保留 JSON 包含语义。
     */
    private static function whereTagged(Builder $query, string $tag, string $boolean = 'and'): Builder
    {
        $connection = $query->getModel()->getConnection();

        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $column = $connection->getQueryGrammar()->wrap($query->getModel()->getTable().'.tags');
            $pattern = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $tag);

            return $query->whereRaw(
                "JSON_SEARCH(CONVERT({$column} USING utf8mb4) COLLATE utf8mb4_bin, 'one', ?, '!', '$[*]') IS NOT NULL",
                [$pattern],
                $boolean
            );
        }

        return $query->whereJsonContains('tags', $tag, $boolean);
    }

    /**
     * q 的标签条件：对 JSON 解码后的标签文本做子串匹配，与文本字段一样大小写不敏感。
     * MySQL/MariaDB 使用 JSON_SEARCH：CONVERT 先解码 Eloquent 写入的转义 Unicode，
     * utf8mb4_unicode_ci 负责大小写折叠；SQLite 使用 json_each 逐项解码。
     * 通配符与转义符均按字面量处理，不会匹配原始序列化 JSON 的转义语法。
     */
    private static function whereTagKeyword(Builder $query, string $keyword, string $boolean = 'or'): Builder
    {
        $connection = $query->getModel()->getConnection();
        $column = $connection->getQueryGrammar()->wrap($query->getModel()->getTable().'.tags');
        $pattern = '%'.self::escapeLike($keyword).'%';

        if (in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            return $query->whereRaw(
                "JSON_SEARCH(CONVERT({$column} USING utf8mb4) COLLATE utf8mb4_unicode_ci, 'one', ?, '!', '$[*]') IS NOT NULL",
                [$pattern],
                $boolean
            );
        }

        return $query->whereRaw(
            "EXISTS (SELECT 1 FROM json_each({$column}) AS tag_values WHERE tag_values.value LIKE ? ESCAPE '!')",
            [$pattern],
            $boolean
        );
    }

    private static function escapeLike(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    /* ---------- 展示辅助 ---------- */

    /** 选片展示与检索使用的有效日期：人工校正优先，否则回退到文件拍摄时间。 */
    public function effectiveShotDate(): ?Carbon
    {
        return $this->shot_date ?? $this->taken_at;
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->size_bytes;
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024 || $unit === 'GB') {
                return $unit === 'B' ? $bytes.' B' : number_format($bytes, 1).' '.$unit;
            }
            $bytes /= 1024;
        }

        return (string) $bytes;
    }

    public function tagList(): array
    {
        $tags = $this->tags;

        // 历史数据可能把标签保存为单个标量而非数组，先安全包装。
        if (! is_array($tags)) {
            $tags = $tags === null ? [] : [$tags];
        }

        $list = [];

        foreach ($tags as $tag) {
            // 非标量结构不是合法标签，跳过以免展示或编辑页面抛异常。
            if (! is_scalar($tag)) {
                continue;
            }

            $tag = trim((string) $tag);

            // 只丢弃空白字符串；合法的标签 "0" 必须保留。
            if ($tag !== '') {
                $list[] = $tag;
            }
        }

        return $list;
    }

    public function derivativeStatusEnum(): ?DerivativeStatus
    {
        return DerivativeStatus::tryFrom((string) $this->derivative_status);
    }

    public function hasDerivative(string $variant): bool
    {
        $col = match ($variant) {
            'thumb' => 'derivative_thumb_at',
            'large' => 'derivative_large_at',
            'watermarked_jpeg' => 'derivative_wm_jpeg_at',
            'watermarked_png' => 'derivative_wm_png_at',
            default => null,
        };

        return $col !== null && $this->{$col} !== null;
    }

    public function readyVariantCount(): int
    {
        $n = 0;
        foreach (['derivative_thumb_at', 'derivative_large_at', 'derivative_wm_jpeg_at', 'derivative_wm_png_at'] as $col) {
            if ($this->{$col} !== null) {
                $n++;
            }
        }

        return $n;
    }

    public function isMissing(): bool
    {
        // index_status 已 cast 为 MediaStatus 枚举，直接用枚举对象比较，避免枚举对象与字符串混用。
        return $this->index_status === MediaStatus::Missing;
    }
}
