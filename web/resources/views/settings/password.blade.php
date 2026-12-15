@extends('layouts.settings')

@section('title', '修改密码 · VisionSY')

@section('page-title', '修改密码')

@section('settings-content')
<div class="member-password-grid">
    {{-- 修改密码表单 --}}
    <section class="member-password-panel" aria-labelledby="password-form-title">
        <div class="member-settings-section-head">
            <div>
                <h2 id="password-form-title" class="member-settings-section-title">修改密码</h2>
                <p class="member-settings-section-copy">更新后请在下次登录时使用新密码。</p>
            </div>
        </div>

        <form
            method="POST"
            action="{{ route('settings.password.update') }}"
            class="member-password-form"
        >
            @csrf
            @method('PUT')

            <x-field
                name="current_password"
                label="当前密码"
                type="password"
                required
                autocomplete="current-password"
            />

            <x-field
                name="password"
                label="新密码"
                type="password"
                required
                autocomplete="new-password"
            />

            <x-field
                name="password_confirmation"
                label="确认新密码"
                type="password"
                required
                autocomplete="new-password"
            />

            <div class="member-form-actions member-form-actions--start">
                <button type="submit" class="member-button member-button--primary">
                    更新密码
                </button>
            </div>
        </form>
    </section>

    {{-- 安全提示 --}}
    <aside class="member-safety-panel" aria-labelledby="password-safety-title">
        <div class="member-safety-head">
            <span class="member-safety-mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none">
                    <path d="M24 6 39 12v11c0 9.2-6.1 15.8-15 19-8.9-3.2-15-9.8-15-19V12L24 6Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                    <path d="m17.5 24.5 4.5 4.5 8.5-10" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <h2 id="password-safety-title">安全提示</h2>
        </div>

        <ul class="member-safety-list">
            <li>
                <span class="member-safety-check" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
                </span>
                <span>使用至少 8 位字符，混合大小写字母、数字和符号</span>
            </li>

            <li>
                <span class="member-safety-check" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
                </span>
                <span>避免使用与个人信息相关的密码（生日、姓名拼音等）</span>
            </li>

            <li>
                <span class="member-safety-check" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
                </span>
                <span>不要与其他网站共用同一密码</span>
            </li>

            <li>
                <span class="member-safety-check" aria-hidden="true">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
                </span>
                <span>定期更换密码有助于保护账户安全</span>
            </li>
        </ul>
    </aside>
</div>
@endsection
