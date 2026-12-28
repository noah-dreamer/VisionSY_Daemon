@php
    $detail = trim((string) ($exception->getMessage() ?? ''));
    $generic = $detail === '' || str_contains($detail, 'Too Many Attempts') || str_contains($detail, 'Too Many Requests');
    $dailyQuota = str_contains($detail, '每日下载限额');
@endphp
@include('errors.status', [
    'heading' => $dailyQuota ? '今日下载次数已用完' : '请求过于频繁',
    'description' => ($generic ? '' : $detail).' '.($dailyQuota ? '请明天再试，或联系管理员调整限额。' : '请稍后再试。'),
])
