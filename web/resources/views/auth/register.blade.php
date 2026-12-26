@extends('layouts.auth')

@section('title', '注册 · VisionSY')
@section('heading', '注册账号')
@section('intro', '注册后请验证邮箱，再连接校园网完成激活。')

@section('content')
    <form method="POST" action="{{ route('register') }}" class="account-stack">
        @csrf
        <x-field name="display_name" label="显示名" :value="old('display_name')" autocomplete="nickname"
                 required autofocus :maxlength="50" />
        <x-field name="email" label="邮箱" type="email" :value="old('email')" required autocomplete="username" />
        <x-field name="password" label="密码" type="password" placeholder="至少 8 位" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="确认密码" type="password" required autocomplete="new-password" />
        <button type="submit" class="account-button">创建账号</button>
    </form>
    <p class="auth-alt">已有账号？ <a href="{{ route('login') }}" class="account-link">登录</a></p>
@endsection
