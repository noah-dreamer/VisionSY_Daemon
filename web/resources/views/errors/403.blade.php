@php
    $message = $exception->getMessage();
@endphp
@include('errors.status', [
    'heading' => '无法访问',
    'description' => str_starts_with($message, '所在用户组') || str_starts_with($message, '直连令牌')
        ? $message : '当前账号无权执行此操作。如需开通权限，请联系管理员。',
])
