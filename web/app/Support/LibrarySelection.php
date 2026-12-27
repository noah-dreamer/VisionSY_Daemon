<?php

namespace App\Support;

use App\Models\MediaResource;
use App\Models\User;
use App\Services\Media\GalleryCoverService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

final class LibrarySelection
{
    public const PAGE_SIZE = 24;

    /** Use the same authorization, filters and stable ordering on both sides of a detail link. */
    public static function query(array $filters, ?User $user, ?int $gallery = null): Builder
    {
        $string = static fn ($key) => is_string($filters[$key] ?? null) ? trim($filters[$key]) : '';
        $type = $string('type');
        $archived = $user && ($filters['status'] ?? null) === 'archived' && Gate::allows('viewArchived', MediaResource::class);

        return MediaResource::query()
            ->when($gallery, fn ($q) => $q->where('gallery_id', $gallery))
            ->when(($filters['mine'] ?? null) === '1', function ($query) use ($user) {
                if (! $user?->isActive() || ! $user->can('viewAny', MediaResource::class)) {
                    return $query->whereRaw('1 = 0');
                }

                return $query->where('uploaded_by', $user->id)
                    ->where(fn ($q) => $q->whereNull('gallery_id')->orWhereHas('gallery', fn ($g) => $g->visible()));
            })
            ->notMissing()
            ->when($archived, fn ($q) => $q->archived()->manageableBy($user), fn ($q) => $q->active())
            ->search($string('q'), $gallery === null)
            ->tagged($string('tag'))
            ->when(in_array($type, ['image', 'video', 'other'], true), fn ($q) => $q->where('type', $type))
            ->when($string('sort') === 'shot', fn ($q) => $q->orderByRaw('COALESCE(shot_date, taken_at) DESC'))
            ->latest()->orderByDesc('id');
    }

    /** Read one page plus its immediate neighbours. $url was normalized by LibraryNavigation. */
    public static function filmstrip(string $url, MediaResource $current, ?User $user): array
    {
        $path = parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $filters);
        $page = (int) ($filters['page'] ?? 1);
        if ($page < 1 || $page > 1000000 || ($filters['view'] ?? '') === 'galleries') {
            return [];
        }
        $gallery = preg_match('~/galleries/(\d+)$~', $path, $m) ? (int) $m[1] : null;
        if ($gallery && ($gallery !== (int) $current->gallery_id || ! $current->gallery?->is_visible)) {
            return [];
        }
        if (! $gallery && $filters === ['view' => 'photos', 'origin' => 'recent']) {
            $rows = HomeCollection::load(app(GalleryCoverService::class))['latest'];
            $index = $rows->search(fn ($row) => $row->is($current));
            if ($index === false) {
                return [];
            }

            return $rows->map(fn ($row, $i) => [
                'url' => route('media.show', ['resource' => $row, 'return_to' => $url]),
                'title' => $row->title,
                'thumb' => route('media.thumb', $row),
                'delta' => $i - $index,
            ])->all();
        }
        $start = ($page - 1) * self::PAGE_SIZE;
        $offset = max(0, $start - 1);
        $rows = self::query($filters, $user, $gallery)
            ->offset($offset)->limit(self::PAGE_SIZE + 1 + ($start - $offset))
            ->get(['id', 'title', 'has_thumb']);
        $index = $rows->search(fn ($row) => $row->is($current));
        if ($index === false || intdiv($offset + $index, self::PAGE_SIZE) !== $page - 1) {
            return [];
        }

        return $rows->map(function ($row, $i) use ($path, $url, $filters, $page, $offset, $index) {
            $target = 1 + intdiv($offset + $i, self::PAGE_SIZE);
            if ($target !== $page) {
                $filters['page'] = $target;
                $url = $path.'?'.http_build_query($filters, '', '&', PHP_QUERY_RFC3986);
            }

            return [
                'url' => route('media.show', ['resource' => $row, 'return_to' => $url]),
                'title' => $row->title,
                'thumb' => $row->has_thumb ? route('media.thumb', $row) : null,
                'delta' => $i - $index,
            ];
        })->all();
    }
}
