<?php

namespace App\Http\Controllers;

use App\Support\HomeCollection;
use App\Services\Media\GalleryCoverService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(GalleryCoverService $covers): View
    {
        $films = collect(config('showcase', []))
            ->filter(fn ($item) => isset($item['file'], $item['title'], $item['poster'])
                && is_file(public_path('showcase/'.$item['file'])))
            ->map(function ($film) {
                $film['caption'] = implode(' · ', array_filter([
                    $film['event'] ?? null, $film['date'] ?? null, $film['credit'] ?? null,
                ]));

                return $film;
            })->values()->all();

        return view('home', HomeCollection::load($covers) + compact('films'));
    }
}
