@extends('layouts.auth')

@section('title', '找回密码 · VisionSY')
@section('heading', '找回密码')
@section('intro', '我们会把重置链接发到注册邮箱。实名管理账号请联系系统管理员重置密码。')

@section('content')
    <form method="POST" action="{{ route('password.email') }}" class="account-stack">
        @csrf
        <x-field name="email" label="邮箱" type="email" :value="old('email')" required autofocus autocomplete="email" />
        <button type="submit" class="account-button">发送重置链接</button>
    </form>
    <p class="auth-alt"><a href="{{ route('login') }}" class="account-link">返回登录</a></p>
@endsection
