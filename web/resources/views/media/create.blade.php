@extends('layouts.app')

@section('title', '上传素材 · 媒体库 · VisionSY')

@section('content')
    @php
        $targetGallery = $galleries->firstWhere('id', request()->integer('gallery'));
        $initialWatermarkPosition = old('watermark_position', $defaultWatermarkPosition);
        if (! is_string($initialWatermarkPosition) || ! array_key_exists($initialWatermarkPosition, $watermarkPositions)) {
            $initialWatermarkPosition = $defaultWatermarkPosition;
        }
    @endphp
    <div class="member-page member-upload">
        <header class="member-heading">
            <h1 class="account-title">上传素材</h1>
            <p class="account-note">可多选照片、视频和其他文件。照片生成预览图，视频提取预览帧。</p>
        </header>
        <form method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data"
              class="member-form"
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
                  lightCorners: [],
                  init() {
                      this.filterGalleries();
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
                          this.setFile(fileInput.files);
                          this.updatePreview(fileInput.files[0]);
                      }
                  },
                  filterGalleries() {
                      const source = this.$root.querySelector('#storage_source_id');
                      const gallery = this.$root.querySelector('#gallery_id');
                      if (!source || !gallery) return;
                      for (const option of gallery.options) {
                          const unavailable = !!option.value && option.dataset.source !== source.value;
                          if (unavailable && option.selected) gallery.value = '';
                          option.disabled = option.hidden = unavailable;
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
                          try {
                              this.lightCorners = this.sampleCorners(probe);
                          } catch {
                              // 浏览器禁用 Canvas 像素读取时，仍保留本地位置预览。
                              this.lightCorners = [];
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
                  sampleCorners(image) {
                      // 每张图只取一次四角亮度，改变水印位置时直接切换文字颜色。
                      const canvas = document.createElement('canvas');
                      canvas.width = canvas.height = 1;
                      const ctx = canvas.getContext('2d', { willReadFrequently: true });
                      if (!ctx) return [];
                      ctx.imageSmoothingQuality = 'high';
                      const w = image.naturalWidth, h = image.naturalHeight;
                      const edge = Math.min(w, h);
                      const width = 0.25 * edge, height = 0.04 * edge;
                      return ['top-left', 'top-right', 'bottom-left', 'bottom-right'].filter(corner => {
                          const x = corner.endsWith('left') ? 0.08 * edge : w - width - 0.03 * edge;
                          const y = corner.startsWith('top') ? 0.035 * edge : h - height - 0.035 * edge;
                          ctx.fillStyle = '#fff';
                          ctx.fillRect(0, 0, 1, 1);
                          ctx.drawImage(image, x, y, width, height, 0, 0, 1, 1);
                          const [r, g, b] = ctx.getImageData(0, 0, 1, 1).data;
                          return 0.2126 * r + 0.7152 * g + 0.0722 * b >= 120;
                      });
                  },
                  releasePreview() {
                      this.lightCorners = [];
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
                      this.queue = [];
                      this.notice = '';
                      this.$root.querySelector('#title').disabled = false;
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
              @submit="submitFiles($event)">
            @csrf

            <div class="account-stack">
                <div>
                    <label for="file" id="file-dropzone" class="member-dropzone"
                           :class="{ 'is-dragging': dragging }"
                           @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                           @drop.prevent="dragging = false; setFile($event.dataTransfer.files)">
                        <svg width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5"/>
                        </svg>
                        <span role="status" x-text="fileName || '选择文件或拖放到这里'">选择文件或拖放到这里</span>
                        <span class="form-hint" x-text="fileSize || '单个文件最大 {{ $maxUploadMb }} MB'">单个文件最大 {{ $maxUploadMb }} MB</span>
                        <input id="file" name="file" type="file" :multiple="true" :disabled="submitting" class="sr-only" required
                               @change="setFile($event.target.files)" x-ref="input">
                    </label>
                    <div class="account-actions" x-show="fileName && !submitting" x-cloak>
                        <button type="button" class="account-link" @click="$refs.input.click()">重新选择</button>
                        <button type="button" class="account-link" @click="clearFile()">移除文件</button>
                    </div>
                    @error('file')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </div>
                @if($sources->isNotEmpty() && $galleries->isNotEmpty())
                    <div class="member-field-grid">
                        <div>
                            <label for="storage_source_id" class="form-label">存储源</label>
                            <select id="storage_source_id" name="storage_source_id" @change="filterGalleries()"
                                    class="form-input" data-native-select required>
                                <option value="">请选择</option>
                                @foreach($sources as $src)
                                    <option value="{{ $src->id }}" {{ old('storage_source_id', $targetGallery?->storage_source_id ?? $sources->first()?->id) == $src->id ? 'selected' : '' }}>
                                        {{ $src->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('storage_source_id')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="gallery_id" class="form-label">图库</label>
                            <select id="gallery_id" name="gallery_id"
                                    class="form-input" data-native-select required>
                                <option value="">请选择</option>
                                @foreach($galleries as $gal)
                                    <option value="{{ $gal->id }}" data-source="{{ $gal->storage_source_id }}"
                                        {{ old('gallery_id', $targetGallery?->id) == $gal->id ? 'selected' : '' }}>
                                        {{ $gal->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('gallery_id')<p class="form-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @else
                    <p class="account-note">
                        暂无可选图库，提交后将尝试归入默认根图库。
                    </p>
                @endif
                <div x-show="!queue.length">
                    <x-field name="title" label="标题" :value="old('title')" required :maxlength="120" />
                </div>
                <div class="upload-queue" x-cloak x-show="queue.length">
                    <h2>作品标题</h2>
                    <p class="form-hint">每个文件单独入库，共用署名、日期、描述、标签和水印。下方只预览第一项。</p>
                    <ol>
                        <template x-for="(item, index) in queue" :key="index">
                            <li>
                                <label>
                                    <span x-text="item.file.name"></span>
                                    <input type="text" maxlength="120" required class="form-input"
                                           x-model="item.title" x-show="!item.url" :disabled="!!item.url || submitting">
                                </label>
                                <a class="account-link" :href="item.url" x-show="item.url" x-text="item.title"></a>
                                <small x-text="item.message"></small>
                            </li>
                        </template>
                    </ol>
                </div>
                <details class="submission-options" @if($errors->any() || old('credit') || old('description') || old('shot_date')) open @endif>
                    <summary>署名、拍摄日期与描述（可选）</summary>
                    @include('media._public-metadata-fields', ['resource' => null])
                <div>
                    <label for="description" class="form-label">描述（可选）</label>
                    <textarea id="description" name="description" rows="3" maxlength="2000"
                              class="form-input" placeholder="拍摄场合、人物或注意事项">{{ old('description') }}</textarea>
                    @error('description')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </div>
                </details>
                <x-tag-input name="tags" :value="old('tags')" />
            </div>

            <aside class="member-preview account-stack" aria-labelledby="watermark-title">
                <h2 id="watermark-title">水印设置</h2>
                <div class="member-preview-stage">
                    <div class="member-preview-frame" :class="{ 'has-image': previewUrl }">
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="已选图片的水印位置预览" class="member-preview-img">
                        </template>
                        <div class="member-preview-empty" x-show="!previewUrl"
                             x-text="fileName ? '此文件无法在浏览器中预览' : '选择图片后可查看水印位置'"></div>
                        <span class="member-preview-watermark" :data-position="position">
                            <img src="{{ asset('images/brand/logo.png') }}" alt="">
                            <span x-text="previewText" :class="{ 'dark-ink': lightCorners.includes(position) }"></span>
                        </span>
                    </div>
                </div>
                <p class="form-hint">位置预览仅在本机生成。水印用于缩略图、预览和带水印下载，原文件保持不变。</p>
                <details class="submission-options" @if($errors->any() || old('watermark_text')) open @endif>
                    <summary>调整水印位置与文字</summary>
                <fieldset>
                    <legend class="form-label">水印位置</legend>
                    <div class="member-positions">
                        @foreach($watermarkPositions as $value => $label)
                            <label>
                                <input type="radio" name="watermark_position" value="{{ $value }}"
                                       @checked($initialWatermarkPosition === $value)
                                       @change="position = $event.target.value">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('watermark_position')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </fieldset>
                <div>
                    <div class="member-counter">
                        <label for="watermark_text" class="form-label">水印文字</label>
                        <span x-text="count + ' / 20'">0 / 20</span>
                    </div>
                    <input id="watermark_text" name="watermark_text" type="text" class="form-input" autocomplete="off"
                           value="{{ old('watermark_text') }}" maxlength="40"
                           placeholder="留空使用 {{ $defaultWatermarkText }}" @input="onTextInput($event)">
                    @error('watermark_text')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </div>
                </details>
            </aside>

            <div class="account-actions">
                <p role="status" x-show="notice" x-text="notice"></p>
                <button type="button" class="account-link" x-cloak x-show="queue.length && submitting" @click="stopRequested = true" x-text="stopRequested ? '将在当前文件完成后暂停' : '暂停后续上传'"></button>
                <button type="submit" class="account-button" :disabled="submitting || (queue.length > 0 && queue.every(item => item.url))"
                        x-text="submitting ? '上传中，请稍候…' : '上传到图库'">上传到图库</button>
                @if($targetGallery?->is_visible)
                    <a href="{{ route('media.galleries.show', $targetGallery) }}" class="account-link">取消，返回图库</a>
                @else
                    <a href="{{ route('media.index', ['view'=>'photos']) }}" class="account-link">取消，返回素材库</a>
                @endif
            </div>
        </form>
    </div>
@endsection
