@extends('layouts.app')

@section('title', $resource->title.' · 媒体库 · VisionSY')

@push('head')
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
        $photographic = $facts->photographic();
        $timeFacts = $facts->timeFacts();
        $uploaderName = $facts->uploaderName();
        $attribution = $facts->attribution();
        $venue = $facts->venue();
        $resolution = $facts->resolution();
        $duration = $facts->duration();
        $frameRate = $facts->frameRate();
        $videoCodec = $facts->videoCodec();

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

    <section class="shell py-12 sm:py-16">
        <div class="mx-auto max-w-5xl space-y-6">

            <a
                href="{{ $returnTo ?? route('media.index', ['view' => 'photos']) }}"
                class="btn-secondary group w-fit"
                data-media-library-back
            >
                <svg
                    class="h-4 w-4 transition-transform duration-200 group-hover:-translate-x-0.5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M10.5 19.5 3 12l7.5-7.5M3 12h18"
                    />
                </svg>
                返回浏览结果
            </a>

            <div class="card overflow-hidden">
                {{-- 预览区 --}}
                <div class="relative flex flex-col items-center justify-center gap-4 bg-ink-950/95 p-4 sm:p-6" data-nav-tone="dark">
                    @if ($canPreview && $resource->has_preview)
                        <img src="{{ route('media.preview', $resource) }}" alt="{{ $resource->title }}"
                             class="max-h-[70vh] w-auto max-w-full rounded-xl shadow-lift">
                    @elseif ($resource->has_thumb)
                        <div class="flex flex-col items-center gap-4 py-6">
                            <img src="{{ route('media.thumb', $resource) }}" alt="{{ $resource->title }}"
                                 class="max-h-[40vh] w-auto max-w-full rounded-xl opacity-90 shadow-lift">
                            @guest
                                <p class="text-sm text-white/60">登录后可查看高清带水印预览。</p>
                            @else
                                @if (! $canPreview)
                                    <p class="text-sm text-white/60">当前账号无高清预览权限，请联系管理员。</p>
                                @else
                                    <p class="text-sm text-white/60">暂时没有可用高清预览，请稍后刷新。</p>
                                @endif
                            @endguest
                        </div>
                    @else
                        <div class="flex flex-col items-center gap-3 py-16 text-white/50">
                            <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                            @if (in_array($resource->type?->value, ['image', 'video'], true))
                                <p class="text-sm">暂时没有可用预览。</p>
                            @else
                                <p class="text-sm">该类型素材暂无网页预览（.{{ $resource->original_ext }}）</p>
                            @endif
                        </div>
                    @endif

                    {{-- 派生文件状态：只补充说明，不遮挡已有可用预览。 --}}
                    @if (in_array($resource->derivative_status, ['pending', 'processing'], true))
                        <div role="status" class="w-full max-w-2xl rounded-xl border border-white/10 bg-white/[0.06] px-4 py-2.5 text-center text-xs text-white/70">
                            预览正在生成，请稍后刷新。
                        </div>
                    @elseif ($resource->derivative_status === 'failed')
                        <div role="status" class="w-full max-w-2xl rounded-xl border border-red-300/20 bg-red-500/10 px-4 py-3 text-center">
                            <p class="text-sm font-medium text-white">预览生成失败</p>
                            <p class="mt-1 text-xs text-white/70">请联系管理员处理。</p>
                            @if ($canManage)
                                @if ($resource->derivative_error)
                                    <p class="mt-2 break-all rounded-lg bg-black/20 px-3 py-2 text-left font-mono text-[11px] leading-relaxed text-white/60">{{ $resource->derivative_error }}</p>
                                @endif
                                <p class="mt-1 text-xs text-white/60">可在独立管理控制台使用“重建预览”。</p>
                            @endif
                        </div>
                    @elseif ($resource->derivative_status === 'partial')
                        <div role="status" class="w-full max-w-2xl rounded-xl border border-white/10 bg-white/[0.06] px-4 py-2.5 text-center text-xs text-white/70">
                            部分预览尚未生成。
                        </div>
                    @endif
                </div>

                <div class="space-y-6 px-5 py-6 sm:px-8 sm:py-8">
                    {{-- 标题与操作 --}}
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge tone="blue">{{ $resource->type->label() }}</x-badge>
                                @if ($resource->is_raw)
                                    <x-badge tone="amber">RAW</x-badge>
                                @endif
                                @if ($resource->status->value === 'archived')
                                    <x-badge tone="gray">已归档</x-badge>
                                @endif
                            </div>

                            <h1 class="break-words font-display text-2xl font-semibold leading-tight tracking-tight text-ink-950 [overflow-wrap:anywhere] sm:text-3xl">
                                {{ $resource->title }}
                            </h1>

                            {{-- 核心事实：拍摄日期 / 署名 / 活动地点 / 活动图库，紧贴标题展示。 --}}
                            @if ($timeFacts !== [] || $attribution !== null || $venue !== null || $galleryVisible)
                                <dl class="flex flex-wrap items-center gap-x-5 gap-y-2.5 rounded-2xl border border-brand-100 bg-brand-50/60 px-4 py-3 text-sm">
                                    @foreach ($timeFacts as $timeFact)
                                        <div class="inline-flex min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">{{ $timeFact['label'] }}</dt>
                                            <dd class="m-0 break-words text-base font-medium text-ink-900 [overflow-wrap:anywhere]">{{ $timeFact['value'] }}</dd>
                                            @if (! in_array($timeFact['note'], ['按上传记录显示', '按图库收录记录显示'], true))
                                                <span class="rounded-full bg-white/80 px-1.5 py-0.5 text-[10px] font-medium text-ink-500 ring-1 ring-ink-100">{{ $timeFact['note'] }}</span>
                                            @endif
                                        </div>
                                    @endforeach

                                    @if ($attribution !== null)
                                        <div class="inline-flex min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">署名</dt>
                                            <dd class="m-0 min-w-0">
                                                @if ($facts->credit() !== null)
                                                    {{-- 人工补录的署名有检索索引；文件内作者仅作展示，不做链接。 --}}
                                                    <a
                                                        href="{{ route('media.index', ['view' => 'photos', 'q' => $attribution['value']]) }}"
                                                        class="break-words text-base font-medium text-brand-700 underline decoration-brand-300/70 underline-offset-2 transition hover:text-brand-800 [overflow-wrap:anywhere]"
                                                        title="按署名检索素材"
                                                    >{{ $attribution['value'] }}</a>
                                                @else
                                                    <span class="break-words text-base font-medium text-ink-900 [overflow-wrap:anywhere]">{{ $attribution['value'] }}</span>
                                                @endif
                                                <span class="ml-1 rounded-full bg-white/80 px-1.5 py-0.5 text-[10px] font-medium text-ink-500 ring-1 ring-ink-100">{{ $attribution['note'] }}</span>
                                            </dd>
                                        </div>
                                    @endif

                                    @if ($venue !== null)
                                        <div class="inline-flex min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">活动地点</dt>
                                            <dd class="m-0 min-w-0">
                                                <a
                                                    href="{{ route('media.index', ['view' => 'photos', 'q' => $venue]) }}"
                                                    class="break-words text-base font-medium text-brand-700 underline decoration-brand-300/70 underline-offset-2 transition hover:text-brand-800 [overflow-wrap:anywhere]"
                                                    title="按活动地点检索素材"
                                                >{{ $venue }}</a>
                                            </dd>
                                        </div>
                                    @endif

                                    @if ($galleryVisible)
                                        <div class="inline-flex min-w-0 flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">活动图库</dt>
                                            <dd class="m-0 min-w-0">
                                                <a
                                                    href="{{ $galleryUrl }}"
                                                    class="group inline-flex max-w-full items-center gap-1.5 break-words font-medium text-brand-700 transition hover:text-brand-800 [overflow-wrap:anywhere]"
                                                >
                                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z"/>
                                                    </svg>
                                                    <span class="min-w-0 break-words [overflow-wrap:anywhere]">{{ $gallery->name }}</span>
                                                    <svg class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/>
                                                    </svg>
                                                </a>
                                                @if ($gallery->event_started_at)
                                                    <span class="ml-1 whitespace-nowrap text-[11px] text-ink-400">
                                                        {{ $gallery->event_started_at->format('Y-m-d') }}
                                                        @if ($gallery->event_ended_at) ~ {{ $gallery->event_ended_at->format('Y-m-d') }} @endif
                                                    </span>
                                                @endif
                                            </dd>
                                        </div>
                                    @endif
                                </dl>
                            @endif

                            @if ($resource->description)
                                <p class="prose-muted max-w-2xl break-words [overflow-wrap:anywhere]">{{ $resource->description }}</p>
                            @endif

                            @if ($resource->tagList())
                                <x-library.tag-chips
                                    :tags="$resource->tagList()"
                                    route-name="media.index"
                                    :extra-query="['view' => 'photos']"
                                    label="素材标签"
                                    class="text-xs [&_p]:text-xs"
                                />
                            @endif
                        </div>

                        {{-- 下载按钮：按用户组分级 --}}
                        <div class="flex shrink-0 flex-col gap-2">
                            @auth
                                @if ($canDownloadOriginal)
                                    <a href="{{ route('media.download.original', $resource) }}" class="btn-primary intranet-download-link">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                        {{ $isVideo ? '下载无水印原文件' : '下载无水印原图' }}
                                    </a>
                                @endif
                                @if ($canDownloadWatermarked && $resource->has_preview)
                                    <a href="{{ route('media.download.watermarked', $resource) }}" class="btn-secondary intranet-download-link">
                                        {{ $isVideo ? '下载带水印预览图' : '下载带水印压缩图' }}
                                    </a>
                                @endif
                                @if (! $canDownloadOriginal && ! $canDownloadWatermarked)
                                    <div class="alert-warning max-w-xs">
                                        @if (auth()->user()->isActive())
                                            <span class="text-xs">当前账号无下载权限，请联系管理员。</span>
                                        @else
                                            <span class="text-xs">账号尚未激活，请前往<a href="{{ route('dashboard') }}" class="mx-1 font-medium underline decoration-amber-400/70 underline-offset-2 hover:text-amber-950">账户面板</a>完成激活验证。</span>
                                        @endif
                                    </div>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="btn-primary">登录后下载</a>
                            @endauth
                        </div>
                    </div>

                    {{-- 技术信息：次级层级，格式、分辨率、时长、帧率、大小与当前账号下载权限。 --}}
                    <div class="space-y-2">
                        <h2 class="text-[11px] font-semibold uppercase tracking-[0.14em] text-ink-400">技术信息</h2>
                        <dl class="grid grid-cols-2 gap-x-5 gap-y-4 rounded-2xl border border-ink-100 bg-ink-50/60 p-4 sm:grid-cols-3 sm:p-5">
                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">格式</dt>
                            <dd class="mt-1 text-sm font-medium text-ink-900">
                                {{ $facts->format() }}
                            </dd>
                            @if ($facts->originalName() !== '')
                                <p class="mt-1 break-all text-[11px] text-ink-400" title="{{ $facts->originalName() }}">{{ $facts->originalName() }}</p>
                            @endif
                        </div>

                        @if ($resolution !== null)
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">分辨率</dt>
                                <dd class="mt-1 text-sm font-medium text-ink-900">{{ $resolution }}</dd>
                            </div>
                        @endif

                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">大小</dt>
                            <dd class="mt-1 text-sm font-medium text-ink-900">{{ $resource->humanSize() }}</dd>
                        </div>

                        @if ($duration !== null)
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">时长</dt>
                                <dd class="mt-1 text-sm font-medium text-ink-900">{{ $duration }}</dd>
                            </div>
                        @endif

                        @if ($frameRate !== null)
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">帧率</dt>
                                <dd class="mt-1 text-sm font-medium text-ink-900">{{ $frameRate }}</dd>
                            </div>
                        @endif

                        @if ($videoCodec !== null)
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">编码</dt>
                                <dd class="mt-1 break-all text-sm font-medium text-ink-900">{{ $videoCodec }}</dd>
                            </div>
                        @endif

                        @if ($uploaderName !== null)
                            <div class="min-w-0">
                                <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">投稿者</dt>
                                <dd class="mt-1 break-words text-sm font-medium text-ink-900 [overflow-wrap:anywhere]">{{ $uploaderName }}</dd>
                            </div>
                        @endif

                        <div class="min-w-0">
                            <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">下载权限</dt>
                            <dd class="mt-1 flex flex-wrap gap-1">
                                @foreach ($downloadPermissions as $permission)
                                    <x-badge :tone="$permission['tone']">{{ $permission['text'] }}</x-badge>
                                @endforeach
                            </dd>
                        </div>
                        </dl>
                    </div>

                    {{-- 摄影参数：仅在图片类型且确有值时显示，默认折叠。 --}}
                    @if ($photographic !== [])
                        <details class="group rounded-2xl border border-ink-100 bg-ink-50/60">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium text-ink-700 transition hover:text-ink-950 sm:px-5">
                                <span class="inline-flex items-center gap-2">
                                    <svg class="h-4 w-4 text-ink-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z"/>
                                    </svg>
                                    摄影参数
                                    <span class="text-xs font-normal text-ink-400">{{ count($photographic) }} 项</span>
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-ink-400 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                            </summary>
                            <dl class="grid grid-cols-2 gap-4 border-t border-ink-100 px-4 py-4 sm:grid-cols-3 sm:px-5">
                                @foreach ($photographic as $label => $value)
                                    <div class="min-w-0">
                                        <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">{{ $label }}</dt>
                                        <dd class="mt-1 break-words text-sm text-ink-900 [overflow-wrap:anywhere]">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </details>
                    @endif

                    {{-- 校验与统计：仅管理者可见且默认折叠。 --}}
                    @if ($canManage)
                        <details class="group rounded-2xl border border-ink-100 bg-ink-50/60">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3.5 text-sm font-medium text-ink-700 transition hover:text-ink-950 sm:px-5">
                                <span class="inline-flex items-center gap-2">
                                    校验与统计
                                    <span class="text-xs font-normal text-ink-400">仅管理人员</span>
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-ink-400 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                            </summary>
                            <dl class="grid gap-4 border-t border-ink-100 px-4 py-4 sm:grid-cols-3 sm:px-5">
                                <div class="min-w-0 sm:col-span-2">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">SHA-256</dt>
                                    <dd class="mt-1 break-all font-mono text-xs text-ink-700">{{ $resource->checksum_sha256 ?: '—' }}</dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">原图下载次数</dt>
                                    <dd class="mt-1 text-sm font-medium text-ink-900">{{ $resource->download_count_original }}</dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink-400">水印图下载次数</dt>
                                    <dd class="mt-1 text-sm font-medium text-ink-900">{{ $resource->download_count_watermarked }}</dd>
                                </div>
                            </dl>
                        </details>
                    @endif

                    {{-- 管理操作 --}}
                    @if ($canManage)
                        <div class="flex flex-wrap items-center gap-2 border-t border-ink-100 pt-5">
                            <span class="mr-1 text-xs font-medium uppercase tracking-wider text-ink-400">管理</span>
                            <a href="{{ route('media.edit', ['resource' => $resource, 'return_to' => $returnTo]) }}" class="btn-secondary btn-sm">编辑信息</a>
                            <form method="POST" action="{{ route('media.toggle-archive', $resource) }}">
                                @csrf
                                <button type="submit" class="btn-secondary btn-sm">
                                    {{ $resource->status->value === 'archived' ? '恢复素材' : '归档素材' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('media.destroy', $resource) }}"
                                  onsubmit="return confirm('确定永久删除该素材及其所有派生文件？此操作不可恢复。')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger btn-sm">删除</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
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
@endpush
