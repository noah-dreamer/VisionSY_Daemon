@extends('layouts.app')

@section('title', $heading.' · VisionSY')

@section('content')
    <section class="member-page account-error">
        <h1 class="account-title">{{ $heading }}</h1>
        <p class="account-note">{{ $description }}</p>
        <div class="account-actions">
            <a class="account-button" href="{{ route('media.index') }}">返回媒体库</a>
            <a class="account-link" href="{{ route('home') }}">返回首页</a>
        </div>
    </section>
@endsection
