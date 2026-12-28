@extends('layouts.settings')

@section('title', '个人资料 · VisionSY')
@section('page-title', '个人资料')

@section('settings-content')
<div class="account-profile">
    <form method="POST" action="{{ route('settings.avatar.update') }}" enctype="multipart/form-data"
          class="account-portrait" x-data="avatarUploader()" @submit="saving=true">
        @csrf
        <div class="account-avatar">
            <img x-show="previewUrl" :src="previewUrl" alt="新头像预览" x-cloak>
            @if ($user->avatar_path)
                <img x-show="!previewUrl" src="{{ Storage::disk('public')->url($user->avatar_path) }}"
                     alt="{{ $user->display_name }} 的头像">
            @else
                <span x-show="!previewUrl">{{ mb_substr($user->display_name, 0, 1) }}</span>
            @endif
        </div>
        <div>
            <p class="account-profile-name">个人头像</p>

            <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="hidden"
                   x-ref="fileInput" @change="onFileSelected">
            <div class="account-actions">
                <button type="button" class="account-link" @click="$refs.fileInput.click()">更换头像</button>
                <template x-if="fileSelected">
                    <div class="account-actions">
                        <button type="submit" class="account-button" :disabled="saving" x-text="saving ? '保存中…' : '保存头像'">保存头像</button>
                        <button type="button" class="account-link" @click="cancelFile">取消</button>
                    </div>
                </template>
            </div>
            <p class="form-hint" x-show="!fileSelected">支持 JPG、PNG 或 WebP 格式。</p>
            <p class="form-hint" role="status" x-show="fileSelected" x-text="selectedFileName" x-cloak></p>
            @error('avatar')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        </div>
    </form>
    <form method="POST" action="{{ route('settings.profile.update') }}" class="account-stack"
          x-data="nameChecker(@js(old('display_name', $user->display_name)), @js($user->display_name), @js(route('settings.profile.check-name')))"
          @submit="if (checking || saving || status === 'occupied') $event.preventDefault(); else saving=true">
        @csrf
        @method('PATCH')
        <div>
            <label for="display_name" class="form-label">显示名</label>
            <input type="text" name="display_name" id="display_name" value="{{ old('display_name', $user->display_name) }}"
                   x-model="name" @input.debounce.500ms="checkName()" maxlength="50" required autocomplete="nickname"
                   class="form-input" :aria-invalid="status === 'occupied' || {{ $errors->has('display_name') ? 'true' : 'false' }}"
                   aria-describedby="display-name-feedback">
            <div id="display-name-feedback" role="status">
                @error('display_name')<p class="form-error" x-show="status === 'idle' && !checking">{{ $message }}</p>@enderror
                <p class="form-hint" x-show="status === 'idle' && !checking">请使用唯一的显示名，供稿记录会显示该名称。</p>
                <p class="form-hint" x-show="checking" x-cloak>正在检查名称…</p>
                <p class="form-hint" x-show="status === 'available'" x-cloak>该名称可以使用。</p>
                <p class="form-error" x-show="status === 'occupied'" x-cloak>该名称已被使用，请换一个。</p>
            </div>
            <div class="account-actions" x-show="status === 'occupied' && suggestions.length" x-cloak>
                <template x-for="suggestion in suggestions" :key="suggestion">
                    <button type="button" class="account-link" @click="useSuggestion(suggestion)" x-text="suggestion"></button>
                </template>
            </div>
        </div>
        <div class="locked-mail">
            <span>邮箱 · 只读</span>
            <p>{{ $user->email }}</p>
        </div>
        <div class="account-actions">
            <button type="submit" class="account-button"
                    :disabled="saving || checking || status === 'occupied' || !name.trim() || name.trim() === original" x-text="saving ? '保存中…' : '保存修改'">保存修改</button>
            <button type="button" class="account-link" x-show="name !== original" @click="resetName" x-cloak>重置</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('avatarUploader', () => ({
        saving: false,
        previewUrl: null,
        fileSelected: false,
        selectedFileName: '',

        onFileSelected(event) {
            const file = event.target.files?.[0];

            if (! file) {
                return;
            }

            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }

            this.previewUrl = URL.createObjectURL(file);
            this.selectedFileName = file.name;
            this.fileSelected = true;
        },

        cancelFile() {
            if (this.previewUrl) {
                URL.revokeObjectURL(this.previewUrl);
            }

            this.previewUrl = null;
            this.fileSelected = false;
            this.selectedFileName = '';
            this.$refs.fileInput.value = '';
        }
    }));

    Alpine.data('nameChecker', (initialName, originalName, checkUrl) => ({
        saving: false,
        name: initialName,
        original: originalName,
        status: 'idle',
        checking: false,
        suggestions: [],
        requestSequence: 0,

        async checkName() {
            const trimmed = this.name.trim();
            const sequence = ++this.requestSequence;

            if (! trimmed || trimmed === this.original) {
                this.checking = false;
                this.status = 'idle';
                this.suggestions = [];
                return;
            }

            this.checking = true;
            this.status = 'idle';
            this.suggestions = [];

            try {
                const response = await fetch(
                    `${checkUrl}?name=${encodeURIComponent(trimmed)}`,
                    {
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                if (! response.ok) {
                    throw new Error('Name check failed');
                }

                const data = await response.json();

                if (sequence !== this.requestSequence) {
                    return;
                }

                this.checking = false;
                this.status = data.available
                    ? 'available'
                    : 'occupied';

                this.suggestions = data.available
                    ? []
                    : (data.suggestions || []);
            } catch (error) {
                if (sequence !== this.requestSequence) {
                    return;
                }

                this.checking = false;
                this.status = 'idle';
                this.suggestions = [];
            }
        },

        useSuggestion(suggestion) {
            this.name = suggestion;
            this.checkName();
        },

        resetName() {
            this.requestSequence++;
            this.name = this.original;
            this.checking = false;
            this.status = 'idle';
            this.suggestions = [];
        }
    }));
});
</script>
@endpush
