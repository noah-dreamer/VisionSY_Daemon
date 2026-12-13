<?php

namespace App\Http\Controllers\Media;

use App\Http\Controllers\Controller;
use App\Models\MediaGallery;
use App\Models\MediaResource;
use App\Models\MediaStorageSource;
use App\Services\Media\CornerWatermarkRenderer;
use App\Services\Media\GalleryService;
use App\Services\Media\MediaStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MediaUploadController extends Controller
{
    public function create(GalleryService $galleryService): View
    {
        Gate::authorize('create', MediaResource::class);

        $sources = MediaStorageSource::query()
            ->where('is_enabled', true)
            ->where('is_read_only', false)
            ->get()->filter(fn ($source) => $source->isWritable());

        foreach ($sources as $source) {
            $galleryService->ensureRootGallery($source);
        }

        $galleries = collect();
        if ($sources->isNotEmpty()) {
            $sourceIds = $sources->pluck('id');
            $galleries = MediaGallery::query()
                ->whereIn('storage_source_id', $sourceIds)
                ->orderBy('name')
                ->get();
        }

        return view('media.create', [
            'maxUploadMb' => (int) config('visionsy.media.max_upload_mb', 512),
            'sources' => $sources,
            'galleries' => $galleries,
            'watermarkPositions' => [
                'top-left' => '左上角',
                'top-right' => '右上角',
                'bottom-left' => '左下角',
                'bottom-right' => '右下角（默认）',
            ],
            'defaultWatermarkPosition' => CornerWatermarkRenderer::DEFAULT_POSITION,
            'defaultWatermarkText' => CornerWatermarkRenderer::defaultText(),
        ]);
    }

    public function store(Request $request, MediaStorageService $storage): RedirectResponse
    {
        Gate::authorize('create', MediaResource::class);

        $maxKb = ((int) config('visionsy.media.max_upload_mb', 512)) * 1024;

        // 传统表单提交 CSV 字符串，渐进式编辑器可能提交数组；按实际类型选择规则。
        $tagRules = is_array($request->input('tags'))
            ? ['tags' => ['nullable', 'array', 'max:12'], 'tags.*' => ['nullable', 'string', 'max:80']]
            : ['tags' => ['nullable', 'string', 'max:1024']];

        $validated = $request->validate([
            'file' => ['required', 'file', "max:{$maxKb}"],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            // 公开元数据只能手工填写，缺失时保持为空，绝不从上传者/路径/GPS 推断。
            ...MediaResource::publicMetadataRules(),
            ...$tagRules,
            'storage_source_id' => ['nullable', 'integer', 'exists:media_storage_sources,id'],
            'gallery_id' => ['nullable', 'integer', 'exists:media_galleries,id'],
            'watermark_position' => ['nullable', Rule::in(CornerWatermarkRenderer::POSITIONS)],
            // Laravel 的 max 对字符串使用 mb_strlen，按 Unicode 码点计数。
            'watermark_text' => [
                'nullable',
                'string',
                'max:'.CornerWatermarkRenderer::MAX_TEXT_LENGTH,
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    if (! mb_check_encoding($value, 'UTF-8')) {
                        $fail('水印文字必须是有效的 UTF-8 文本。');

                        return;
                    }

                    if (CornerWatermarkRenderer::containsControlCharacters($value)) {
                        $fail('水印文字不能包含控制字符。');
                    }
                },
            ],
        ], [], [
            'file' => '文件',
            'title' => '标题',
            'description' => '描述',
            'tags' => '标签',
            'watermark_position' => '水印位置',
            'watermark_text' => '水印文字',
            'credit' => '署名', 'venue' => '活动地点', 'shot_date' => '校正拍摄日期',
        ]);

        if (($validated['storage_source_id'] ?? null) && ($validated['gallery_id'] ?? null)) {
            $gallery = MediaGallery::findOrFail($validated['gallery_id']);
            if ((int) $gallery->storage_source_id !== (int) $validated['storage_source_id']) {
                return back()->withInput()->withErrors([
                    'gallery_id' => '所选图库不属于所选存储源。',
                ]);
            }
        }

        $checksum = hash_file('sha256', $validated['file']->getRealPath());
        if (($dup = $storage->findDuplicate($checksum)) !== null) {
            return back()->withInput()->withErrors([
                'file' => "相同内容的素材已存在：「{$dup->title}」（#{$dup->id}），请勿重复上传。",
            ]);
        }

        try {
            $resource = $storage->store($validated['file'], [
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'credit' => $validated['credit'] ?? null,
                'venue' => $validated['venue'] ?? null,
                'shot_date' => $validated['shot_date'] ?? null,
                'tags' => $validated['tags'] ?? null,
                'storage_source_id' => $validated['storage_source_id'] ?? null,
                'gallery_id' => $validated['gallery_id'] ?? null,
                'watermark_position' => $validated['watermark_position'] ?? CornerWatermarkRenderer::DEFAULT_POSITION,
                'watermark_text' => $validated['watermark_text'] ?? null,
            ], $request->user());
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('media.show', $resource)->with('status', '素材上传成功，预览将在后台生成。');
    }
}
