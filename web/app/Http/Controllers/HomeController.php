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
        $stories = collect();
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
        }

        return view('home', ['stories' => $stories, 'films' => config('showcase')]);
    }
}
