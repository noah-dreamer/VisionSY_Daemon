<?php

namespace App\Http\Controllers\Media;

use App\Enums\MediaStatus;
use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Services\AuditLogger;
use App\Services\Media\GalleryCoverService;
use App\Services\Media\MediaStorageService;
use App\Support\LibraryNavigation;
use App\Support\LibraryPagination;
use App\Support\TagList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MediaLibraryController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', MediaResource::class);

        $view = $request->query('view');

        if ($view === null) {
            // 已有筛选条件时进入素材检索；否则保留"有图库则默认图库"的原有偏好。
            $hasFilters = $this->queryString($request, 'q') !== ''
                || $this->queryString($request, 'tag') !== ''
                || $this->queryString($request, 'type') !== '';

            $view = $hasFilters || ! MediaGallery::visible()->exists() ? 'photos' : 'galleries';
        }

        if ($view === 'galleries') {
            return $this->galleryView($request);
        }

        return $this->allPhotosView($request);
    }

    private function galleryView(Request $request): View|RedirectResponse
    {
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

        return view('media.index', [
            'viewMode' => 'galleries',
            'galleries' => $galleries,
            'keyword' => $this->queryString($request, 'q'),
            'selectedTag' => $this->queryString($request, 'tag'),
        ]);
    }

    private function allPhotosView(Request $request): View|RedirectResponse
    {
        $type = $this->queryString($request, 'type');
        $user = $request->user();
        $canManageArchived = Gate::allows('viewArchived', MediaResource::class);
        $showingArchived = $canManageArchived
            && $user !== null
            && $request->query('status') === 'archived';

        $resources = MediaResource::query()
            ->with('uploader')
            ->notMissing()
            ->when($showingArchived,
                fn ($q) => $q->archived()->manageableBy($user),
                fn ($q) => $q->active())
            ->search($this->queryString($request, 'q'))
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

        return view('media.index', [
            'viewMode' => 'photos',
            'resources' => $resources,
            'keyword' => $this->queryString($request, 'q'),
            'selectedTag' => $this->queryString($request, 'tag'),
            'type' => $type,
            'types' => MediaType::cases(),
            'canManageArchived' => $canManageArchived,
            'showingArchived' => $showingArchived,
        ]);
    }

    private function queryString(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * Return null when no listing context was supplied, otherwise the
     * validated/normalized library URL (or the safe fallback).
     */
    private function optionalReturnTo(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        return LibraryNavigation::returnUrl($value);
    }

    public function show(Request $request, MediaResource $resource): View
    {
        Gate::authorize('view', $resource);

        $user = $request->user();

        return view('media.show', [
            'resource' => $resource,
            'returnTo' => LibraryNavigation::returnUrl($request->query('return_to')),
            'canPreview' => $user !== null && $user->can('preview', $resource),
            'canDownloadOriginal' => $user !== null && $user->can('downloadOriginal', $resource),
            'canDownloadWatermarked' => $user !== null && $user->can('downloadWatermarked', $resource),
            'canManage' => $user !== null && $user->can('manage', $resource),
        ]);
    }

    public function edit(Request $request, MediaResource $resource): View
    {
        Gate::authorize('manage', $resource);

        return view('media.edit', [
            'resource' => $resource,
            'returnTo' => $this->optionalReturnTo($request->query('return_to')),
        ]);
    }

    public function update(Request $request, MediaResource $resource, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage', $resource);

        // 渐进式编辑器提交数组，传统表单提交 CSV 字符串；按实际类型选择规则，
        // 避免数组被字符串规则误判，也避免标量被数组规则放过。
        $tagRules = is_array($request->input('tags'))
            ? ['tags' => ['nullable', 'array', 'max:12'], 'tags.*' => ['nullable', 'string', 'max:80']]
            : ['tags' => ['nullable', 'string', 'max:1024']];

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            ...$tagRules,
            ...MediaResource::publicMetadataRules(),
        ], [], [
            'title' => '标题', 'description' => '描述', 'tags' => '标签',
            'credit' => '署名', 'venue' => '活动地点', 'shot_date' => '校正拍摄日期',
        ]);

        $attributes = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'tags' => TagList::normalize($validated['tags'] ?? null),
        ];

        // 请求未携带的公开字段保持原值；显式空字符串 / null 表示清空。
        foreach (['credit', 'venue', 'shot_date'] as $field) {
            if (! array_key_exists($field, $validated)) {
                continue;
            }

            $value = is_string($validated[$field]) ? trim($validated[$field]) : $validated[$field];
            $attributes[$field] = $value === '' ? null : $value;
        }

        $resource->update($attributes);

        $audit->log('media.updated', $request->user(), 'media_resource', (string) $resource->id);

        $redirectParameters = ['resource' => $resource];
        $returnTo = $this->optionalReturnTo($request->input('return_to'));

        if ($returnTo !== null) {
            $redirectParameters['return_to'] = $returnTo;
        }

        return redirect()->route('media.show', $redirectParameters)->with('status', '素材信息已更新。');
    }

    public function toggleArchive(Request $request, MediaResource $resource, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('manage', $resource);

        $archived = $resource->status === MediaStatus::Archived;
        $resource->update(['status' => $archived ? MediaStatus::Active : MediaStatus::Archived]);

        $audit->log($archived ? 'media.restored' : 'media.archived',
            $request->user(), 'media_resource', (string) $resource->id);

        return back()->with('status', $archived ? '素材已恢复。' : '素材已归档，普通用户不再可见。');
    }

    public function destroy(Request $request, MediaResource $resource, MediaStorageService $storage): RedirectResponse
    {
        Gate::authorize('manage', $resource);

        $storage->delete($resource, $request->user());

        return redirect()->route('media.index')->with('status', '素材已删除。');
    }
}
