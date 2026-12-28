@php
    $album = $album ?? null;
    $isGalleries = $isGalleries ?? false;
    $showingArchived = $showingArchived ?? false;
    $showType = ! $isGalleries;
    $mine = $showType && request('mine') === '1';
    $byShot = $showType && request('sort') === 'shot';
    $count = $isGalleries ? $galleries->total() : $resources->total();
    $action = $album ? route('media.galleries.show', $album) : request()->url();
    $filters = array_filter(['q' => $keyword, 'tag' => $selectedTag], fn ($value) => $value !== '');
    $photoUrl = route('media.index', ['view'=>'photos'] + $filters);
    $galleryUrl = route('media.index', ['view'=>'galleries'] + $filters);
    $statusQuery = ($album ? [] : ['view'=>'photos']) + $filters;
    if ($mine) $statusQuery['mine'] = '1';
    if ($byShot) $statusQuery['sort'] = 'shot';
    if (!empty($type)) $statusQuery['type'] = $type;
@endphp
<header class="collection-heading{{ $album ? ' album-heading' : '' }}">
    @if ($album)
        <a class="tool" @if(request('origin')==='featured') data-featured-back="{{ $album->id }}" href="{{ route('home') }}" aria-label="返回图库精选" @else href="{{ route('media.index', ['view'=>'galleries']) }}" aria-label="返回图库列表" @endif><x-symbol name="back"/></a>
        <h1>{{ $album->name }}</h1>
        <details class="album-info" data-floating>
            <summary class="tool" aria-label="图库信息" title="图库信息"><x-symbol name="info"/></summary>
            <div class="filter-sheet">
                <strong>{{ $album->name }}</strong>
                @include('media.galleries._info', ['gallery'=>$album])
            </div>
        </details>
    @else
        <h1>素材库</h1>
    @endif
    <span class="collection-count">{{ number_format($count) }} {{ $isGalleries ? '个图库' : '项素材' }}</span>
    @can('create', App\Models\MediaResource::class)
        <a href="{{ route('media.create', $album ? ['gallery'=>$album] : []) }}" class="upload-action">
            <x-symbol name="plus"/> 上传素材
        </a>
    @endcan
</header>
<div class="collection-tools">
    @if(!$album)
        <nav class="library-tabs" aria-label="媒体视图">
            <a href="{{ $photoUrl }}" @if(!$isGalleries) aria-current="page" @endif>全部素材</a>
            <a href="{{ $galleryUrl }}" @if($isGalleries) aria-current="page" @endif>按图库浏览</a>
        </nav>
    @else
        <span class="album-label">当前图库</span>
    @endif
    <form action="{{ $action }}" method="get" class="library-search" role="search" data-library-search-form>
        @if(!$album && request()->routeIs('media.index'))
            <input type="hidden" name="view" value="{{ $isGalleries ? 'galleries' : 'photos' }}">
        @endif
        @if($album && request('origin')==='featured')<input type="hidden" name="origin" value="featured">@endif
        @if($mine)<input type="hidden" name="mine" value="1">@endif
        @if($showingArchived)
            <input type="hidden" name="status" value="archived">
        @endif
        <button type="button" class="tool search-toggle" aria-expanded="false" aria-controls="search-box" aria-label="展开搜索"><x-symbol name="search"/></button>
        <div class="search-box" id="search-box">
            <input type="search" name="q" value="{{ $keyword }}" maxlength="200" data-library-search-input
                aria-label="{{ $isGalleries ? '搜索图库' : '搜索素材' }}"
                placeholder="{{ $isGalleries ? '搜索图库或标签' : ($album ? '搜索本图库' : '搜索标题、署名、标签') }}">
            <button type="submit" class="tool" aria-label="搜索"><x-symbol name="search"/></button>
            <kbd>/</kbd>
            <button type="button" class="tool search-close" aria-label="收起搜索"><x-symbol name="close"/></button>
        </div>
        <details class="library-search__tags" data-floating data-tag-filter @if ($selectedTag !== '') open @endif>
            <summary class="tool library-search__tags-summary" aria-label="筛选与排序" title="筛选与排序">
                <x-symbol name="tune"/><span>筛选</span>
            </summary>
            <div class="filter-sheet">
                @if ($showType)
                    <label>素材类型
                        <select name="type" data-native>
                            <option value="">全部类型</option>
                            @foreach($types as $option)
                                <option value="{{ $option->value }}" @selected($type === $option->value)>{{ $option->label() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>排序
                        <select name="sort" data-native>
                            <option value="">最近入库</option>
                            <option value="shot" @selected($byShot)>最近拍摄</option>
                        </select>
                    </label>
                @endif
                <label>按标签筛选
                    <input type="search" name="tag" value="{{ $selectedTag }}" maxlength="80" placeholder="完整标签，区分大小写">
                </label>
                <button type="submit" class="library-btn library-btn--primary">应用筛选</button>
                @if($showType && $canManageArchived)
                    <a class="archive-switch" href="{{ url()->query($action, $showingArchived ? $statusQuery : $statusQuery + ['status'=>'archived']) }}">
                        {{ $showingArchived ? '返回正常素材' : '查看已归档素材' }} <x-symbol name="arrow"/>
                    </a>
                @endif
            </div>
        </details>
    </form>
    @if($showType)
        <button class="tool pure-mode" type="button" data-pure aria-pressed="false" aria-label="纯图片模式" title="纯图片模式">
            <svg class="vs-symbol" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 9V5a2 2 0 0 1 2-2h4m6 0h4a2 2 0 0 1 2 2v4m0 6v4a2 2 0 0 1-2 2h-4m-6 0H5a2 2 0 0 1-2-2v-4"/>
                <path d="m7 15 3-4 3 3 2-2 2 3"/>
            </svg>
            <span>只看图</span>
        </button>
        <button class="tool density" type="button" data-density aria-pressed="false" aria-label="紧凑网格" title="切换网格密度"><x-symbol name="grid"/></button>
    @endif
</div>
@if($showingArchived || $byShot || $mine)
    <div class="collection-modes">
        @if($mine)<a href="{{ request()->fullUrlWithoutQuery(['mine','page']) }}">我的投稿 <x-symbol name="close"/></a>@endif
        @if($showingArchived)
            <a aria-current="page" href="{{ url()->query($action, $statusQuery + ['status'=>'archived']) }}">已归档</a>
            <a href="{{ url()->query($action, $statusQuery) }}">返回正常素材 <x-symbol name="close"/></a>
        @endif
        @if($byShot)
            <a href="{{ request()->fullUrlWithoutQuery(['sort','page']) }}">按拍摄时间排序 <x-symbol name="close"/></a>
        @endif
    </div>
@endif
