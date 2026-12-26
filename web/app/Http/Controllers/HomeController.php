<?php

namespace App\Http\Controllers;

use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Services\Media\GalleryCoverService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(GalleryCoverService $covers): View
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
            $latest = MediaResource::active()->notMissing()->where('has_thumb', true)
                ->whereHas('gallery', fn ($query) => $query->visible())
                ->with('uploader:id,display_name')->latest()->orderByDesc('id')->limit(4)->get();

            $covers->decorate($stories, fn (int $id) => route('media.thumb', $id));
            $stories = $stories->filter(fn ($gallery) => ! empty($gallery->cover_items[0]['thumbnail_url']))->values();
        }

        $films = collect(config('showcase', []))
            ->filter(fn ($item) => isset($item['file'], $item['title'], $item['poster'])
                && is_file(public_path('showcase/'.$item['file'])))
            ->values()->all();

        return view('home', compact('stories', 'latest', 'films'));
    }
}
