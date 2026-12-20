<?php
namespace App\Http\Controllers\Management;

use App\Http\Controllers\Controller;
use App\Jobs\Media\DiscoverMediaGalleries;
use App\Jobs\Media\ProcessNewUpload;
use App\Jobs\Media\ScanMediaGallery;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Services\AuditLogger;
use App\Services\Media\DerivativeVariant;
use App\Services\Media\GalleryCoverService;
use App\Services\Media\GalleryService;
use App\Services\Media\MediaMountManager;
use App\Services\Media\MediaStorageService;
use App\Services\Media\PathResolverService;
use App\Services\Media\StorageSourceService;
use App\Support\TagList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibraryController extends Controller
{
    private function run(callable $callback)
    {
        try {
            return $callback();
        } catch (\RuntimeException $error) {
            throw ValidationException::withMessages(['operation' => $error->getMessage()]);
        }
    }
    private function audit(Request $request, string $action, string $type, $id): void
    {
        app(AuditLogger::class)->log($action, $request->user(), $type, (string) $id);
    }
    private function queryString(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }
    public function sources()
    {
        return response()->json(['data' => MediaStorageSource::withCount(['galleries', 'mediaResources'])->latest('id')->get(),
            'allowed_roots' => config('visionsy.media.allowed_roots')]);
    }
    public function saveSource(Request $request, ?MediaStorageSource $source = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'root_path' => ['required', 'string', 'max:1024'],
            // NAS mounts belong to the host; dashboard registers a local accessible path.
            'driver' => [Rule::in(['local', 'smb', 'nfs'])],
            'is_enabled' => ['boolean'], 'is_writable' => ['boolean'], 'scan_recursive' => ['boolean'],
        ]);
        abort_if($source && $source->root_path !== $data['root_path'] && $source->mediaResources()->exists(), 422, '已有媒体的目录不能直接改路径，请新增媒体目录。');
        $service = app(StorageSourceService::class);
        $saved = $this->run(fn () => $source ? $service->update($source, $data) : $service->create($data, $request->user()));
        $this->audit($request, 'storage_source.saved', 'media_storage_source', $saved->id);
        return response()->json(['message' => '媒体目录已保存。', 'data' => $saved]);
    }
    public function deleteSource(Request $request, MediaStorageSource $source)
    {
        $this->run(fn () => app(StorageSourceService::class)->delete($source));
        $this->audit($request, 'storage_source.deleted', 'media_storage_source', $source->id);
        return response()->json(['message' => '目录登记已移除，磁盘文件未删除。']);
    }
    public function sourceAction(Request $request, MediaStorageSource $source, string $action)
    {
        if ($action === 'scan') {
            abort_unless($source->is_enabled, 422, '请先启用媒体目录。');
            DiscoverMediaGalleries::dispatch($source->id);
            $result = ['message' => '目录发现与扫描任务已加入队列。'];
        } elseif ($action === 'verify') {
            $result = app(MediaMountManager::class)->status($source);
            $result['message'] = $result['readable'] ? '路径可以读取。' : '路径不可访问，请检查 daemon 主机上的挂载。';
        } else {
            abort(404);
        }
        $this->audit($request, 'storage_source.'.$action, 'media_storage_source', $source->id);
        return response()->json($result);
    }
    public function galleries(Request $request)
    {
        $sourceId = $this->queryString($request, 'source_id');
        $result = MediaGallery::with(['storageSource', 'coverResource'])->withCount('mediaResources')
            ->when($sourceId !== '', fn ($q) => $q->where('storage_source_id', $sourceId))
            ->search($this->queryString($request, 'q'))
            ->tagged($this->queryString($request, 'tag'))
            ->latest('id')->paginate(24);
        app(GalleryCoverService::class)->decorate(
            $result->getCollection(),
            fn (int $resourceId): string => $this->coverThumbnailUrl($resourceId)
        );

        return $result;
    }
    public function showGallery(MediaGallery $gallery)
    {
        $gallery->loadMissing(['storageSource', 'coverResource'])->loadCount('mediaResources');
        app(GalleryCoverService::class)->decorate(
            [$gallery],
            fn (int $resourceId): string => $this->coverThumbnailUrl($resourceId)
        );

        // 已选封面同样提供短期签名缩略图，避免选择器刷新后图片失联。
        // 失效的手动封面已由 GalleryCoverService 从响应中移除。
        if ($gallery->coverResource) {
            $this->resourcePresentation($gallery->coverResource);
        }

        return response()->json(['data' => $gallery]);
    }
    public function saveGallery(Request $request, ?MediaGallery $gallery = null)
    {
        // 管理面板传统调用方仍提交 CSV 字符串；渐进式编辑器可提交标签数组。
        $tagRules = is_array($request->input('tags'))
            ? ['tags' => ['nullable', 'array', 'max:12'], 'tags.*' => ['nullable', 'string', 'max:80']]
            : ['tags' => ['nullable', 'string', 'max:1024']];

        $data = $request->validate([
            'storage_source_id' => [$gallery ? 'sometimes' : 'required', 'exists:media_storage_sources,id'],
            'name' => ['required', 'string', 'max:255'],
            'folder_name' => [$gallery ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            ...$tagRules,
            'event_started_at' => ['nullable', 'date'], 'event_ended_at' => ['nullable', 'date', 'after_or_equal:event_started_at'],
            'is_visible' => ['boolean'],
            'cover_media_resource_id' => ['nullable', 'integer'],
        ], [
            'cover_media_resource_id.integer' => '封面素材编号格式不正确。',
        ]);
        if (array_key_exists('cover_media_resource_id', $data)) {
            // 显式 null 才清空；显式非空必须是本图库中可用的素材，否则返回
            // 422 字段错误且不写入任何数据，避免静默丢失旧封面。
            // 字段缺省时保留原有封面。
            $data['cover_media_resource_id'] = app(GalleryCoverService::class)
                ->validatedManualResourceId($gallery, $data['cover_media_resource_id']);
        }
        $service = app(GalleryService::class);
        $saved = $this->run(fn () => $gallery ? $service->update($gallery, $data)
            : $service->create(MediaStorageSource::findOrFail($data['storage_source_id']), $data));
        $saved->loadMissing(['storageSource', 'coverResource'])->loadCount('mediaResources');
        app(GalleryCoverService::class)->decorate(
            [$saved],
            fn (int $resourceId): string => $this->coverThumbnailUrl($resourceId)
        );
        if ($saved->coverResource) {
            $this->resourcePresentation($saved->coverResource);
        }
        $this->audit($request, 'gallery.saved', 'media_gallery', $saved->id);
        return response()->json(['message' => '图库已保存。', 'data' => $saved]);
    }
    public function deleteGallery(Request $request, MediaGallery $gallery)
    {
        $this->run(fn () => app(GalleryService::class)->delete($gallery));
        $this->audit($request, 'gallery.deleted', 'media_gallery', $gallery->id);
        return response()->json(['message' => '空图库记录已删除，磁盘目录未删除。']);
    }
    public function galleryAction(Request $request, MediaGallery $gallery, string $action)
    {
        if ($action === 'scan') {
            ScanMediaGallery::dispatch($gallery->id, $request->user()->id);
        } elseif ($action === 'retry-derivatives') {
            $gallery->mediaResources()->whereNotNull('storage_source_id')->whereIn('derivative_status', ['failed', 'partial', 'pending'])->orderBy('id')->chunkById(100, function ($resources) {
                foreach ($resources as $resource) {
                    $resource->update(['derivative_status' => 'pending', 'derivative_error' => null]);
                    ProcessNewUpload::dispatch($resource->id);
                }
            });
        } else {
            abort(404);
        }
        $this->audit($request, 'gallery.'.$action, 'media_gallery', $gallery->id);
        return response()->json(['message' => '后台任务已派发。']);
    }
    /**
     * 列表与详情共用同一缩略图签名逻辑，避免两处漂移。
     */
    private function resourcePresentation(MediaResource $resource): MediaResource
    {
        $resource->setAttribute('can_edit_metadata', auth()->user()->can('update', $resource));
        $resource->setAttribute('thumbnail_url', $resource->has_thumb
            ? $this->coverThumbnailUrl((int) $resource->id) : null);

        return $resource;
    }
    private function coverThumbnailUrl(int $resourceId): string
    {
        return URL::temporarySignedRoute('management.thumbnail', now()->addMinutes(3), ['resource' => $resourceId]);
    }
    public function resources(Request $request)
    {
        $type = $this->queryString($request, 'type');
        $status = $this->queryString($request, 'status');
        $galleryId = $this->queryString($request, 'gallery_id');
        $derivativeStatus = $this->queryString($request, 'derivative_status');

        $result = MediaResource::with(['gallery:id,name', 'uploader:id,display_name'])
            ->search($this->queryString($request, 'q'))
            ->tagged($this->queryString($request, 'tag'))
            ->when($galleryId !== '', fn ($q) => $q->where('gallery_id', $galleryId))
            ->when($derivativeStatus !== '', fn ($q) => $q->where('derivative_status', $derivativeStatus))
            ->when(in_array($type, ['image', 'video', 'other'], true),
                fn ($q) => $q->where('type', $type))
            ->when(in_array($status, ['active', 'archived'], true),
                fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(24);
        $result->through(fn ($resource) => $this->resourcePresentation($resource));

        return $result;
    }
    public function showResource(MediaResource $resource)
    {
        $resource->loadMissing(['gallery:id,name', 'uploader:id,display_name']);

        return response()->json(['data' => $this->resourcePresentation($resource)]);
    }
    public function saveResource(Request $request, MediaResource $resource)
    {
        // Changing only the archive state is a separate management operation.
        if ($request->has('status') && $request->except('status') === []) {
            abort_unless($request->user()->can('manage', $resource), 403);
            $resource->update($request->validate(['status' => ['required', Rule::in(['active', 'archived'])]]));
            $this->audit($request, 'media.status_changed', 'media_resource', $resource->id);
            return response()->json(['message' => '素材状态已更新。']);
        }
        abort_unless($request->user()->can('update', $resource), 403);
        $data = $request->validate(['title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'], 'tags' => ['nullable', 'array', 'max:12'],
            'tags.*' => ['nullable', 'string', 'max:80'], 'status' => [Rule::in(['active', 'archived'])],
            ...MediaResource::publicMetadataRules()]);
        // 仅在请求显式携带 tags 时改写；缺省时保持既有标签不变。
        if (array_key_exists('tags', $data)) {
            $data['tags'] = TagList::normalize($data['tags']);
        }
        // 公开字段同理：缺省保留，显式 null / 空字符串清空。
        foreach (['credit', 'shot_date'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $value = is_string($data[$field]) ? trim($data[$field]) : $data[$field];
            $data[$field] = $value === '' ? null : $value;
        }
        $resource->update($data);
        $this->audit($request, 'media.updated', 'media_resource', $resource->id);
        return response()->json(['message' => '素材已保存。']);
    }
    public function deleteResource(Request $request, MediaResource $resource)
    {
        $this->run(fn () => app(MediaStorageService::class)->delete($resource, $request->user()));
        return response()->json(['message' => '素材已删除。']);
    }
    public function retryResource(Request $request, MediaResource $resource)
    {
        abort_if($resource->isLegacy(), 422, '旧版素材请先迁移到图库后重新生成预览。');
        $resource->update(['derivative_status' => 'pending', 'derivative_error' => null]);
        ProcessNewUpload::dispatch($resource->id);
        $this->audit($request, 'media.derivatives.retry', 'media_resource', $resource->id);
        return response()->json(['message' => '预览生成任务已派发。']);
    }
    public function thumbnail(MediaResource $resource)
    {
        abort_unless($resource->has_thumb, 404);
        $path = $resource->isLegacy() ? app(MediaStorageService::class)->disk()->path($resource->thumbRelativePath())
            : app(PathResolverService::class)->resolveDerivativeAbsolute($resource->loadMissing(['storageSource', 'gallery']), DerivativeVariant::Thumb);
        abort_unless(is_file($path), 404);
        return response()->file($path, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=60', 'Referrer-Policy' => 'no-referrer']);
    }
}
