@extends('layouts.app')

@php $displayTitle = trim((string) $resource->title) !== '' ? $resource->title : ($resource->original_name ?: '未命名作品'); @endphp
@section('title', $displayTitle.' · 媒体库 · VisionSY')

@push('head')
    <meta name="intranet-probe-url" content="{{ config('visionsy.intranet_probe_url') }}">
    <link rel="expect" blocking="render" href="#viewer-ready">
    <script>
        // pagereveal can run before deferred application modules. Use the server's
        // strip order so filtered galleries and reverse history travel match.
        window.addEventListener('pagereveal', ({ viewTransition }) => {
            const from = window.navigation?.activation?.from?.url || document.referrer;
            if (!viewTransition?.types || !from) return;
            const path = new URL(from).pathname;
            const source = Array.from(document.querySelectorAll('.vs-strip [data-delta]'))
                .find(link => link.pathname === path);
            const delta = Number(source?.dataset.delta);
            if (delta) viewTransition.types.add(delta < 0 ? 'viewer-next' : 'viewer-previous');
        });
    </script>
@endpush

@section('content')
    @php
        $returnTo = $returnTo ?? \App\Support\LibraryNavigation::returnUrl(null);
        $loginContext = ['media_id' => $resource->id, 'return_to' => $returnTo];
        $facts = \App\Support\MediaFacts::from($resource);
        $gallery = $resource->gallery;
        // 不可见图库只作为内部归属，不展示名称与链接。
        $galleryVisible = $gallery !== null && $gallery->is_visible;
        $galleryUrl = $galleryVisible ? route('media.galleries.show', $gallery) : null;
        $isVideo = $facts->isVideo();
        $isImage = $resource->type->value === 'image';
        $photographic = $facts->photographic();
        $timeFacts = $facts->timeFacts();
        $uploaderName = $facts->uploaderName();
        $attribution = $facts->attribution();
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

    <div class="vs-viewer library-detail-page" data-nav-tone="dark">
        <header class="viewer-head">
            <a href="{{ $returnTo }}" class="viewer-icon viewer-glass" data-media-library-back aria-label="返回浏览结果" title="返回浏览结果 (Esc)">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 5 3 12l7 7M3 12h18"/></svg>
            </a>
            <div class="viewer-heading">
                <h1 title="{{ $displayTitle }}">{{ $displayTitle }}</h1>
                @if ($attribution !== null)
                    <p title="{{ $attribution['value'] }}">{{ $attribution['value'] }}</p>
                @elseif ($galleryVisible)
                    <p title="{{ $gallery->name }}">{{ $gallery->name }}</p>
                @endif
            </div>
        </header>

        @if (! $hasAuthorizedPreview && $resource->has_thumb)
            <p class="viewer-message">
                @guest
                    <a href="{{ route('login', $loginContext) }}">登录查看高清带水印预览</a>
                @else
                    {{ $canPreview ? '暂时没有可用高清预览，请稍后刷新。' : '当前账号无高清预览权限，请联系管理员。' }}
                @endguest
            </p>
        @elseif ($hasAuthorizedPreview && $isVideo)
            <p class="viewer-message">视频预览帧 @if ($duration) · {{ $duration }} @endif</p>
        @endif

        <div class="viewer-bar viewer-glass" role="group" aria-label="查看与下载">
            @if ($showLightbox)
                <button type="button" class="viewer-icon" data-lightbox-open hidden aria-label="查看大图" title="查看大图">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5M7.5 10.5h6m-3-3v6"/></svg>
                </button>
            @endif
            <details class="viewer-info">
                <summary class="viewer-icon" aria-label="素材信息" title="素材信息 (I)">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-9v.3"/></svg>
                </summary>
                <aside class="viewer-panel viewer-glass" aria-label="素材信息">
                    <div class="viewer-panel-head">
                        <h2>素材信息</h2>
                        <button type="button" class="viewer-icon" data-info-close hidden aria-label="关闭素材信息">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>
                        </button>
                    </div>
                    <h3>{{ $displayTitle }}</h3>
                    <p class="viewer-format">
                        {{ $resource->type->label() }}
                        @if ($resource->is_raw) · RAW @endif
                        @if ($resource->status->value === 'archived') · 已归档 @endif
                        @if ($hasAuthorizedPreview)
                            · {{ $isVideo ? '视频预览帧' : '带水印压缩预览' }}
                        @elseif ($resource->has_thumb)
                            · 缩略图预览
                        @else
                            · 暂无预览
                        @endif
                        @if ($resolution !== null) · {{ $resolution }} @endif
                    </p>
                    <dl class="library-detail__facts">
                        <div class="library-fact">
                            <dt class="library-fact__label">供稿人</dt>
                            <dd class="library-fact__value">{{ $uploaderName ?? '未记录' }}</dd>
                        </div>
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

                        @if ($galleryVisible)
                            <div class="library-fact">
                                <dt class="library-fact__label">活动图库</dt>
                                <dd class="library-fact__value">
                                    <a href="{{ $galleryUrl }}" class="library-fact__link library-fact__link--gallery">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z"/>
                                        </svg>
                                        <span>{{ $gallery->name }}</span>
                                        <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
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

                    @if ($resource->description)
                        <p class="library-detail__description">{{ $resource->description }}</p>
                    @endif

                    @if ($resource->tagList())
                        <x-library.tag-chips
                            :tags="$resource->tagList()"
                            route-name="media.index"
                            :extra-query="['view' => 'photos']"
                            label="素材标签"
                            class="library-detail__tags"
                        />
                    @endif

                    <details class="library-detail__group" open>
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

                    @can('update', $resource)
                        <div class="library-detail__admin">
                            <a href="{{ route('media.edit', ['resource' => $resource, 'return_to' => $returnTo]) }}" class="library-btn library-btn--outline library-btn--sm">编辑信息</a>
                        </div>
                    @endcan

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
                </aside>
            </details>
            <details class="viewer-download">
                <summary class="viewer-icon" aria-label="下载" title="下载">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 15v4q0 1 1 1h14q1 0 1-1v-4"/></svg>
                </summary>
                <div class="viewer-menu viewer-glass">
                    @auth
                        @if ($isVideo)
                            <p class="library-note">{{ $canDownloadOriginal ? '网页仅提供静帧。下载原文件后可播放视频。' : '本页仅提供视频静帧。播放视频需要原文件下载权限。' }}</p>
                        @endif
                        @if ($canDownloadOriginal)
                            <a href="{{ route('media.download.original', $resource) }}" class="intranet-download-link">
                                {{ $isVideo ? '下载无水印原文件' : '下载无水印原图' }}
                            </a>
                        @endif
                        @if ($canDownloadWatermarked && $resource->has_preview)
                            <a href="{{ route('media.download.watermarked', $resource) }}" class="intranet-download-link">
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
                        @if (! $canDownloadOriginal && $canDownloadWatermarked && ! $resource->has_preview)
                            <p class="library-note">{{ $isVideo ? '水印预览暂不可用' : '压缩图暂不可用' }}</p>
                        @endif
                    @else
                        <a href="{{ route('login', $loginContext + ['intent' => 'download']) }}">登录后下载</a>
                    @endauth
                </div>
            </details>
            <button type="button" class="viewer-icon" data-fullscreen hidden aria-label="全屏" title="全屏 (F)" aria-pressed="false">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5"/>
                    <path d="M4 9h5V4m6 0v5h5M4 15h5v5m6 0v-5h5"/>
                </svg>
            </button>
        </div>

        <section id="viewer-stage" class="viewer-stage" aria-label="素材预览">
            <div class="library-stage__frame"
                 @if($hasAuthorizedPreview && $resource->has_thumb)
                     style="--placeholder:url('{{ route('media.thumb', $resource) }}')"
                 @endif>
                @if ($hasAuthorizedPreview || $resource->has_thumb)
                    <img src="{{ route($hasAuthorizedPreview ? 'media.preview' : 'media.thumb', $resource) }}"
                         alt="{{ $displayTitle }}" draggable="false" fetchpriority="high"
                         class="{{ $hasAuthorizedPreview ? 'library-stage__image' : 'library-stage__thumb' }}"
                         style="view-transition-name:vs-media-{{ $resource->id }}"
                         @if ($hasAuthorizedPreview) data-library-preview-image @endif>
                @else
                    <div class="library-stage__placeholder">
                        <svg class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                        @if (in_array($resource->type?->value, ['image', 'video'], true))
                            <p>暂时没有可用预览。</p>
                        @else
                            <p>该类型素材暂无网页预览（.{{ $resource->original_ext }}）</p>
                        @endif
                    </div>
                @endif
                <p role="status" class="viewer-error" hidden>图片加载失败，<a href="{{ request()->fullUrl() }}">重新加载</a></p>
            </div>

            @if (count($strip ?? []) > 1)
                @foreach ($strip as $item)
                    @if (abs($item['delta']) === 1)
                        <a class="vs-step viewer-glass viewer-icon" data-step="{{ $item['delta'] }}" href="{{ $item['url'] }}"
                           aria-label="{{ $item['delta'] < 0 ? '上一张' : '下一张' }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                        </a>
                    @endif
                @endforeach
                <nav class="vs-strip viewer-glass" aria-label="连续浏览">
                    @foreach ($strip as $item)
                        <a href="{{ $item['url'] }}" aria-label="{{ $item['title'] }}" title="{{ $item['title'] }}"
                           data-delta="{{ $item['delta'] }}" @if (!$item['delta']) aria-current="page" @endif>
                            @if ($item['thumb'])
                                <img src="{{ $item['thumb'] }}" loading="{{ abs($item['delta']) <= 1 ? 'eager' : 'lazy' }}"
                                     decoding="async" alt="">
                            @else
                                <span>{{ Str::limit($item['title'], 6) }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            @endif
        </section>
        <span id="viewer-ready" hidden></span>

        @if ($showLightbox)
            <dialog id="media-lightbox" class="library-lightbox" aria-labelledby="media-lightbox-title">
                <div class="library-lightbox__panel">
                    <div class="library-lightbox__bar">
                        <p id="media-lightbox-title" class="library-lightbox__title">{{ $displayTitle }}</p>
                        <button type="button" class="library-lightbox__close" data-lightbox-close aria-label="关闭大图查看" autofocus>
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="library-lightbox__canvas" data-lightbox-canvas></div>

                    <p class="library-lightbox__hint">按 Esc 关闭 · 仅显示当前授权预览，不加载原图</p>
                </div>
            </dialog>
        @endif
    </div>
@endsection
