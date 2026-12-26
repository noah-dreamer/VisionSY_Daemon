@extends('layouts.app')

@section('title', '编辑素材 · 媒体库 · VisionSY')

@section('content')
    @php
        $returnTo = $returnTo ?? null;
        $detailUrl = $returnTo === null
            ? route('media.show', $resource)
            : route('media.show', ['resource' => $resource, 'return_to' => $returnTo]);

        $positionLabels = [
            'top-left' => '左上角',
            'top-right' => '右上角',
            'bottom-left' => '左下角',
            'bottom-right' => '右下角',
        ];
        $currentPosition = $resource->watermark_position ?: 'bottom-right';
        if (! array_key_exists($currentPosition, $positionLabels)) {
            $currentPosition = 'bottom-right';
        }
        $currentWatermark = $resource->watermarkText();
        $galleryName = $resource->gallery?->name ?? '—';
    @endphp

    <div class="member-page member-edit">
        <header class="member-heading">
            <h1 class="account-title">编辑素材信息</h1>
            <p class="account-note">修改会显示在素材详情和搜索结果中。原文件及水印保持不变。</p>
        </header>
        <form method="POST" action="{{ route('media.update', $resource) }}" class="member-form">
            @csrf
            @method('PUT')
            @if ($returnTo !== null)
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
            @endif
            <div class="account-stack">
                <x-field name="title" label="标题" :value="old('title', $resource->title)" required :maxlength="120" />
                @include('media._public-metadata-fields', ['resource' => $resource])
                <div>
                    <label for="description" class="form-label">描述（可选）</label>
                    <textarea id="description" name="description" rows="4" maxlength="2000"
                              class="form-input">{{ old('description', $resource->description) }}</textarea>
                    @error('description')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <x-tag-input name="tags" :value="old('tags', $resource->tagList())" />
            </div>
            <aside class="member-preview" aria-label="原始文件信息">
                @if ($resource->has_thumb)
                    <img class="member-thumbnail" src="{{ route('media.thumb', $resource) }}"
                         alt="{{ $resource->title }} 的当前缩略图">
                @else
                    <div class="member-preview-empty">暂无可用缩略图</div>
                @endif
                <dl class="account-facts">
                    <div><dt>原始文件</dt><dd>{{ $resource->original_name }}</dd></div>
                    <div><dt>素材类型</dt><dd>{{ $resource->type->label() }} · {{ $resource->humanSize() }}</dd></div>
                    <div><dt>所属图库</dt><dd>{{ $galleryName }}</dd></div>
                    <div><dt>水印位置</dt><dd>{{ $positionLabels[$currentPosition] }}</dd></div>
                    <div><dt>水印文字</dt><dd>{{ $currentWatermark }}</dd></div>
                </dl>
            </aside>
            <div class="account-actions">
                <button type="submit" class="account-button">保存修改</button>
                <a href="{{ $detailUrl }}" class="account-link">取消，返回素材详情</a>
            </div>
        </form>
    </div>
@endsection
