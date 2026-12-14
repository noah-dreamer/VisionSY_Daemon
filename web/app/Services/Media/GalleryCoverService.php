<?php

namespace App\Services\Media;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Jellyfin 式图库封面解析。
 *
 * 手动封面只有在同一图库、正常（active / not missing）且已有缩略图时才生效；
 * 否则回退到本图库最新的可用缩略图。列表场景一次性批量解析，避免逐图库查询。
 */
class GalleryCoverService
{
    public const MODE_MANUAL = 'manual';

    public const MODE_AUTO = 'auto';

    public const MODE_FALLBACK = 'fallback';

    public const MODE_EMPTY = 'empty';

    /** 自动封面最多取 4 张，用于 2x2 拼图。 */
    public const MAX_AUTO_ITEMS = 4;

    /**
     * 保存时校验手动封面字段。
     *
     * 只有显式 null（或空字符串）才表示清空；显式非空但资源不存在、跨图库、
     * 已归档、缺失或无缩略图时一律抛出中文字段校验错误，调用方因此不会写入
     * 任何数据，旧的封面也不会被静默清空。字段缺省时调用方不应调用本方法。
     *
     * @throws ValidationException
     */
    public function validatedManualResourceId(?MediaGallery $gallery, mixed $resourceId): ?int
    {
        if ($resourceId === null || $resourceId === '') {
            return null;
        }

        if (! $gallery instanceof MediaGallery || ! $gallery->exists) {
            throw ValidationException::withMessages([
                'cover_media_resource_id' => '图库尚未创建，暂时无法指定手动封面。',
            ]);
        }

        if (! is_numeric($resourceId) || (int) $resourceId <= 0) {
            throw ValidationException::withMessages([
                'cover_media_resource_id' => '所选封面素材编号无效。',
            ]);
        }

        $resourceId = (int) $resourceId;

        $eligible = MediaResource::query()
            ->whereKey($resourceId)
            ->where('gallery_id', $gallery->getKey())
            ->active()
            ->notMissing()
            ->where('has_thumb', true)
            ->exists();

        if (! $eligible) {
            throw ValidationException::withMessages([
                'cover_media_resource_id' => '所选封面必须是当前图库中状态正常、未丢失且已有缩略图的素材。',
            ]);
        }

        return $resourceId;
    }

    /**
     * 为一批图库写入 cover_mode 与 cover_items，供 JSON 与 Blade 共用。
     *
     * @param  iterable<MediaGallery>  $galleries
     * @param  callable(int): string  $thumbnailUrl
     */
    public function decorate(iterable $galleries, callable $thumbnailUrl): void
    {
        $galleries = $galleries instanceof Collection ? $galleries : collect($galleries);

        if ($galleries->isEmpty()) {
            return;
        }

        $this->loadMissingCoverResources($galleries);

        /** @var array<int, MediaResource> $manualCovers */
        $manualCovers = [];
        /** @var array<int, bool> $invalidManual */
        $invalidManual = [];
        $autoGalleryIds = [];

        foreach ($galleries as $gallery) {
            $galleryId = (int) $gallery->getKey();
            $cover = $gallery->relationLoaded('coverResource') ? $gallery->coverResource : null;

            if ($cover instanceof MediaResource && $gallery->acceptsCoverResource($cover)) {
                $manualCovers[$galleryId] = $cover;

                continue;
            }

            // 手动封面失效（归档 / 缺失 / 无缩略图 / 跨图库 / 已删除）时，
            // 不把旧资源暴露给调用方，并按自动封面处理。
            $hadManualSelection = $gallery->cover_media_resource_id !== null;
            if ($hadManualSelection || $cover !== null) {
                $gallery->setRelation('coverResource', null);
                $gallery->setAttribute('cover_media_resource_id', null);
            }

            $invalidManual[$galleryId] = $hadManualSelection;
            $autoGalleryIds[] = $galleryId;
        }

        $autoCandidates = $this->autoCandidates($autoGalleryIds);

        foreach ($galleries as $gallery) {
            $galleryId = (int) $gallery->getKey();

            if (isset($manualCovers[$galleryId])) {
                $gallery->setAttribute('cover_mode', self::MODE_MANUAL);
                $gallery->setAttribute('cover_items', [
                    $this->presentItem($manualCovers[$galleryId], $thumbnailUrl),
                ]);

                continue;
            }

            $candidates = $autoCandidates[$galleryId] ?? [];

            if ($candidates === []) {
                $gallery->setAttribute('cover_mode', self::MODE_EMPTY);
                $gallery->setAttribute('cover_items', []);

                continue;
            }

            // 1-3 张只展示最新一张；达到 4 张时使用最新 4 张做 2x2 拼图。
            $selected = count($candidates) >= self::MAX_AUTO_ITEMS
                ? array_slice($candidates, 0, self::MAX_AUTO_ITEMS)
                : [$candidates[0]];

            $gallery->setAttribute(
                'cover_mode',
                ($invalidManual[$galleryId] ?? false) ? self::MODE_FALLBACK : self::MODE_AUTO
            );
            $gallery->setAttribute('cover_items', array_map(
                fn (object $candidate): array => $this->presentCandidate($candidate, $thumbnailUrl),
                $selected
            ));
        }
    }

    /** @param Collection<int, MediaGallery> $galleries */
    private function loadMissingCoverResources(Collection $galleries): void
    {
        $missing = $galleries->filter(
            fn (MediaGallery $gallery): bool => ! $gallery->relationLoaded('coverResource')
        );

        if ($missing->isEmpty()) {
            return;
        }

        $resourceIds = $missing
            ->pluck('cover_media_resource_id')
            ->filter(fn ($id): bool => $id !== null && $id !== '')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $covers = $resourceIds->isEmpty()
            ? collect()
            : MediaResource::query()->whereIn('id', $resourceIds)->get()->keyBy('id');

        foreach ($missing as $gallery) {
            $gallery->setRelation(
                'coverResource',
                $gallery->cover_media_resource_id === null
                    ? null
                    : $covers->get((int) $gallery->cover_media_resource_id)
            );
        }
    }

    /**
     * 一次查询取回本页所有图库各自的候选封面。
     *
     * 使用窗口函数在数据库内按图库排序并截断到 4 条，既避免 N+1，
     * 也不会把图库的全部素材加载到 PHP。MariaDB 10.2+ 与 SQLite 3.25+
     * 均支持 ROW_NUMBER()。
     *
     * @param  array<int, int>  $galleryIds
     * @return array<int, array<int, object>>
     */
    private function autoCandidates(array $galleryIds): array
    {
        if ($galleryIds === []) {
            return [];
        }

        $ranked = DB::table('media_resources as r')
            ->select(['r.id', 'r.gallery_id', 'r.title'])
            ->selectRaw(
                'ROW_NUMBER() OVER (PARTITION BY r.gallery_id ORDER BY r.created_at DESC, r.id DESC) AS cover_rank'
            )
            ->whereIn('r.gallery_id', $galleryIds)
            ->where('r.status', MediaStatus::Active->value)
            ->where(function ($query): void {
                $query->where('r.index_status', '!=', MediaStatus::Missing->value)
                    ->orWhereNull('r.index_status');
            })
            ->where('r.has_thumb', true)
            // 照片与视频（海报同样以 image 入库）才适合作为自动封面。
            ->whereIn('r.type', [MediaType::Image->value, MediaType::Video->value]);

        $rows = DB::query()
            ->fromSub($ranked, 'ranked_covers')
            ->select(['id', 'gallery_id', 'title'])
            ->where('cover_rank', '<=', self::MAX_AUTO_ITEMS)
            ->orderBy('gallery_id')
            ->orderBy('cover_rank')
            ->get();

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(int) $row->gallery_id][] = $row;
        }

        return $grouped;
    }

    /** @param callable(int): string $thumbnailUrl */
    private function presentItem(MediaResource $resource, callable $thumbnailUrl): array
    {
        return [
            'id' => (int) $resource->id,
            'title' => (string) $resource->title,
            'thumbnail_url' => $thumbnailUrl((int) $resource->id),
        ];
    }

    /** @param callable(int): string $thumbnailUrl */
    private function presentCandidate(object $candidate, callable $thumbnailUrl): array
    {
        return [
            'id' => (int) $candidate->id,
            'title' => (string) $candidate->title,
            'thumbnail_url' => $thumbnailUrl((int) $candidate->id),
        ];
    }
}
