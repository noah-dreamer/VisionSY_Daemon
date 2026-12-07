@extends('layouts.app')

@section('title', '请求过于频繁 · VisionSY')

@section('content')
    @php
        $detail = trim((string) ($exception->getMessage() ?? ''));
        $generic = $detail === ''
            || str_contains($detail, 'Too Many Attempts')
            || str_contains($detail, 'Too Many Requests');
        $dailyQuota = str_contains($detail, '每日下载限额');
    @endphp

    <section class="flex flex-1 items-center justify-center px-4 py-16 sm:py-24">
        <div class="w-full max-w-xl overflow-hidden rounded-3xl border border-ink-200/70 bg-white shadow-card">
            <div class="p-7 sm:p-10">
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600" aria-hidden="true">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m5-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <h1 class="mt-6 text-2xl font-semibold tracking-tight text-ink-900 sm:text-3xl">{{ $dailyQuota ? '今日下载次数已用完' : '请求太频繁了' }}</h1>
                <p class="mt-3 text-sm leading-7 text-ink-500">{{ $dailyQuota ? '可以在次日重新尝试，或联系管理员调整限额。' : '请稍等片刻再继续。你可以先返回媒体库，稍后重新尝试。' }}</p>
                @if (! $generic)
                    <p class="mt-5 rounded-2xl border border-ink-100 bg-ink-50 px-4 py-3 text-sm leading-6 text-ink-700">{{ $detail }}</p>
                @endif
                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ route('media.index') }}" class="inline-flex items-center rounded-xl bg-ink-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-ink-800">返回媒体库</a>
                    <span class="text-xs text-ink-400">{{ $dailyQuota ? '限额每日重新计算' : '稍后刷新本页即可重试' }}</span>
                </div>
            </div>
        </div>
    </section>
@endsection
