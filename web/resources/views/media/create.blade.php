@extends('layouts.app')

@section('title', '上传素材 · 媒体库 · VisionSY')

@section('content')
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

    <div class="member-page member-upload">
        <div class="member-shell">

            <div class="member-page-head">
                <a href="{{ route('media.index') }}" class="member-back">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12l7.5-7.5M3 12h18"/></svg>
                    返回媒体库
                </a>

                <div class="member-page-head-row">
                    <div>
                        <p class="member-kicker">投稿 / CONTRIBUTE</p>
                        <h1 class="member-title">上传素材</h1>
                    </div>
                    <p class="member-lede">
                        上传文件与目录中已有的素材统一入库，后台自动生成预览；原图仅授权用户组可下载。单文件上限 {{ $maxUploadMb }} MB。
                    </p>
                </div>
            </div>

            <form method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data"
                  class="member-form member-upload-form"
                  data-position="{{ $initialWatermarkPosition }}"
                  data-default-text="{{ $defaultWatermarkText }}"
                  x-data="{
                      ...mediaUpload(),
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
                      clearFile() {
                          const input = this.$refs.input;
                          if (input) {
                              input.value = '';
                              input.dispatchEvent(new Event('change', { bubbles: true }));
                          }
                          this.fileName = '';
                          this.fileSize = '';
                          this.dragging = false;
                          this.releasePreview();
                      },
                      get count() {
                          return Array.from(this.text).length;
                      },
                      get previewText() {
                          return (this.text || '').trim() || this.fallback;
                      },
                      get positionLabel() {
                          return {
                              'top-left': '左上角',
                              'top-right': '右上角',
                              'bottom-left': '左下角',
                              'bottom-right': '右下角',
                          }[this.position] || '右下角';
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
                  }"
                  @submit="submitting = true">
                @csrf

                <div class="member-form-main">

                    <section class="member-form-section member-section--source" aria-labelledby="upload-source-title">
                        <div class="member-form-section-head">
                            <span class="member-section-index">01</span>
                            <div>
                                <h2 id="upload-source-title">归属与图库</h2>
                                <p>素材会归档到所选图库；图库列表跟随存储源筛选。</p>
                            </div>
                        </div>

                        @if($sources->isNotEmpty() && $galleries->isNotEmpty())
                            <div class="member-field-grid">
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
                            </div>
                        @else
                            <p class="member-form-note">
                                当前没有可选的存储源或图库。提交后将归入系统默认根图库，由管理员在图库中统一整理。
                            </p>
                        @endif
                    </section>

                    <section class="member-form-section member-section--file" aria-labelledby="upload-file-title">
                        <div class="member-form-section-head">
                            <span class="member-section-index">02</span>
                            <div>
                                <h2 id="upload-file-title">选择文件</h2>
                                <p>拖拽或点击选择；上传后自动生成缩略图与可用预览。</p>
                            </div>
                        </div>

                        <label for="file" id="file-dropzone"
                               class="member-dropzone"
                               :class="dragging ? 'is-dragging' : ''"
                               @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                               @drop.prevent="dragging = false; setFile($event.dataTransfer.files)">
                            <span class="member-dropzone-icon" aria-hidden="true">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/></svg>
                            </span>

                            <template x-if="!fileName">
                                <span class="member-dropzone-copy">
                                    <span class="member-dropzone-title">拖拽文件到此处，或点击选择</span>
                                    <span class="member-dropzone-hint">聚焦后按 Enter 或空格也可选择文件。</span>
                                </span>
                            </template>

                            <template x-if="fileName">
                                <span class="member-dropzone-copy">
                                    <span class="member-dropzone-title" x-text="fileName"></span>
                                    <span class="member-dropzone-hint" x-text="'已选择 · ' + fileSize"></span>
                                </span>
                            </template>

                            <input id="file" name="file" type="file" class="sr-only" required
                                   @change="setFile($event.target.files)" x-ref="input">
                        </label>

                        <div class="member-file-bar">
                            <p class="member-form-note">单文件上限 {{ $maxUploadMb }} MB。上传后可在素材详情页查看处理进度。</p>

                            <div class="member-file-actions" x-show="fileName" x-cloak>
                                <button type="button" class="member-file-button" @click="clearFile()">
                                    移除文件
                                </button>
                                <label for="file" class="member-file-button">重新选择</label>
                            </div>
                        </div>

                        <p class="sr-only" role="status" aria-live="polite"
                           x-text="fileName ? '已选择文件 ' + fileName : '尚未选择文件'"></p>

                        @error('file')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                    </section>

                    <section class="member-form-section member-section--info" aria-labelledby="upload-info-title">
                        <div class="member-form-section-head">
                            <span class="member-section-index">03</span>
                            <div>
                                <h2 id="upload-info-title">素材信息</h2>
                                <p>标题用于检索；署名、地点与拍摄日期帮助归档和署名。</p>
                            </div>
                        </div>

                        <div class="member-field-stack">
                            <x-field name="title" label="标题" :value="old('title')"
                                     placeholder="例如：2026 校运会开幕式 · 入场式" required :maxlength="120" />

                            <div class="member-public-fields">
                                @include('media._public-metadata-fields', ['resource' => null])
                            </div>

                            <div>
                                <label for="description" class="form-label">描述（可选）</label>
                                <textarea id="description" name="description" rows="3" maxlength="2000"
                                          class="form-input" placeholder="拍摄场合、人物、注意事项等">{{ old('description') }}</textarea>
                                @error('description')<p class="form-error">{{ $message }}</p>@enderror
                            </div>

                            <x-tag-input name="tags" :value="old('tags')" />
                        </div>
                    </section>

                    <section class="member-form-section member-section--watermark" aria-labelledby="watermark-title">
                        <div class="member-form-section-head">
                            <span class="member-section-index">04</span>
                            <div>
                                <h2 id="watermark-title">水印设置</h2>
                                <p>仅作用于缩略图、预览图与带水印下载图，原图保持原样。</p>
                            </div>
                        </div>

                        <fieldset class="member-watermark-fieldset">
                            <legend class="form-label">水印位置</legend>

                            <div class="member-watermark-grid">
                                @foreach($watermarkPositions as $value => $label)
                                    <label class="member-position-card {{ $initialWatermarkPosition === $value ? 'is-selected' : '' }}"
                                           :class="position === '{{ $value }}' ? 'is-selected' : ''">
                                        <input type="radio" name="watermark_position" value="{{ $value }}"
                                               class="sr-only"
                                               @checked($initialWatermarkPosition === $value)
                                               @change="position = $event.target.value">
                                        <span class="member-position-tile">
                                            <span class="absolute {{ $watermarkMarkers[$value] }} inline-flex items-center gap-1">
                                                <img src="{{ asset('images/brand/logo.png') }}" alt=""
                                                     class="h-2.5 w-2.5 object-contain invert drop-shadow-[0_1px_1px_rgba(0,0,0,0.9)]">
                                                <span class="h-1 w-3 rounded-sm bg-white shadow-[0_1px_1px_rgba(0,0,0,0.8)]"></span>
                                            </span>
                                        </span>
                                        <span class="member-position-label">
                                            <span class="member-position-check" aria-hidden="true">
                                                <svg class="h-2.5 w-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-8 8a1 1 0 0 1-1.4 0l-4-4a1 1 0 1 1 1.4-1.4L8 12.6l7.3-7.3a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                                            </span>
                                            {{ $label }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            @error('watermark_position')<p class="form-error">{{ $message }}</p>@enderror
                        </fieldset>

                        <div class="member-watermark-text">
                            <div class="member-watermark-meta">
                                <label for="watermark_text" class="form-label mb-0">水印文字</label>
                                <span class="member-counter" :class="count > 20 ? 'text-red-500' : ''"
                                      x-text="count + ' / 20'">0 / 20</span>
                            </div>
                            <input id="watermark_text" name="watermark_text" type="text"
                                   class="form-input" autocomplete="off"
                                   value="{{ old('watermark_text') }}" maxlength="40"
                                   placeholder="留空使用 {{ $defaultWatermarkText }}"
                                   @input="onTextInput($event)">
                            <p class="form-hint">
                                最多 20 个字符，留空时使用站点默认「{{ $defaultWatermarkText }}」；部分特殊符号能否显示取决于服务器字体。
                            </p>
                            @error('watermark_text')<p class="form-error">{{ $message }}</p>@enderror
                        </div>

                        <p class="member-form-note">水印固定在一个角落，并自动适配深浅背景；位置预览仅在本机生成，不会上传或读取原图内容。</p>
                    </section>
                </div>

                <aside class="member-form-aside" aria-labelledby="upload-preview-title">
                    <div class="member-aside-card">
                        <div class="member-aside-head">
                            <div>
                                <p class="member-kicker">WATERMARK / 预览</p>
                                <h2 id="upload-preview-title">位置预览</h2>
                            </div>
                            <span class="member-tag" x-text="positionLabel">右下角</span>
                        </div>

                        <div class="member-preview-stage">
                            <template x-if="previewUrl">
                                <img :src="previewUrl" alt="已选图片的位置预览" class="member-preview-img">
                            </template>

                            <div class="member-preview-empty" x-show="!previewUrl">
                                <span class="member-preview-glyph" aria-hidden="true">影</span>
                                <span>选择图片后，在这里检查水印位置</span>
                            </div>

                            <span class="member-preview-watermark absolute inline-flex max-w-[70%] items-center gap-1.5 rounded-lg bg-black/25 px-2 py-1 shadow-lg backdrop-blur-[1px] sm:gap-2 sm:px-2.5 sm:py-1.5"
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
                        </div>

                        <p class="member-preview-caption">位置预览 · 仅本机</p>

                        <dl class="member-aside-facts">
                            <div>
                                <dt>已选文件</dt>
                                <dd x-text="fileName || '尚未选择'">尚未选择</dd>
                            </div>
                            <div>
                                <dt>文件大小</dt>
                                <dd x-text="fileSize || '—'">—</dd>
                            </div>
                            <div>
                                <dt>水印位置</dt>
                                <dd x-text="positionLabel">右下角</dd>
                            </div>
                            <div>
                                <dt>水印文字</dt>
                                <dd x-text="previewText">VisionSY</dd>
                            </div>
                        </dl>

                        <p class="member-aside-note">
                            本机图片仅通过浏览器临时地址解码展示，不上传、不读取内容；原图保持原样。
                        </p>
                    </div>
                </aside>

                <div class="member-form-actions">
                    <button type="submit" class="member-button member-button--primary member-submit" :disabled="submitting">
                        <span x-show="!submitting">上传到图库</span>
                        <span x-show="submitting" x-cloak class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z"/></svg>
                            上传中，请稍候…
                        </span>
                    </button>

                    <a href="{{ route('media.index') }}" class="member-button member-button--quiet">
                        取消，返回媒体库
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
