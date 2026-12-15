@extends('layouts.app')

@section('title', '上传素材 · 媒体库 · VisionSY')

@section('content')
    @php
        $initialWatermarkPosition = old('watermark_position', $defaultWatermarkPosition);
        if (! is_string($initialWatermarkPosition) || ! array_key_exists($initialWatermarkPosition, $watermarkPositions)) {
            $initialWatermarkPosition = $defaultWatermarkPosition;
        }
        $watermarkMarkers = [
            'top-left' => 'is-top-left',
            'top-right' => 'is-top-right',
            'bottom-left' => 'is-bottom-left',
            'bottom-right' => 'is-bottom-right',
        ];
    @endphp

    <div class="member-page member-upload">
        <div class="member-shell">

            <header class="member-page-head">
                <div class="member-page-head-top">
                    <a href="{{ route('media.index') }}" class="member-back">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12l7.5-7.5M3 12h18"/></svg>
                        返回媒体库
                    </a>

                    <a href="#upload-form-actions" class="member-button member-button--quiet member-head-submit">
                        前往提交区
                    </a>
                </div>

                <div class="member-page-head-row">
                    <div class="member-page-head-title">
                        <p class="member-kicker"><span class="member-dot" aria-hidden="true"></span>投稿上传</p>
                        <h1 class="member-title">上传素材</h1>
                    </div>
                    <p class="member-lede">
                        上传图片或视频素材，单文件上限 {{ $maxUploadMb }} MB。
                    </p>
                </div>
            </header>

            <form id="upload-form" method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data"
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

                    <section class="member-form-section member-section--file" aria-labelledby="upload-file-title">
                        <div class="member-form-section-head">
                            <div>
                                <h2 id="upload-file-title">选择文件</h2>
                                <p>支持图片与视频；选择后自动生成预览，图片可实时查看水印位置。</p>
                            </div>
                        </div>

                        <label for="file" id="file-dropzone"
                               class="member-dropzone"
                               :class="dragging ? 'is-dragging' : (fileName ? 'has-file' : '')"
                               @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                               @drop.prevent="dragging = false; setFile($event.dataTransfer.files)">
                            <span class="member-dropzone-icon member-drop-art" aria-hidden="true">
                                <svg viewBox="0 0 132 104" fill="none">
                                    <rect class="member-drop-photo member-drop-photo--back" x="18" y="22" width="66" height="62" rx="9" transform="rotate(-8 51 53)"/>
                                    <rect class="member-drop-photo member-drop-photo--mid" x="32" y="18" width="66" height="62" rx="9" transform="rotate(4 65 49)"/>
                                    <rect class="member-drop-photo member-drop-photo--front" x="44" y="20" width="66" height="62" rx="9" transform="rotate(12 77 51)"/>
                                    <path class="member-drop-landscape" d="m56 65 12-14 10 10 7-8 13 15" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle class="member-drop-sun" cx="91" cy="39" r="5"/>
                                    <g class="member-drop-plus">
                                        <circle cx="105" cy="83" r="17"/>
                                        <path d="M105 75v16M97 83h16" stroke-linecap="round"/>
                                    </g>
                                </svg>
                            </span>

                            <span class="member-dropzone-body">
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
                            </span>

                            <span class="member-dropzone-action" aria-hidden="true">选择文件</span>

                            <input id="file" name="file" type="file" class="sr-only" required
                                   @change="setFile($event.target.files)" x-ref="input">
                        </label>

                        <div class="member-file-bar" x-show="fileName" x-cloak>
                            <div class="member-file-preview">
                                <div class="member-file-thumb">
                                    <img x-show="previewUrl" :src="previewUrl" alt="已选图片预览" x-cloak>
                                    <svg x-show="!previewUrl" class="member-file-thumb-fallback" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                                        <rect x="7" y="9" width="34" height="30" rx="5" stroke="currentColor" stroke-width="2"/>
                                        <path d="m13 32 8-9 6 6 4-4 5 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <div class="member-file-meta">
                                    <span class="member-micro-label">已选文件</span>
                                    <strong x-text="fileName">—</strong>
                                    <span x-text="fileSize">—</span>
                                </div>
                            </div>

                            <div class="member-file-actions">
                                <label for="file" class="member-file-button">重新选择</label>
                                <button type="button" class="member-file-button member-file-button--danger" @click="clearFile()">
                                    移除文件
                                </button>
                            </div>
                        </div>

                        <p class="member-form-note member-file-limit">上传后可在素材详情页查看处理进度。</p>

                        <p class="sr-only" role="status" aria-live="polite"
                           x-text="fileName ? '已选择文件 ' + fileName : '尚未选择文件'"></p>

                        @error('file')<p class="form-error member-error-alert" role="alert">{{ $message }}</p>@enderror
                    </section>

                    <section class="member-form-section member-section--source" aria-labelledby="upload-source-title">
                        <div class="member-form-section-head">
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
                            <p class="member-form-note member-source-note">
                                当前没有可选的存储源或图库。提交后将归入系统默认根图库，由管理员在图库中统一整理。
                            </p>
                        @endif
                    </section>

                    <section class="member-form-section member-section--info" aria-labelledby="upload-info-title">
                        <div class="member-form-section-head">
                            <div>
                                <h2 id="upload-info-title">素材信息</h2>
                                <p>标题用于检索；署名、地点与拍摄日期帮助归档和署名。</p>
                            </div>
                        </div>

                        <div class="member-field-stack">
                            <div class="member-field-primary">
                                <x-field name="title" label="标题" :value="old('title')"
                                         placeholder="例如：2026 校运会开幕式 · 入场式" required :maxlength="120" />
                            </div>

                            <div class="member-public-fields">
                                @include('media._public-metadata-fields', ['resource' => null])
                            </div>

                            <div class="member-field-secondary">
                                <p class="member-field-group-label">描述与标签</p>
                                <div class="member-field-stack">
                                    <div>
                                        <label for="description" class="form-label">描述（可选）</label>
                                        <textarea id="description" name="description" rows="3" maxlength="2000"
                                                  class="form-input" placeholder="拍摄场合、人物、注意事项等">{{ old('description') }}</textarea>
                                        @error('description')<p class="form-error">{{ $message }}</p>@enderror
                                    </div>

                                    <x-tag-input name="tags" :value="old('tags')" />
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="member-form-section member-section--watermark" aria-labelledby="watermark-title">
                        <div class="member-form-section-head">
                            <div>
                                <h2 id="watermark-title">水印设置</h2>
                                <p>仅作用于缩略图、预览图与带水印下载图，原图保持原样。</p>
                            </div>
                        </div>

                        <div class="member-watermark-layout">
                            <div class="member-watermark-controls">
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
                                                    <span class="member-position-mark {{ $watermarkMarkers[$value] }}">
                                                        <img src="{{ asset('images/brand/logo.png') }}" alt=""
                                                             class="member-position-logo">
                                                        <span class="member-position-line"></span>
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
                                        <span class="member-counter" :class="count > 20 ? 'is-over' : ''"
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
                            </div>

                            <div class="member-watermark-live" role="img" :aria-label="'水印预览：' + positionLabel + '，' + previewText">
                                <div class="member-live-stage">
                                    <span class="member-live-watermark" :class="'is-' + position">
                                        <img src="{{ asset('images/brand/logo.png') }}" alt="VisionSY" class="member-live-logo">
                                        <span class="member-live-text" x-text="previewText">{{ $defaultWatermarkText }}</span>
                                    </span>
                                </div>
                                <p class="member-live-caption">
                                    实时预览 · <span x-text="positionLabel">右下角</span>
                                </p>
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="member-form-aside" aria-labelledby="upload-preview-title">
                    <div class="member-aside-card">
                        <div class="member-aside-head">
                            <div>
                                <p class="member-kicker">文件预览</p>
                                <h2 id="upload-preview-title">位置预览</h2>
                            </div>
                            <span class="member-tag" x-text="positionLabel">右下角</span>
                        </div>

                        <div class="member-preview-stage">
                            <template x-if="previewUrl">
                                <img :src="previewUrl" alt="已选图片的位置预览" class="member-preview-img">
                            </template>

                            <div class="member-preview-empty" x-show="!previewUrl">
                                <svg class="member-preview-aperture" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                                    <circle cx="24" cy="24" r="16" stroke="currentColor" stroke-width="1.6"/>
                                    <path d="M24 8v8M39 28l-8-4M15 39l4-7M9 20l8 4M33 9l-4 7M15 9l9 15M39 20l-9 15M9 28l9-15" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" opacity=".45"/>
                                    <circle cx="24" cy="24" r="5" stroke="currentColor" stroke-width="1.6"/>
                                </svg>
                                <span>图片素材可在此预览水印位置</span>
                            </div>

                            <span class="member-preview-watermark" :class="'is-' + position">
                                <img src="{{ asset('images/brand/logo.png') }}" alt="VisionSY"
                                     class="member-preview-logo">
                                <span class="member-preview-text"
                                      x-text="previewText"></span>
                            </span>
                        </div>

                        <p class="member-preview-caption">位置预览</p>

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
                    </div>
                </aside>

                <div id="upload-form-actions" class="member-form-actions">
                    <button type="submit" id="upload-submit" class="member-button member-button--primary member-submit" :disabled="submitting">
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
