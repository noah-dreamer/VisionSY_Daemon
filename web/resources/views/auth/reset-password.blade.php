@extends('layouts.auth')

@section('title', '重置密码 · VisionSY')
@section('heading', '设置新密码')

@section('content')
    <form method="POST" action="{{ route('password.update') }}" class="account-stack">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @error('token')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        <x-field name="email" label="邮箱" type="email" :value="old('email', $email)" required autofocus autocomplete="username" />
        <x-field name="password" label="新密码" type="password" placeholder="至少 8 位" required autocomplete="new-password" />
        <x-field name="password_confirmation" label="确认新密码" type="password" required autocomplete="new-password" />
        <button type="submit" class="account-button">重置密码</button>
    </form>
    <p class="auth-alt"><a href="{{ route('password.request') }}" class="account-link">重新获取重置链接</a></p>
@endsection
