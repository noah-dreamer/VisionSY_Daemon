<?php

namespace App\Models;

use App\Enums\MediaStatus;
use App\Enums\ScanStatus;
use App\Services\Media\PathResolverService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class MediaGallery extends Model
{
    protected $table = 'media_galleries';

    protected $fillable = [
        'storage_source_id',
        'relative_path',
        'name',
        'description',
        'tags',
        'event_started_at',
        'event_ended_at',
        'cover_media_resource_id',
        'is_managed',
        'is_visible',
        'scan_status',
        'last_scanned_at',
        'media_count',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'event_started_at' => 'datetime',
            'event_ended_at' => 'datetime',
            'is_managed' => 'boolean',
            'is_visible' => 'boolean',
            'last_scanned_at' => 'datetime',
            'locked_at' => 'datetime',
            'media_count' => 'integer',
        ];
    }

    public function storageSource(): BelongsTo
    {
        return $this->belongsTo(MediaStorageSource::class, 'storage_source_id');
    }

    public function coverResource(): BelongsTo
    {
        return $this->belongsTo(MediaResource::class, 'cover_media_resource_id');
    }

    public function mediaResources(): HasMany
    {
        return $this->hasMany(MediaResource::class, 'gallery_id');
    }

    /**
     * 手动封面是否可作为本图库封面展示。
     *
     * 必须同时满足：属于本图库、状态正常、未被标记丢失、已有缩略图。
     * 任一条件不满足时都应回退到自动封面，避免归档 / 缺失 / 跨图库资源露出。
     */
    public function acceptsCoverResource(MediaResource $resource): bool
    {
        return $resource->gallery_id !== null
            && (int) $resource->gallery_id === (int) $this->getKey()
            && $resource->status === MediaStatus::Active
            && ! $resource->isMissing()
            && (bool) $resource->has_thumb;
    }

    public function scopeVisible($query)
    {
        return $query->where('is_visible', true);
    }

    /**
     * 关键词检索：名称、描述与标签文本子串，彼此为 OR。
     * 文本条件使用显式 ESCAPE '!'，保证 % / _ / 反斜杠按字面量匹配。
     * 标签先经 JSON 解码再做大小写不敏感子串匹配（见 whereTagKeyword），
     * 避免直接 LIKE 原始序列化 JSON 时误命中转义语法（如 "u6821"）。
     */
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        $keyword = trim((string) $keyword);

        if ($keyword === '') {
            return $query;
        }

        $pattern = '%'.self::escapeLike($keyword).'%';
        $table = $query->getModel()->getTable();

        return $query->where(function (Builder $q) use ($table, $pattern, $keyword) {
            $q->whereRaw("{$table}.name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("{$table}.description LIKE ? ESCAPE '!'", [$pattern])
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

    public function scopeOrdered($query)
    {
        return $query->orderByRaw('event_started_at IS NOT NULL DESC')
            ->orderBy('event_started_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }

    public function fullPath(): string
    {
        return rtrim(rtrim(str_replace('\\', '/', $this->storageSource->root_path), '/').'/'.ltrim($this->relative_path, '/'), '/');
    }

    public function derivativeRootPath(): string
    {
        return $this->fullPath().'/'.PathResolverService::DERIVATIVE_DIR;
    }

    public function isScanning(): bool
    {
        return $this->scan_status === ScanStatus::Scanning->value;
    }

    /**
     * 扫描锁 stale 阈值（分钟）。必须大于扫描 Job 的最长 timeout，
     * 避免合法长扫描被误判为 stale 而并发重入。
     */
    public static function staleLockMinutes(): int
    {
        $minutes = (int) config('visionsy.media.scanner.stale_lock_minutes', 75);

        return $minutes > 0 ? $minutes : 75;
    }

    public function canStartScan(): bool
    {
        if ($this->isScanning() && $this->locked_at !== null) {
            if ($this->locked_at->diffInMinutes(now()) >= self::staleLockMinutes()) {
                return true;
            }

            return false;
        }

        return true;
    }

    public function acquireScanLock(): bool
    {
        $affected = static::query()
            ->where('id', $this->id)
            ->where(function ($q) {
                $q->whereNull('locked_at')
                    ->orWhere('locked_at', '<', Carbon::now()->subMinutes(self::staleLockMinutes()));
            })
            ->update([
                'locked_at' => now(),
                'scan_status' => ScanStatus::Scanning->value,
            ]);

        if ($affected > 0) {
            $this->refresh();

            return true;
        }

        return false;
    }

    public function releaseScanLock(): void
    {
        $this->updateQuietly(['locked_at' => null]);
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
}
