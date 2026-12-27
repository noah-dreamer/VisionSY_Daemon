@extends('layouts.settings')

@section('title', '修改密码 · VisionSY')
@section('page-title', '修改密码')

@section('settings-content')
<form method="POST" action="{{ route('settings.password.update') }}" class="account-stack account-password" x-data="{saving:false}" @submit="saving=true">
    @csrf
    @method('PUT')
    <x-field name="current_password" label="当前密码" type="password" required autocomplete="current-password" />
    <x-field name="password" label="新密码" type="password" required autocomplete="new-password"
             hint="至少 8 位，建议混合使用字母、数字和符号。" />
    <x-field name="password_confirmation" label="确认新密码" type="password" required autocomplete="new-password" />
    <div><button type="submit" class="account-button" :disabled="saving" x-text="saving ? '更新中…' : '更新密码'">更新密码</button></div>
</form>
@endsection
