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
        <div class="member-shell">

            <div class="member-page-head">
                <a href="{{ $detailUrl }}" class="member-back">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12l7.5-7.5M3 12h18"/></svg>
                    返回素材详情
                </a>

                <div class="member-page-head-row">
                    <div>
                        <p class="member-kicker">编辑 / EDIT METADATA</p>
                        <h1 class="member-title">编辑素材信息</h1>
                    </div>
                    <p class="member-lede">
                        仅修改标题、署名、地点、日期、描述与标签。文件本体不可替换；如需替换，请删除后重新上传。
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('media.update', $resource) }}" class="member-form member-edit-form">
                @csrf
                @method('PUT')

                @if ($returnTo !== null)
                    <input type="hidden" name="return_to" value="{{ $returnTo }}">
                @endif

                <div class="member-form-main">

                    <section class="member-form-section member-section--file" aria-labelledby="edit-file-title">
                        <div class="member-form-section-head">
                            <span class="member-section-index">01</span>
                            <div>
                                <h2 id="edit-file-title">文件与归属</h2>
                                <p>文件本体与水印在生成时会写入派生图；此页只维护检索信息。</p>
                            </div>
                        </div>

                        <dl class="member-file-facts">
                            <div>
                                <dt>原始文件</dt>
                                <dd>{{ $resource->original_name }}</dd>
                            </div>
                            <div>
                                <dt>素材类型</dt>
                                <dd>{{ $resource->type->label() }}</dd>
                            </div>
                            <div>
                                <dt>文件大小</dt>
                                <dd>{{ $resource->humanSize() }}</dd>
                            </div>
                            <div>
                                <dt>所属图库</dt>
                                <dd>{{ $galleryName }}</dd>
                            </div>
                            <div>
                                <dt>水印位置</dt>
                                <dd>{{ $positionLabels[$currentPosition] }}</dd>
                            </div>
                            <div>
                                <dt>水印文字</dt>
                                <dd>{{ $currentWatermark }}</dd>
                            </div>
                        </dl>

                        <p class="member-form-note">
                            文件本体不可替换。如需更换文件，请返回媒体库删除该素材后重新上传；删除前请确认不会丢失必要记录。
                        </p>
                    </section>

                    <section class="member-form-section member-section--info" aria-labelledby="edit-info-title">
                        <div class="member-form-section-head">
                            <span class="member-section-index">02</span>
                            <div>
                                <h2 id="edit-info-title">标题与公开信息</h2>
                                <p>这些字段会出现在素材详情、检索结果与署名信息中。</p>
                            </div>
                        </div>

                        <div class="member-field-stack">
                            <x-field name="title" label="标题" :value="old('title', $resource->title)" required :maxlength="120" />

                            <div class="member-public-fields">
                                @include('media._public-metadata-fields', ['resource' => $resource])
                            </div>
                        </div>
                    </section>

                    <section class="member-form-section member-section--description" aria-labelledby="edit-description-title">
                        <div class="member-form-section-head">
                            <span class="member-section-index">03</span>
                            <div>
                                <h2 id="edit-description-title">描述与标签</h2>
                                <p>补充拍摄背景，并用标签把素材接入检索与相关推荐。</p>
                            </div>
                        </div>

                        <div class="member-field-stack">
                            <div>
                                <label for="description" class="form-label">描述</label>
                                <textarea id="description" name="description" rows="4" maxlength="2000"
                                          class="form-input">{{ old('description', $resource->description) }}</textarea>
                                @error('description')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <x-tag-input name="tags" :value="old('tags', $resource->tagList())" />
                        </div>
                    </section>
                </div>

                <aside class="member-form-aside" aria-labelledby="edit-preview-title">
                    <div class="member-aside-card">
                        <div class="member-aside-head">
                            <div>
                                <p class="member-kicker">EXISTING / 现有文件</p>
                                <h2 id="edit-preview-title">现有水印预览</h2>
                            </div>
                            <span class="member-tag">{{ $positionLabels[$currentPosition] }}</span>
                        </div>

                        <div class="member-preview-stage member-preview-stage--contain">
                            @if ($resource->has_thumb)
                                <img src="{{ route('media.thumb', $resource) }}"
                                     alt="{{ $resource->title }} 的当前缩略图，已含水印"
                                     class="member-aside-image">
                            @else
                                <div class="member-preview-empty">
                                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A1.5 1.5 0 0 0 21.75 19.5V4.5A1.5 1.5 0 0 0 20.25 3H3.75A1.5 1.5 0 0 0 2.25 4.5v15A1.5 1.5 0 0 0 3.75 21Z"/></svg>
                                    <span>暂无可用缩略图</span>
                                </div>
                            @endif
                        </div>

                        <p class="member-preview-caption">当前缩略图 · 已含水印</p>

                        <dl class="member-aside-facts">
                            <div>
                                <dt>水印位置</dt>
                                <dd>{{ $positionLabels[$currentPosition] }}</dd>
                            </div>
                            <div>
                                <dt>水印文字</dt>
                                <dd>{{ $currentWatermark }}</dd>
                            </div>
                            <div>
                                <dt>原始文件</dt>
                                <dd>{{ $resource->original_name }}</dd>
                            </div>
                            <div>
                                <dt>所属图库</dt>
                                <dd>{{ $galleryName }}</dd>
                            </div>
                        </dl>

                        <p class="member-aside-note">
                            水印在生成缩略图、预览图与下载图时应用。本页只修改元数据，不会改变文件、水印或现有派生预览。
                        </p>

                        <a href="{{ $detailUrl }}" class="member-text-link">
                            查看素材详情
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                        </a>
                    </div>
                </aside>

                <div class="member-form-actions">
                    <button type="submit" class="member-button member-button--primary">
                        保存修改
                    </button>

                    <a href="{{ $detailUrl }}" class="member-button member-button--quiet">
                        取消
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
