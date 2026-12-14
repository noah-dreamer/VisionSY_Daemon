<?php

namespace App\Http\Controllers\Media;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Services\Media\GalleryCoverService;
use App\Support\LibraryPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', MediaResource::class);

        $galleries = MediaGallery::query()
            ->visible()
            ->with(['storageSource', 'coverResource'])
            ->withCount(['mediaResources' => function ($q) {
                $q->notMissing()->active();
            }])
            ->search($this->queryString($request, 'q'))
            ->tagged($this->queryString($request, 'tag'))
            ->ordered()
            ->paginate(24)
            ->withQueryString();

        if ($redirect = LibraryPagination::redirectIfOutOfRange($galleries)) {
            return $redirect;
        }

        app(GalleryCoverService::class)->decorate(
            $galleries->getCollection(),
            fn (int $resourceId): string => route('media.thumb', ['resource' => $resourceId])
        );

        return view('media.galleries.index', [
            'galleries' => $galleries,
            'keyword' => $this->queryString($request, 'q'),
            'selectedTag' => $this->queryString($request, 'tag'),
        ]);
    }

    public function show(Request $request, MediaGallery $gallery): View|RedirectResponse
    {
        Gate::authorize('viewAny', MediaResource::class);

        $type = $this->queryString($request, 'type');
        $keyword = $this->queryString($request, 'q');
        $user = $request->user();
        $canManageArchived = Gate::allows('viewArchived', MediaResource::class);
        $showingArchived = $canManageArchived
            && $user !== null
            && $request->query('status') === 'archived';

        $resources = $gallery->mediaResources()
            ->notMissing()
            ->when($showingArchived,
                fn ($q) => $q->archived()->manageableBy($user),
                fn ($q) => $q->active())
            ->search($keyword)
            ->tagged($this->queryString($request, 'tag'))
            ->when(in_array($type, ['image', 'video', 'other'], true),
                fn ($q) => $q->where('type', $type))
            ->latest()
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        if ($redirect = LibraryPagination::redirectIfOutOfRange($resources)) {
            return $redirect;
        }

        $canManage = $user !== null && $user->isSystemAdmin();

        return view('media.galleries.show', [
            'gallery' => $gallery,
            'resources' => $resources,
            'keyword' => $this->queryString($request, 'q'),
            'selectedTag' => $this->queryString($request, 'tag'),
            'type' => $type,
            'types' => MediaType::cases(),
            'canManage' => $canManage,
            'canManageArchived' => $canManageArchived,
            'showingArchived' => $showingArchived,
        ]);
    }

    private function queryString(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
}
