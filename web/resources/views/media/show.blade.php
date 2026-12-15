@extends('layouts.app')

@section('title', $resource->title.' · 媒体库 · VisionSY')

@push('head')
    <style>
        @media (prefers-reduced-motion: no-preference) {
            @view-transition {
                navigation: auto;
            }
        }
    </style>
    <meta name="intranet-probe-url" content="{{ config('visionsy.intranet_probe_url') }}">
@endpush

@section('content')
    @php
        $returnTo = $returnTo ?? \App\Support\LibraryNavigation::returnUrl(null);
        $facts = \App\Support\MediaFacts::from($resource);
        $gallery = $resource->gallery;
        // 不可见图库只作为内部归属，不展示名称与链接。
        $galleryVisible = $gallery !== null && $gallery->is_visible;
        $galleryUrl = $galleryVisible ? route('media.galleries.show', $gallery) : null;
        $isVideo = $facts->isVideo();
        $isImage = $resource->type->value === 'image';
        $viewTransitionName = $isImage ? 'media-resource-'.(int) $resource->id : null;
        $photographic = $facts->photographic();
        $timeFacts = $facts->timeFacts();
        $uploaderName = $facts->uploaderName();
        $attribution = $facts->attribution();
        $venue = $facts->venue();
        $resolution = $facts->resolution();
        $duration = $facts->duration();
        $frameRate = $facts->frameRate();
        $videoCodec = $facts->videoCodec();
        $hasAuthorizedPreview = $canPreview && $resource->has_preview;
        $showLightbox = $hasAuthorizedPreview && $isImage;

        if (! auth()->check()) {
            $downloadPermissions = [
                ['text' => '登录后按账号权限下载', 'tone' => 'gray'],
            ];
        } else {
            $downloadPermissions = [];

            if ($canDownloadOriginal) {
                $downloadPermissions[] = [
                    'text' => $isVideo ? '可下载无水印原文件' : '可下载无水印原图',
                    'tone' => 'green',
                ];
            }

            if ($canDownloadWatermarked) {
                if ($resource->has_preview) {
                    $downloadPermissions[] = [
                        'text' => $isVideo ? '可下载带水印预览图' : '可下载带水印压缩图',
                        'tone' => 'amber',
                    ];
                } elseif (! $canDownloadOriginal) {
                    $downloadPermissions[] = [
                        'text' => $isVideo ? '水印预览暂不可用' : '压缩图暂不可用',
                        'tone' => 'gray',
                    ];
                }
            }

            if ($downloadPermissions === []) {
                $downloadPermissions[] = ['text' => '当前账号无下载权限', 'tone' => 'gray'];
            }
        }
    @endphp

    <div class="library-page library-detail-page" data-nav-tone="light">
        <section class="library-shell library-shell--detail">
            <div class="library-detail__topbar">
                <a
                    href="{{ $returnTo ?? route('media.index', ['view' => 'photos']) }}"
                    class="library-back"
                    data-media-library-back
                >
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12l7.5-7.5M3 12h18"/>
                    </svg>
                    返回浏览结果
                </a>

                <p class="library-detail__topmeta">
                    {{ $resource->type->label() }}
                    @if ($resource->status->value === 'archived')
                        <span aria-hidden="true">·</span> 已归档
                    @endif
                </p>
            </div>

            <div class="library-detail">
                <div class="library-detail__stage" data-nav-tone="dark">
                    <div class="library-stage__frame">
                        <x-library.frame-mark class="library-stage__mark" tone="lime" />

                        @if ($hasAuthorizedPreview)
                            <img src="{{ route('media.preview', $resource) }}"
                                 alt="{{ $resource->title }}"
                                 class="library-stage__image"
                                 data-library-preview-image
                                 decoding="async"
                                 @if ($viewTransitionName) style="view-transition-name: {{ $viewTransitionName }};" @endif>
                        @elseif ($resource->has_thumb)
                            <div class="library-stage__fallback">
                                <img src="{{ route('media.thumb', $resource) }}"
                                     alt="{{ $resource->title }}"
                                     class="library-stage__thumb"
                                     decoding="async"
                                     @if ($viewTransitionName) style="view-transition-name: {{ $viewTransitionName }};" @endif>
                                @guest
                                    <p class="library-stage__message">登录后可查看高清带水印预览。</p>
                                @else
                                    @if (! $canPreview)
                                        <p class="library-stage__message">当前账号无高清预览权限，请联系管理员。</p>
                                    @else
                                        <p class="library-stage__message">暂时没有可用高清预览，请稍后刷新。</p>
                                    @endif
                                @endguest
                            </div>
                        @else
                            <div class="library-stage__placeholder">
                                <x-library.frame-mark class="library-stage__placeholder-mark" tone="muted" />
                                @if (in_array($resource->type?->value, ['image', 'video'], true))
                                    <p>暂时没有可用预览。</p>
                                @else
                                    <p>该类型素材暂无网页预览（.{{ $resource->original_ext }}）</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="library-stage__foot">
                        <p class="library-stage__caption">
                            <span class="library-stage__signal{{ $hasAuthorizedPreview ? '' : ' is-muted' }}" aria-hidden="true"></span>
                            @if ($hasAuthorizedPreview)
                                <span>{{ $isVideo ? '视频预览帧' : '带水印压缩预览' }}</span>
                                <span aria-hidden="true">/</span>
                                <span>{{ $facts->format() }}@if ($resolution !== null) · {{ $resolution }}@endif</span>
                            @elseif ($resource->has_thumb)
                                <span>缩略图预览</span>
                                <span aria-hidden="true">/</span>
                                <span>{{ $facts->format() }}</span>
                            @else
                                <span>暂无预览</span>
                            @endif
                        </p>

                        @if ($showLightbox)
                            <button type="button" class="library-stage__zoom" data-lightbox-open hidden>
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>
                                查看大图
                            </button>
                        @endif
                    </div>

                    {{-- 派生文件状态：只补充说明，不遮挡已有可用预览。 --}}
                    @if (in_array($resource->derivative_status, ['pending', 'processing'], true))
                        <div role="status" class="library-stage__status">
                            预览正在生成，请稍后刷新。
                        </div>
                    @elseif ($resource->derivative_status === 'failed')
                        <div role="status" class="library-stage__status library-stage__status--error">
                            <p class="library-stage__status-title">预览生成失败</p>
                            <p>请联系管理员处理。</p>
                            @if ($canManage)
                                @if ($resource->derivative_error)
                                    <pre class="library-stage__diagnostic">{{ $resource->derivative_error }}</pre>
                                @endif
                                <p>可在独立管理控制台使用“重建预览”。</p>
                            @endif
                        </div>
                    @elseif ($resource->derivative_status === 'partial')
                        <div role="status" class="library-stage__status">
                            部分预览尚未生成。
                        </div>
                    @endif
                </div>

                <aside class="library-detail__info" aria-label="素材信息">
                    <header class="library-detail__head">
                        <div class="library-detail__badges">
                            <span class="library-chip library-chip--type">{{ $resource->type->label() }}</span>
                            @if ($resource->is_raw)
                                <span class="library-chip library-chip--raw">RAW</span>
                            @endif
                            @if ($resource->status->value === 'archived')
                                <span class="library-chip library-chip--muted">已归档</span>
                            @endif
                        </div>

                        <h1 class="library-detail__title">{{ $resource->title }}</h1>

                        {{-- 下载按钮：按用户组分级。紧随标题，手机端先看到图与常用操作。 --}}
                        <div class="library-detail__actions">
                            @auth
                                @if ($canDownloadOriginal)
                                    <a href="{{ route('media.download.original', $resource) }}" class="library-btn library-btn--primary intranet-download-link">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                        {{ $isVideo ? '下载无水印原文件' : '下载无水印原图' }}
                                    </a>
                                @endif
                                @if ($canDownloadWatermarked && $resource->has_preview)
                                    <a href="{{ route('media.download.watermarked', $resource) }}" class="library-btn library-btn--outline intranet-download-link">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                        {{ $isVideo ? '下载带水印预览图' : '下载带水印压缩图' }}
                                    </a>
                                @endif
                                @if (! $canDownloadOriginal && ! $canDownloadWatermarked)
                                    <div class="library-note library-note--warning">
                                        @if (auth()->user()->isActive())
                                            <span>当前账号无下载权限，请联系管理员。</span>
                                        @else
                                            <span>账号尚未激活，请前往<a href="{{ route('dashboard') }}">账户面板</a>完成激活验证。</span>
                                        @endif
                                    </div>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="library-btn library-btn--primary">登录后下载</a>
                            @endauth
                        </div>

                        {{-- 核心事实：拍摄日期 / 署名 / 活动地点 / 活动图库，紧贴标题展示。 --}}
                        @if ($timeFacts !== [] || $attribution !== null || $venue !== null || $galleryVisible)
                            <dl class="library-detail__facts">
                                @foreach ($timeFacts as $timeFact)
                                    <div class="library-fact">
                                        <dt class="library-fact__label">{{ $timeFact['label'] }}</dt>
                                        <dd class="library-fact__value">
                                            <span>{{ $timeFact['value'] }}</span>
                                            @if (! in_array($timeFact['note'], ['按上传记录显示', '按图库收录记录显示'], true))
                                                <span class="library-fact__note">{{ $timeFact['note'] }}</span>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach

                                @if ($attribution !== null)
                                    <div class="library-fact">
                                        <dt class="library-fact__label">署名</dt>
                                        <dd class="library-fact__value">
                                            @if ($facts->credit() !== null)
                                                {{-- 人工补录的署名有检索索引；文件内作者仅作展示，不做链接。 --}}
                                                <a
                                                    href="{{ route('media.index', ['view' => 'photos', 'q' => $attribution['value']]) }}"
                                                    class="library-fact__link"
                                                    title="按署名检索素材"
                                                >{{ $attribution['value'] }}</a>
                                            @else
                                                <span>{{ $attribution['value'] }}</span>
                                            @endif
                                            <span class="library-fact__note">{{ $attribution['note'] }}</span>
                                        </dd>
                                    </div>
                                @endif

                                @if ($venue !== null)
                                    <div class="library-fact">
                                        <dt class="library-fact__label">活动地点</dt>
                                        <dd class="library-fact__value">
                                            <a
                                                href="{{ route('media.index', ['view' => 'photos', 'q' => $venue]) }}"
                                                class="library-fact__link"
                                                title="按活动地点检索素材"
                                            >{{ $venue }}</a>
                                        </dd>
                                    </div>
                                @endif

                                @if ($galleryVisible)
                                    <div class="library-fact">
                                        <dt class="library-fact__label">活动图库</dt>
                                        <dd class="library-fact__value">
                                            <a href="{{ $galleryUrl }}" class="library-fact__link library-fact__link--gallery">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z"/>
                                                </svg>
                                                <span>{{ $gallery->name }}</span>
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                                                </svg>
                                            </a>
                                            @if ($gallery->event_started_at)
                                                <span class="library-fact__note">
                                                    {{ $gallery->event_started_at->format('Y-m-d') }}
                                                    @if ($gallery->event_ended_at) ~ {{ $gallery->event_ended_at->format('Y-m-d') }} @endif
                                                </span>
                                            @endif
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        @endif
                    </header>

                    <div class="library-detail__body">
                        @if ($resource->description)
                            <p class="library-detail__description">{{ $resource->description }}</p>
                        @endif

                        @if ($resource->tagList())
                            <x-library.tag-chips
                                :tags="$resource->tagList()"
                                route-name="media.index"
                                :extra-query="['view' => 'photos']"
                                label="素材标签"
                                :visible-count="6"
                                class="library-detail__tags"
                            />
                        @endif

                        {{-- 技术信息：次级层级，格式、分辨率、时长、帧率、大小与当前账号下载权限。 --}}
                        <details class="library-detail__group">
                            <summary class="library-detail__summary">
                                <span>技术信息</span>
                                <span class="library-detail__summary-meta">{{ $facts->format() }} · {{ $resource->humanSize() }}</span>
                                <svg class="library-detail__chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                            </summary>
                            <dl class="library-specs">
                                <div class="library-spec">
                                    <dt>格式</dt>
                                    <dd>
                                        {{ $facts->format() }}
                                        @if ($facts->originalName() !== '')
                                            <span class="library-spec__file" title="{{ $facts->originalName() }}">{{ $facts->originalName() }}</span>
                                        @endif
                                    </dd>
                                </div>

                                @if ($resolution !== null)
                                    <div class="library-spec">
                                        <dt>分辨率</dt>
                                        <dd>{{ $resolution }}</dd>
                                    </div>
                                @endif

                                <div class="library-spec">
                                    <dt>大小</dt>
                                    <dd>{{ $resource->humanSize() }}</dd>
                                </div>

                                @if ($duration !== null)
                                    <div class="library-spec">
                                        <dt>时长</dt>
                                        <dd>{{ $duration }}</dd>
                                    </div>
                                @endif

                                @if ($frameRate !== null)
                                    <div class="library-spec">
                                        <dt>帧率</dt>
                                        <dd>{{ $frameRate }}</dd>
                                    </div>
                                @endif

                                @if ($videoCodec !== null)
                                    <div class="library-spec">
                                        <dt>编码</dt>
                                        <dd>{{ $videoCodec }}</dd>
                                    </div>
                                @endif

                                @if ($uploaderName !== null)
                                    <div class="library-spec">
                                        <dt>投稿者</dt>
                                        <dd>{{ $uploaderName }}</dd>
                                    </div>
                                @endif

                                <div class="library-spec library-spec--wide">
                                    <dt>下载权限</dt>
                                    <dd class="library-spec__permissions">
                                        @foreach ($downloadPermissions as $permission)
                                            <span class="library-permission library-permission--{{ $permission['tone'] }}">{{ $permission['text'] }}</span>
                                        @endforeach
                                    </dd>
                                </div>
                            </dl>
                        </details>

                        {{-- 摄影参数：仅在图片类型且确有值时显示，默认折叠。 --}}
                        @if ($photographic !== [])
                            <details class="library-detail__group">
                                <summary class="library-detail__summary">
                                    <span>摄影参数</span>
                                    <span class="library-detail__summary-meta">{{ count($photographic) }} 项</span>
                                    <svg class="library-detail__chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                </summary>
                                <dl class="library-specs">
                                    @foreach ($photographic as $label => $value)
                                        <div class="library-spec">
                                            <dt>{{ $label }}</dt>
                                            <dd>{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </details>
                        @endif

                        {{-- 校验与统计：仅管理者可见且默认折叠。 --}}
                        @if ($canManage)
                            <details class="library-detail__group">
                                <summary class="library-detail__summary">
                                    <span>校验与统计</span>
                                    <span class="library-detail__summary-meta">仅管理人员</span>
                                    <svg class="library-detail__chevron" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                                </summary>
                                <dl class="library-specs">
                                    <div class="library-spec library-spec--wide">
                                        <dt>SHA-256</dt>
                                        <dd class="library-spec__mono">{{ $resource->checksum_sha256 ?: '—' }}</dd>
                                    </div>
                                    <div class="library-spec">
                                        <dt>原图下载次数</dt>
                                        <dd>{{ $resource->download_count_original }}</dd>
                                    </div>
                                    <div class="library-spec">
                                        <dt>水印图下载次数</dt>
                                        <dd>{{ $resource->download_count_watermarked }}</dd>
                                    </div>
                                </dl>
                            </details>

                            {{-- 管理操作 --}}
                            <div class="library-detail__admin">
                                <span class="library-detail__admin-label">管理</span>
                                <a href="{{ route('media.edit', ['resource' => $resource, 'return_to' => $returnTo]) }}" class="library-btn library-btn--outline library-btn--sm">编辑信息</a>
                                <form method="POST" action="{{ route('media.toggle-archive', $resource) }}">
                                    @csrf
                                    <button type="submit" class="library-btn library-btn--outline library-btn--sm">
                                        {{ $resource->status->value === 'archived' ? '恢复素材' : '归档素材' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('media.destroy', $resource) }}"
                                      onsubmit="return confirm('确定永久删除该素材及其所有派生文件？此操作不可恢复。')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="library-btn library-btn--danger library-btn--sm">删除</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </aside>
            </div>
        </section>

        @if ($showLightbox)
            <dialog id="media-lightbox" class="library-lightbox" aria-labelledby="media-lightbox-title">
                <div class="library-lightbox__panel">
                    <div class="library-lightbox__bar">
                        <p id="media-lightbox-title" class="library-lightbox__title">{{ $resource->title }}</p>
                        <button type="button" class="library-lightbox__close" data-lightbox-close aria-label="关闭大图查看" autofocus>
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="library-lightbox__canvas" data-lightbox-canvas></div>

                    <p class="library-lightbox__hint">按 Esc 关闭 · 仅显示当前授权预览，不加载原图</p>
                </div>
            </dialog>
        @endif
    </div>
@endsection

@push('scripts')
<script type="module">
import { probeIntranet } from '{{ Vite::asset('resources/js/intranet-probe.js') }}';

(async () => {
    const isCampus = await probeIntranet();
    const param = isCampus ? 'is_campus=1' : 'is_campus=0';

    document.querySelectorAll('.intranet-download-link').forEach((link) => {
        const separator = link.href.includes('?') ? '&' : '?';
        link.href += separator + param;
    });
})();
</script>
<script>
(function () {
    const dialog = document.getElementById('media-lightbox');

    if (!dialog) return;

    const trigger = document.querySelector('[data-lightbox-open]');
    const image = document.querySelector('[data-library-preview-image]');
    const canvas = dialog.querySelector('[data-lightbox-canvas]');

    if (!trigger || !image || !canvas) return;

    const closeButton = dialog.querySelector('[data-lightbox-close]');
    const root = document.documentElement;

    const prefersReducedMotion = function () {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    };

    let parent = null;
    let next = null;
    let closing = false;
    let sourceRect = null;
    let closeTimer = 0;
    let animations = [];

    const cancelAnimations = function () {
        animations.forEach(function (animation) {
            try {
                animation.cancel();
            } catch (error) {
                // 动画已结束时忽略。
            }
        });
        animations = [];
    };

    const restoreImage = function () {
        if (!parent) return;

        if (next && next.parentNode === parent) {
            parent.insertBefore(image, next);
        } else {
            parent.appendChild(image);
        }

        parent = null;
        next = null;
    };

    const cleanup = function (restoreFocus) {
        if (closeTimer) {
            window.clearTimeout(closeTimer);
            closeTimer = 0;
        }

        cancelAnimations();
        restoreImage();
        root.classList.remove('library-lightbox-open');
        dialog.classList.remove('is-visible', 'is-closing');
        closing = false;
        sourceRect = null;

        if (restoreFocus && trigger) {
            try {
                trigger.focus({ preventScroll: true });
            } catch (error) {
                trigger.focus();
            }
        }
    };

    const finalizeClose = function () {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
            cleanup(true);
        }
    };

    const closeDialog = function () {
        if (closing) return;
        if (!dialog.open && !dialog.hasAttribute('open')) return;

        closing = true;
        cancelAnimations();

        if (prefersReducedMotion() || typeof image.animate !== 'function') {
            finalizeClose();
            return;
        }

        dialog.classList.add('is-closing');

        const target = image.getBoundingClientRect();
        let dx = 0;
        let dy = 0;
        let sx = 1;
        let sy = 1;

        if (sourceRect && target.width > 0 && target.height > 0
            && sourceRect.width > 0 && sourceRect.height > 0) {
            dx = (sourceRect.left + sourceRect.width / 2) - (target.left + target.width / 2);
            dy = (sourceRect.top + sourceRect.height / 2) - (target.top + target.height / 2);
            sx = sourceRect.width / target.width;
            sy = sourceRect.height / target.height;
        }

        let finished = false;
        const complete = function () {
            if (finished) return;
            finished = true;
            finalizeClose();
        };

        const animation = image.animate([
            { transform: 'translate(0, 0) scale(1, 1)', opacity: 1 },
            { transform: 'translate(' + dx + 'px, ' + dy + 'px) scale(' + sx + ', ' + sy + ')', opacity: 0.6 }
        ], {
            duration: 240,
            easing: 'cubic-bezier(.2,.8,.2,1)',
            fill: 'forwards'
        });

        animations.push(animation);
        closeTimer = window.setTimeout(complete, 300);
        animation.finished.then(complete).catch(complete);
    };

    const playOpenFlip = function () {
        if (prefersReducedMotion() || typeof image.animate !== 'function' || !sourceRect) return;

        const target = image.getBoundingClientRect();

        if (target.width <= 0 || target.height <= 0
            || sourceRect.width <= 0 || sourceRect.height <= 0) {
            return;
        }

        const dx = (sourceRect.left + sourceRect.width / 2) - (target.left + target.width / 2);
        const dy = (sourceRect.top + sourceRect.height / 2) - (target.top + target.height / 2);
        const sx = sourceRect.width / target.width;
        const sy = sourceRect.height / target.height;

        const animation = image.animate([
            { transform: 'translate(' + dx + 'px, ' + dy + 'px) scale(' + sx + ', ' + sy + ')', opacity: 0.72 },
            { transform: 'translate(0, 0) scale(1, 1)', opacity: 1 }
        ], {
            duration: 420,
            easing: 'cubic-bezier(.2,.8,.2,1)'
        });

        animations.push(animation);
        animation.finished.then(function () {
            const index = animations.indexOf(animation);
            if (index !== -1) animations.splice(index, 1);
        }).catch(function () {
            // 打开动画被关闭动作取消时忽略。
        });
    };

    trigger.hidden = false;

    trigger.addEventListener('click', function () {
        if (closing || dialog.open) return;

        sourceRect = image.getBoundingClientRect();
        parent = image.parentNode;
        next = image.nextSibling;
        canvas.appendChild(image);

        root.classList.add('library-lightbox-open');

        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }

        dialog.classList.add('is-visible');

        if (closeButton) {
            try {
                closeButton.focus({ preventScroll: true });
            } catch (error) {
                closeButton.focus();
            }
        }

        window.requestAnimationFrame(playOpenFlip);
    });

    dialog.querySelectorAll('[data-lightbox-close]').forEach(function (button) {
        button.addEventListener('click', closeDialog);
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog || event.target === canvas) {
            closeDialog();
        }
    });

    dialog.addEventListener('cancel', function (event) {
        event.preventDefault();
        closeDialog();
    });

    dialog.addEventListener('close', function () {
        cleanup(true);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        if (!dialog.open && !dialog.hasAttribute('open')) return;

        event.preventDefault();
        closeDialog();
    });
})();
</script>
@endpush
