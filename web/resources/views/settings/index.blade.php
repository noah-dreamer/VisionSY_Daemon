@extends('layouts.settings')

@section('title', '个人资料 · VisionSY')
@section('page-title', '个人资料')

@section('settings-content')
<div class="member-settings-stack" x-data="avatarUploader()">
    {{-- 账户身份与头像操作 --}}
    <section class="member-profile-hero" aria-labelledby="profile-identity-title">
        <div class="member-profile-main">
            {{-- 头像只负责展示，不响应点击 --}}
            <div class="member-avatar member-avatar--settings">
                <img
                    x-show="previewUrl"
                    :src="previewUrl"
                    alt="新头像预览"
                    class="member-avatar-img"
                    x-cloak
                >

                @if ($user->avatar_path)
                    <img
                        x-show="!previewUrl"
                        src="{{ Storage::disk('public')->url($user->avatar_path) }}"
                        alt="{{ $user->display_name }} 的头像"
                        class="member-avatar-img"
                    >
                @else
                    <div
                        x-show="!previewUrl"
                        class="member-avatar-fallback"
                        aria-hidden="true"
                    >
                        {{ mb_substr($user->display_name, 0, 1) }}
                    </div>
                @endif
            </div>

            <div class="member-profile-copy">
                <p class="member-kicker"><span class="member-dot" aria-hidden="true"></span>账号身份</p>
                <h2 id="profile-identity-title" class="member-profile-name">
                    {{ $user->display_name }}
                </h2>

                <p class="member-profile-email">
                    {{ $user->email }}
                </p>

                <div class="member-badges">
                    <span class="member-role-chip">{{ $user->role->label() }}</span>
                </div>

                <p
                    x-show="fileSelected"
                    x-cloak
                    class="member-file-picked"
                >
                    已选择：
                    <span x-text="selectedFileName"></span>
                </p>
            </div>
        </div>

        {{-- 头像操作与格式说明 --}}
        <form
            method="POST"
            action="{{ route('settings.avatar.update') }}"
            enctype="multipart/form-data"
            class="member-avatar-form"
        >
            @csrf

            <input
                type="file"
                name="avatar"
                accept="image/jpeg,image/png,image/webp"
                class="hidden"
                x-ref="fileInput"
                @change="onFileSelected"
            >

            <div class="member-avatar-actions">
                <button
                    type="button"
                    class="member-button member-button--quiet"
                    @click="$refs.fileInput.click()"
                >
                    <svg
                        class="member-button-icon"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z"
                        />
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0Z"
                        />
                    </svg>
                    选择新头像
                </button>

                <template x-if="fileSelected">
                    <div class="member-avatar-save">
                        <button type="submit" class="member-button member-button--primary">
                            保存头像
                        </button>

                        <button
                            type="button"
                            class="member-button member-button--quiet"
                            @click="cancelFile"
                        >
                            取消
                        </button>
                    </div>
                </template>
            </div>

            <p class="member-form-note member-avatar-note">
                支持 JPG、PNG、WebP 图片格式。
            </p>

            @error('avatar')
                <p class="form-error member-inline-error" role="alert">
                    {{ $message }}
                </p>
            @enderror
        </form>
    </section>

    {{-- 显示名称 --}}
    @php
        $displayNameHasError = $errors->has('display_name');
    @endphp

    <section
        class="member-settings-section"
        aria-labelledby="display-name-title"
        x-data="nameChecker(
            @js(old('display_name', $user->display_name)),
            @js($user->display_name),
            @js(route('settings.profile.check-name'))
        )"
    >
        <div class="member-settings-section-head">
            <div>
                <h3 id="display-name-title" class="member-settings-section-title">
                    修改显示名称
                </h3>

                <p class="member-settings-section-copy">
                    该名称会显示在系统导航、审计记录和素材操作信息中，并且必须保持唯一。
                </p>
            </div>
        </div>

        <form
            method="POST"
            action="{{ route('settings.profile.update') }}"
            class="member-name-form"
            @submit="if (checking || status === 'occupied') $event.preventDefault()"
        >
            @csrf
            @method('PATCH')

            <div class="member-name-row">
                <div class="member-name-field">
                    <label for="display_name" class="form-label">
                        显示名
                    </label>

                    <div class="member-input-wrap">
                        <input
                            type="text"
                            name="display_name"
                            id="display_name"
                            value="{{ old('display_name', $user->display_name) }}"
                            x-model="name"
                            @input.debounce.500ms="checkName()"
                            maxlength="50"
                            required
                            autocomplete="off"
                            class="form-input member-name-input {{ $displayNameHasError ? 'border-red-300 bg-red-50/30 focus:border-red-500 focus:ring-red-500/20' : '' }}"
                            :class="statusClass()"
                            @if ($displayNameHasError)
                                aria-invalid="true"
                                aria-describedby="display-name-error"
                            @endif
                        >

                        <div class="member-input-status" aria-hidden="true">
                            <svg
                                x-show="checking"
                                class="member-spinner"
                                fill="none"
                                viewBox="0 0 24 24"
                                x-cloak
                            >
                                <circle
                                    class="opacity-25"
                                    cx="12"
                                    cy="12"
                                    r="10"
                                    stroke="currentColor"
                                    stroke-width="4"
                                />
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"
                                />
                            </svg>

                            <svg
                                x-show="!checking && status === 'available'"
                                class="member-status-icon is-ok"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2.2"
                                aria-hidden="true"
                                x-cloak
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="m4.5 12.75 6 6 9-13.5"
                                />
                            </svg>

                            <svg
                                x-show="!checking && status === 'occupied'"
                                class="member-status-icon is-bad"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2.2"
                                aria-hidden="true"
                                x-cloak
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18 18 6M6 6l12 12"
                                />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="member-name-actions">
                    <button
                        type="button"
                        class="member-button member-button--quiet member-button--small"
                        x-show="name !== original"
                        @click="resetName"
                        x-cloak
                    >
                        重置
                    </button>

                    <button
                        type="submit"
                        class="member-button member-button--primary member-button--small"
                        :disabled="
                            checking
                            || status === 'occupied'
                            || name.trim() === ''
                            || name === original
                        "
                    >
                        保存名称
                    </button>
                </div>
            </div>

            @error('display_name')
                <p id="display-name-error" class="form-error member-inline-error" role="alert">
                    {{ $message }}
                </p>
            @enderror

            <p
                x-show="!checking && status === 'available'"
                class="member-field-state is-ok"
                x-cloak
            >
                该名称可以使用。
            </p>

            <p
                x-show="!checking && status === 'occupied'"
                class="member-field-state is-bad"
                x-cloak
            >
                该名称已被使用，请选择其他名称。
            </p>

            <div
                x-show="!checking && status === 'occupied' && suggestions.length > 0"
                x-cloak
                class="member-suggestions"
            >
                <p class="member-suggestions-label">
                    可用名称建议：
                </p>

                <div class="member-suggestion-list">
                    <template
                        x-for="suggestion in suggestions"
                        :key="suggestion"
                    >
                        <button
                            type="button"
                            class="member-suggestion"
                            @click="useSuggestion(suggestion)"
                            x-text="suggestion"
                        ></button>
                    </template>
                </div>
            </div>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('avatarUploader', () => ({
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
        },

        statusClass() {
            if (this.checking) {
                return '';
            }

            if (this.status === 'available') {
                return 'border-emerald-400 focus:border-emerald-500 focus:ring-emerald-500/20';
            }

            if (this.status === 'occupied') {
                return 'border-red-400 bg-red-50/30 focus:border-red-500 focus:ring-red-500/20';
            }

            return '';
        }
    }));
});
</script>
@endpush
