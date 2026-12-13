@extends('layouts.app')

@section('title', '上传素材 · 媒体库 · VisionSY')

@section('content')
    <section class="shell py-12 sm:py-16">
        <div class="mx-auto max-w-2xl space-y-6">

            <a href="{{ route('media.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-ink-500 transition hover:text-ink-900">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12l7.5-7.5M3 12h18"/></svg>
                返回媒体库
            </a>

            <div class="card p-6 sm:p-8">
                <h1 class="h-page text-ink-950">上传素材</h1>
                <p class="mt-2 prose-muted">
                    上传文件与目录中已有的素材统一入库，后台自动生成预览；原图仅授权用户组可下载。单文件上限 {{ $maxUploadMb }} MB。
                </p>

                <form method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data" class="mt-7 space-y-5"
                      x-data="{ ...mediaUpload() }" @submit="submitting = true">
                    @csrf

                    @if($sources->isNotEmpty() && $galleries->isNotEmpty())
                    <div>
                        <label for="storage_source_id" class="form-label">存储源</label>
                        <select id="storage_source_id" name="storage_source_id"
                                class="form-input" required>
                            <option value="">-- 请选择 --</option>
                            @foreach($sources as $src)
                                <option value="{{ $src->id }}" {{ old('storage_source_id', $sources->first()?->id) == $src->id ? 'selected' : '' }}>
                                    {{ $src->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('storage_source_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="gallery_id" class="form-label">图库</label>
                        <select id="gallery_id" name="gallery_id" x-ref="gallery"
                                data-filtered-by="storage_source_id"
                                class="form-input" required>
                            <option value="">-- 请选择 --</option>
                            @foreach($galleries as $gal)
                                <option value="{{ $gal->id }}" data-source="{{ $gal->storage_source_id }}" data-filter-value="{{ $gal->storage_source_id }}"
                                    {{ old('gallery_id') == $gal->id ? 'selected' : '' }}>
                                    {{ $gal->name }} ({{ $gal->storageSource?->name ?? '#' . $gal->storage_source_id }})
                                </option>
                            @endforeach
                        </select>
                        @error('gallery_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    @endif

                    {{-- 拖拽 / 点击选择文件 --}}
                    <div>
                        <label class="form-label" for="file">文件</label>
                        <label for="file" id="file-dropzone"
                               class="group flex cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed px-6 py-10 text-center transition"
                               :class="dragging ? 'border-brand-500 bg-brand-50/60' : 'border-ink-200 bg-ink-50/50 hover:border-brand-400 hover:bg-brand-50/40'"
                               @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                               @drop.prevent="dragging = false; setFile($event.dataTransfer.files)">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-brand-600 shadow-sm ring-1 ring-inset ring-ink-100 transition group-hover:scale-105">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                            </div>
                            <template x-if="!fileName">
                                <p class="text-sm text-ink-500">拖拽文件到此处，或 <span class="font-medium text-brand-600">点击选择</span></p>
                            </template>
                            <template x-if="fileName">
                                <p class="max-w-full truncate text-sm font-medium text-ink-900" x-text="fileName + '（' + fileSize + '）'"></p>
                            </template>
                            <input id="file" name="file" type="file" class="sr-only" required
                                   @change="setFile($event.target.files)" x-ref="input">
                        </label>
                        @error('file')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <x-field name="title" label="标题" :value="old('title')"
                             placeholder="例如：2026 校运会开幕式 · 入场式" required :maxlength="120" />

                    @include('media._public-metadata-fields', ['resource' => null])

                    <div>
                        <label for="description" class="form-label">描述（可选）</label>
                        <textarea id="description" name="description" rows="3" maxlength="2000"
                                  class="form-input" placeholder="拍摄场合、人物、注意事项等">{{ old('description') }}</textarea>
                        @error('description')<p class="form-error">{{ $message }}</p>@enderror
                    </div>

                    <x-tag-input name="tags" :value="old('tags')" />

                    @php
                        $initialWatermarkPosition = old('watermark_position', $defaultWatermarkPosition);
                        if (! is_string($initialWatermarkPosition) || ! array_key_exists($initialWatermarkPosition, $watermarkPositions)) {
                            $initialWatermarkPosition = $defaultWatermarkPosition;
                        }
                        $watermarkMarkers = [
                            'top-left' => 'left-1.5 top-1.5',
                            'top-right' => 'right-1.5 top-1.5',
                            'bottom-left' => 'bottom-1.5 left-1.5',
                            'bottom-right' => 'bottom-1.5 right-1.5',
                        ];
                    @endphp

                    <div class="rounded-2xl border border-ink-100 bg-ink-50/50 p-5"
                         data-position="{{ $initialWatermarkPosition }}"
                         data-default-text="{{ $defaultWatermarkText }}"
                         x-data="{
                            position: '{{ $defaultWatermarkPosition }}',
                            text: '',
                            fallback: 'VisionSY',
                            previewUrl: null,
                            previewObjectUrl: null,
                            previewToken: 0,
                            init() {
                                this.position = this.$root.dataset.position || 'bottom-right';
                                this.fallback = this.$root.dataset.defaultText || 'VisionSY';
                                const input = this.$root.querySelector('#watermark_text');
                                if (input) this.text = input.value || '';

                                const fileInput = document.getElementById('file');
                                const dropZone = document.getElementById('file-dropzone');

                                this.onPreviewFileChange = () => {
                                    this.updatePreview(fileInput && fileInput.files ? fileInput.files[0] : null);
                                };
                                this.onPreviewFileDrop = (event) => {
                                    const files = event.dataTransfer ? event.dataTransfer.files : null;
                                    this.updatePreview(files && files.length > 0 ? files[0] : null);
                                };
                                this.detachPreviewSources = () => {
                                    if (fileInput) fileInput.removeEventListener('change', this.onPreviewFileChange);
                                    if (dropZone) dropZone.removeEventListener('drop', this.onPreviewFileDrop);
                                };

                                if (fileInput) fileInput.addEventListener('change', this.onPreviewFileChange);
                                if (dropZone) dropZone.addEventListener('drop', this.onPreviewFileDrop);
                                if (fileInput && fileInput.files && fileInput.files.length > 0) {
                                    this.updatePreview(fileInput.files[0]);
                                }
                            },
                            destroy() {
                                if (this.detachPreviewSources) this.detachPreviewSources();
                                this.releasePreview();
                            },
                            updatePreview(file) {
                                this.releasePreview();
                                if (!file || !this.canPreviewFile(file)) return;

                                let url = null;
                                try {
                                    url = URL.createObjectURL(file);
                                } catch (error) {
                                    return;
                                }

                                const token = this.previewToken;
                                const probe = new Image();
                                let settled = false;

                                this.cancelPreviewProbe = () => {
                                    if (settled) return;
                                    settled = true;
                                    probe.onload = null;
                                    probe.onerror = null;
                                    URL.revokeObjectURL(url);
                                };

                                probe.onload = () => {
                                    settled = true;
                                    if (token !== this.previewToken) {
                                        URL.revokeObjectURL(url);
                                        return;
                                    }
                                    this.previewObjectUrl = url;
                                    this.previewUrl = url;
                                };
                                probe.onerror = () => {
                                    settled = true;
                                    URL.revokeObjectURL(url);
                                    if (token === this.previewToken) {
                                        this.previewUrl = null;
                                        this.previewObjectUrl = null;
                                    }
                                };
                                probe.src = url;
                            },
                            releasePreview() {
                                this.previewToken += 1;
                                if (typeof this.cancelPreviewProbe === 'function') {
                                    this.cancelPreviewProbe();
                                    this.cancelPreviewProbe = null;
                                }
                                if (this.previewObjectUrl) {
                                    URL.revokeObjectURL(this.previewObjectUrl);
                                    this.previewObjectUrl = null;
                                }
                                this.previewUrl = null;
                            },
                            canPreviewFile(file) {
                                const type = typeof file.type === 'string' ? file.type.toLowerCase() : '';
                                if (!type.startsWith('image/') || type === 'image/svg+xml') return false;
                                // 视频与非图片类型直接回退占位；常见 RAW 扩展名也不尝试解码。
                                return !/\.(?:3fr|arw|cr2|cr3|dng|erf|fff|iiq|mef|mos|nef|nrw|orf|pef|raf|raw|rw2|sr2|srf|srw|x3f)$/i.test(file.name || '');
                            },
                            get count() {
                                return Array.from(this.text).length;
                            },
                            get previewText() {
                                return (this.text || '').trim() || this.fallback;
                            },
                            onTextInput(event) {
                                this.text = event.target.value;
                                this.clamp();
                                event.target.value = this.text;
                            },
                            clamp() {
                                this.text = Array.from(
                                    this.text.replace(/[\u0000-\u001F\u007F-\u009F]/g, '')
                                ).slice(0, 20).join('');
                            },
                         }">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-sm font-semibold text-ink-900">水印设置</h2>
                                <p class="mt-1 text-xs text-ink-500">仅作用于缩略图、预览图与带水印下载图，原图保持原样。</p>
                            </div>
                            <span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-ink-500 ring-1 ring-inset ring-ink-100">
                                单一角落 · 自动适配深浅背景
                            </span>
                        </div>

                        <fieldset class="mt-4">
                            <legend class="form-label">水印位置</legend>
                            <div class="mt-1.5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @foreach($watermarkPositions as $value => $label)
                                    <label class="group cursor-pointer rounded-xl border-2 bg-white p-2 transition"
                                           :class="position === '{{ $value }}'
                                               ? 'border-brand-500 bg-brand-50/70 ring-2 ring-brand-500/15'
                                               : 'border-ink-200 hover:border-brand-300'">
                                        <input type="radio" name="watermark_position" value="{{ $value }}"
                                               class="sr-only"
                                               @checked($initialWatermarkPosition === $value)
                                               @change="position = $event.target.value">
                                        <span class="relative block aspect-[4/3] overflow-hidden rounded-lg bg-gradient-to-br from-slate-600 via-slate-400 to-sky-200">
                                            <span class="absolute {{ $watermarkMarkers[$value] }} inline-flex items-center gap-1 rounded bg-black/30 px-1 py-0.5">
                                                <img src="{{ asset('images/brand/logo.png') }}" alt=""
                                                     class="h-2.5 w-2.5 object-contain invert drop-shadow-[0_1px_1px_rgba(0,0,0,0.9)]">
                                                <span class="h-1 w-3 rounded-sm bg-white shadow-[0_1px_1px_rgba(0,0,0,0.8)]"></span>
                                            </span>
                                        </span>
                                        <span class="mt-2 flex items-center justify-center gap-1.5 text-xs font-medium text-ink-700">
                                            <span class="flex h-3.5 w-3.5 items-center justify-center rounded-full border transition"
                                                  :class="position === '{{ $value }}' ? 'border-brand-600 bg-brand-600 text-white' : 'border-ink-300 bg-white text-transparent'">
                                                <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                            </span>
                                            {{ $label }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('watermark_position')<p class="form-error">{{ $message }}</p>@enderror
                        </fieldset>

                        <div class="mt-5">
                            <div class="flex items-center justify-between gap-3">
                                <label for="watermark_text" class="form-label mb-0">水印文字</label>
                                <span class="text-xs tabular-nums" :class="count > 20 ? 'text-red-500' : 'text-ink-400'"
                                      x-text="count + ' / 20'">0 / 20</span>
                            </div>
                            <input id="watermark_text" name="watermark_text" type="text"
                                   class="form-input mt-1.5" autocomplete="off"
                                   value="{{ old('watermark_text') }}" maxlength="40"
                                   placeholder="留空使用 {{ $defaultWatermarkText }}"
                                   @input="onTextInput($event)">
                            <p class="mt-1.5 text-xs text-ink-500">
                                最多 20 个字符，留空时使用站点默认「{{ $defaultWatermarkText }}」；部分特殊符号能否显示取决于服务器字体。
                            </p>
                            @error('watermark_text')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <div class="mt-5">
                            <p class="form-label">位置预览</p>
                            <div class="relative mt-1.5 aspect-[16/9] overflow-hidden rounded-xl bg-gradient-to-br from-sky-800 via-slate-500 to-amber-200 ring-1 ring-inset ring-black/10">
                                <span class="absolute inset-0 bg-[radial-gradient(circle_at_28%_18%,rgba(255,255,255,0.35),transparent_45%)]"></span>
                                <span class="absolute -right-5 -top-7 h-24 w-24 rounded-full bg-white/20 blur-xl"></span>
                                <span class="absolute bottom-0 left-1/3 h-16 w-40 rounded-t-full bg-black/15 blur-sm"></span>

                                {{-- 本机图片仅通过 blob URL 在本页解码展示，不上传、不读取内容。 --}}
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="已选图片的位置预览"
                                         class="absolute inset-0 h-full w-full object-cover">
                                </template>

                                <span class="absolute inline-flex max-w-[70%] items-center gap-1.5 rounded-lg bg-black/25 px-2 py-1 shadow-lg backdrop-blur-[1px] sm:gap-2 sm:px-2.5 sm:py-1.5"
                                      :class="{
                                          'left-2 top-2 sm:left-3 sm:top-3': position === 'top-left',
                                          'right-2 top-2 sm:right-3 sm:top-3': position === 'top-right',
                                          'left-2 bottom-2 sm:left-3 sm:bottom-3': position === 'bottom-left',
                                          'right-2 bottom-2 sm:right-3 sm:bottom-3': position === 'bottom-right',
                                      }">
                                    <img src="{{ asset('images/brand/logo.png') }}" alt="VisionSY"
                                         class="h-5 w-5 shrink-0 object-contain invert drop-shadow-[0_1px_2px_rgba(0,0,0,0.95)] sm:h-7 sm:w-7">
                                    <span class="min-w-0 truncate text-[11px] font-semibold text-white sm:text-sm"
                                          style="text-shadow: 0 1px 2px rgba(0,0,0,.9), 0 0 5px rgba(0,0,0,.65);"
                                          x-text="previewText"></span>
                                </span>

                                <span class="pointer-events-none absolute inset-x-0 bottom-1 truncate px-2 text-center text-[10px] text-white/70">位置预览 · 仅本机</span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary w-full" :disabled="submitting">
                        <span x-show="!submitting">上传到图库</span>
                        <span x-show="submitting" x-cloak class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"/></svg>
                            上传中，请稍候…
                        </span>
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
