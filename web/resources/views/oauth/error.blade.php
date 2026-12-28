@extends('layouts.auth')

@section('title', '授权失败 · VisionSY')
@section('heading', '无法完成授权')
@section('intro')
    {{ $message }}
@endsection

@section('content')
    <div class="account-stack">
        <a href="{{ route('dashboard') }}" class="account-button">返回个人中心</a>
    </div>
@endsection
