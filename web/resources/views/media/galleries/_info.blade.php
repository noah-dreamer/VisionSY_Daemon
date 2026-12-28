    <p class="library-gallery-masthead__meta">
        @if ($gallery->event_started_at)
            <time datetime="{{ $gallery->event_started_at->format('Y-m-d') }}">{{ $gallery->event_started_at->format('Y-m-d') }}</time>
            @if ($gallery->event_ended_at)
                <span aria-hidden="true">~</span>
                <time datetime="{{ $gallery->event_ended_at->format('Y-m-d') }}">{{ $gallery->event_ended_at->format('Y-m-d') }}</time>
            @endif
            <span class="library-gallery-masthead__dot" aria-hidden="true">·</span>
        @endif
        <span>{{ $resources->total() }} 项素材</span>
        @if ($gallery->storageSource)
            <span class="library-gallery-masthead__dot" aria-hidden="true">·</span>
            <span class="library-gallery-masthead__source">{{ $gallery->storageSource->name }}</span>
        @endif
    </p>

    @if ($gallery->description)
        <p class="library-gallery-masthead__description">{{ $gallery->description }}</p>
    @endif

    @if ($gallery->tagList())
        <x-library.tag-chips
            :tags="$gallery->tagList()"
            route-name="media.galleries.index"
            label="图库标签"
        />
    @endif

@auth
    @if ($canManage)
        @if (config('management.legacy_admin_enabled'))
            <form method="POST" action="{{ route('admin.galleries.scan', $gallery) }}" class="library-gallery-masthead__admin">
                @csrf
                <button type="submit" class="library-btn library-btn--outline">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                    扫描图库
                </button>
            </form>
        @elseif (config('management.dashboard_url'))
            <a href="{{ rtrim((string) config('management.dashboard_url'), '/') }}#galleries" class="library-btn library-btn--outline library-gallery-masthead__admin">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                管理图库
            </a>
        @else
            <p class="library-gallery-masthead__admin-note">图库扫描已迁移至独立管理控制台，请在那里管理图库。</p>
        @endif
    @endif
@endauth
