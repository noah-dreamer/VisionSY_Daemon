@extends('layouts.auth')

@section('title', '验证邮箱 · VisionSY')
@section('heading', '验证邮箱')
@section('intro')
    @if ($mailConfigured ?? true)
        请查看 <strong>{{ auth()->user()->email }}</strong> 的收件箱。验证码在 10 分钟内有效。
    @else
        邮件服务尚未配置，暂时无法投递验证码。请联系管理员配置发信服务，然后重新发送验证码。
    @endif
@endsection

@section('content')
    <div x-data="verifyCodeInput({{ (int) ($resendAvailableIn ?? 0) }})">
        <form method="POST" action="{{ route('verification.verify-code') }}" class="account-stack">
            @csrf
            <div>
                <label for="code" class="form-label">6 位数字验证码</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                       pattern="\d{6}" maxlength="6" required autofocus placeholder="······"
                       x-model="code" @input="code = code.replace(/\D/g, '').slice(0, 6)"
                       class="form-input auth-code" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                @error('code')<p class="form-error" id="code-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="account-button" :disabled="code.length !== 6">验证并继续</button>
        </form>
        <div class="auth-options">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="account-link" :disabled="cooldown > 0">
                    <span x-show="cooldown === 0">重新发送验证码</span>
                    <span x-show="cooldown > 0" x-cloak x-text="cooldown + ' 秒后可重新发送'"></span>
                </button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="account-link">退出登录</button>
            </form>
        </div>
        <p class="account-note">收不到邮件？请核对邮箱地址并检查垃圾邮件文件夹。</p>
    </div>
@endsection
