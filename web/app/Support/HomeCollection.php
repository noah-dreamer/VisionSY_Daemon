<?php

namespace App\Support;

use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Services\Media\GalleryCoverService;
use Illuminate\Support\Facades\Gate;

final class HomeCollection
{
    public static function load(GalleryCoverService $covers): array
    {
        $stories = $latest = collect();
        if (Gate::allows('viewAny', MediaResource::class)) {
            $eligible = MediaGallery::visible()
                ->whereHas('mediaResources', fn ($q) => $q->active()->notMissing()->where('has_thumb', true))
                ->with('coverResource')->ordered()->limit(3);
            $stories = (clone $eligible)->tagged('摄影手记')->get();
            if ($stories->isEmpty()) {
                $stories = $eligible->get();
            }
            $covers->decorate($stories, fn (int $id) => route('media.thumb', $id));
            $stories = $stories->filter(fn ($gallery) => ! empty($gallery->cover_items[0]['thumbnail_url']))->values();
            $latest = MediaResource::active()->notMissing()->where('has_thumb', true)
                ->whereHas('gallery', fn ($query) => $query->visible())
                ->whereNotIn('id', $stories->map(fn ($story) => $story->cover_items[0]['id']))
                ->with('uploader:id,display_name')->latest()->orderByDesc('id')->limit(16)->get();
        }

        return compact('stories', 'latest');
    }
}
