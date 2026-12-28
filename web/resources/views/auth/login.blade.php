@extends('layouts.auth')

@section('title', '登录 · VisionSY')
@section('heading', '登录')
@section('intro', '账号待激活？请连接校园网后登录。')

@section('content')
    <form method="POST" action="{{ route('login') }}" class="account-stack"
          x-data="{ solved: {{ config('visionsy.captcha.enabled') ? 'false' : 'true' }} }"
          x-on:claw:verified.window="solved = true">
        @csrf
        @if(request()->integer('media_id') > 0)
            <input type="hidden" name="media_id" value="{{ request()->integer('media_id') }}">
            <input type="hidden" name="return_to" value="{{ \App\Support\LibraryNavigation::returnUrl(request('return_to')) }}">
            <input type="hidden" name="intent" value="{{ request('intent') === 'download' ? 'download' : 'preview' }}">
        @endif
        <x-field name="email" label="邮箱" type="email" :value="old('email')"
                 required autofocus autocomplete="username" />
        <x-field name="password" label="密码" type="password" required autocomplete="current-password">
            <x-slot:action>
                <a href="{{ route('password.request') }}" class="account-link">忘记密码？</a>
            </x-slot:action>
        </x-field>

        @if (config('visionsy.captcha.enabled'))
            <div>
                <div id="claw-captcha-root"></div>
                <input type="hidden" name="captcha_token" id="captcha_token" value="">
                @error('captcha')<p class="form-error" role="alert">{{ $message }}</p>@enderror
            </div>
            @vite('resources/js/claw-captcha.jsx')
        @endif

        <label class="auth-remember">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            记住我
        </label>
        <button type="submit" class="account-button" :disabled="!solved">登录</button>
    </form>
    <p class="auth-alt">还没有账号？ <a href="{{ route('register') }}" class="account-link">注册账号</a></p>
@endsection
