@extends('layouts.app')

@section('title', '个人中心 · VisionSY')

@push('head')
    <meta name="intranet-probe-url" content="{{ $intranetProbeUrl }}">
    <meta name="intranet-challenge" content="{{ $intranetChallenge ?? '' }}">
@endpush

@php
    $statusValue = $user->status->value;
    $statusLabels = [
        'active' => '已激活',
        'pending_activation' => '待激活',
        'pending_email_verification' => '待验证邮箱',
        'disabled' => '已禁用',
    ];
    $statusLabel = $statusLabels[$statusValue] ?? $statusValue;

    $isAdmin = $user->isSystemAdmin();
    $group = $user->userGroup;
    $groupName = $group?->name ?? '未分组';
    $permissionSource = $isAdmin
        ? '系统管理员权限'
        : ($group ? '所属组别权限' : '基础账号权限');

    $abilities = [];

    if ($statusValue === 'active') {
        if ($isAdmin) {
            $abilities = [
                ['浏览与检索', '全部可见图库'],
                ['高清预览与下载', '不受限额'],
                ['上传与投稿', '向图库提交素材'],
                ['管理素材', '归档、恢复与删除'],
            ];
        } elseif ($group) {
            $abilityFlags = [
                'can_browse' => ['浏览与检索', '访问可见图库与素材'],
                'can_preview' => ['高清预览', '查看大图预览'],
                'can_download_watermarked' => ['下载水印图', '带水印版本'],
                'can_download_original' => ['下载原文件', '无水印版本'],
                'can_upload' => ['上传投稿', '向图库提交素材'],
                'can_manage_media' => ['管理素材', '归档、恢复与删除'],
            ];

            foreach ($abilityFlags as $flag => [$label, $note]) {
                if ($group->{$flag}) {
                    $abilities[] = [$label, $note];
                }
            }
        } else {
            $abilities[] = ['浏览与检索', '媒体库公开列表'];

            if ($user->can('create', \App\Models\MediaResource::class)) {
                $abilities[] = ['上传投稿', '按账号默认权限'];
            }

            $abilities[] = ['预览与下载', '按账号默认权限，在素材页实时显示'];
        }
    }

    $downloadUnlimited = $downloadUnlimited ?? false;
    $downloadLimit = $downloadLimit ?? 0;
    $downloadRemaining = $downloadRemaining ?? 0;
    $downloadUsed = max(0, $downloadLimit - $downloadRemaining);
    $downloadPercent = $downloadLimit > 0
        ? min(100, (int) round(($downloadUsed / $downloadLimit) * 100))
        : 0;
@endphp

@section('content')
<div class="member-page account-overview">
    <header class="account-id">
        @if ($user->avatar_path)
            <img src="{{ Storage::disk('public')->url($user->avatar_path) }}" alt="" class="account-avatar">
        @else
            <span class="account-avatar" aria-hidden="true">{{ mb_substr($user->display_name, 0, 1) }}</span>
        @endif
        <div>
            <h1 class="account-title">{{ $user->display_name }}</h1>
            <p class="account-note">{{ $user->email }}</p>
        </div>
        <a class="account-button account-outline" href="{{ route('settings.index') }}">账号设置</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="account-link">退出登录</button></form>
    </header>

    @if ($statusValue !== 'active')
        <section class="account-state" aria-labelledby="state-title">
            @if ($statusValue === 'pending_email_verification')
                <h2 id="state-title">请先验证邮箱</h2>
                <p class="account-note">输入邮件中的 6 位验证码，验证后连接校园网激活账号。</p>
                <a href="{{ route('verification.notice') }}" class="account-button">前往验证邮箱</a>
            @elseif ($statusValue === 'pending_activation')
                <h2 id="state-title">连接校园网，完成激活</h2>
                <p class="account-note">首次激活需要连接校园网。激活后可以在校外使用媒体库。</p>
                <p class="account-network">连接方式 <span id="network-status" role="status">检测中…</span></p>
                <form id="recheck-form" method="POST" action="{{ route('dashboard.recheck') }}"
                      data-auto-activate="{{ session('activation_probe_failed') ? '0' : '1' }}">
                    @csrf
                    <input type="hidden" name="intranet_proof" id="recheck-proof" value="">
                    <button type="submit" id="recheck-btn" class="account-button" disabled>检测中…</button>
                    <p id="recheck-message" class="account-note hidden" role="status"></p>
                    @error('intranet_proof')<p class="form-error" role="alert">{{ $message }}</p>@enderror
                </form>
            @elseif ($statusValue === 'disabled')
                <h2 id="state-title">账号已被禁用</h2>
                <p class="account-note">暂时无法使用媒体库。如有疑问，请联系系统管理员。</p>
            @endif
        </section>
    @endif

    <div class="account-columns">
        <section aria-labelledby="account-title">
            <h2 id="account-title">账号信息</h2>
            <dl class="account-facts">
                <div><dt>账号状态</dt><dd>{{ $statusLabel }}</dd></div>
                <div><dt>角色</dt><dd>{{ $user->role->label() }}</dd></div>
                <div><dt>所属组别</dt><dd>{{ $groupName }}</dd></div>
                <div><dt>上次登录</dt><dd>{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
                <div><dt>激活时间</dt><dd>{{ $user->activated_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
            </dl>
        </section>

        @if ($statusValue === 'active')
            <section aria-labelledby="permissions-title">
                <h2 id="permissions-title">账号权限</h2>
                <dl class="account-facts">
                    @foreach ($abilities as [$label, $note])
                        <div><dt>{{ $label }}</dt><dd>{{ $note }}</dd></div>
                    @endforeach
                </dl>
                @cannot('create', App\Models\MediaResource::class)
                    <p class="account-note">当前账号未开通投稿。如需投稿，请联系学校宣传部或素材库管理员。</p>
                @endcannot
                @if (empty($abilities))
                    <p class="account-note">所在用户组尚未开通媒体操作权限。</p>
                @else
                    <p class="account-note">{{ $permissionSource }} · 仅能编辑自己供稿的素材信息</p>
                @endif
            </section>
            <section @class(['account-connection-wide' => $isAdmin]) aria-labelledby="connection-title">
                <details class="connection-details">
                    <summary id="connection-title">连接信息 <span id="network-status" role="status">检测中…</span></summary>
                    <dl class="account-facts">
                    <div><dt>服务地址</dt><dd>{{ request()->getHttpHost() }}</dd></div>
                    <div><dt>当前 IP</dt><dd>{{ request()->ip() }}</dd></div>
                    <div><dt>访问协议</dt><dd>{{ request()->isSecure() ? 'HTTPS' : 'HTTP' }}</dd></div>
                    </dl>
                </details>
            </section>
            @if (! $isAdmin)
                <section aria-labelledby="quota-title">
                    <h2 id="quota-title">下载额度</h2>
                    @if ($downloadUnlimited)
                        <p class="account-note">每日不限次数</p>
                    @else
                        <p class="account-quota">今日剩余 <strong>{{ $downloadRemaining }}</strong> 次</p>
                        <progress aria-label="今日已用下载额度" value="{{ $downloadPercent }}" max="100"></progress>
                        <p class="account-note">今日已用 {{ $downloadUsed }} 次，每日总额 {{ $downloadLimit }} 次。</p>
                    @endif
                </section>
            @endif
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script type="module">
import { probeIntranet, getIntranetProof } from '{{ Vite::asset('resources/js/intranet-probe.js') }}';

function renderConnectionType(el, isCampus) {
    el.textContent = isCampus ? '直连服务器' : '中转连接服务器';
}

function showMessage(el, text) {
    if (!el) return;
    el.textContent = text;
    el.classList.toggle('hidden', !text);
}

async function initActivation(statusEl, formEl, btnEl, messageEl) {
    const proofInput = document.getElementById('recheck-proof');
    const challenge = document.querySelector('meta[name="intranet-challenge"]')?.content.trim() || '';
    let busy = false;
    let autoSubmitted = false;

    if (!/^[0-9a-f]{64}$/i.test(challenge)) {
        statusEl.textContent = '检测不可用';
        showMessage(messageEl, '激活配置缺失或无效，暂时无法完成激活，请联系系统管理员。');
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = '无法自动激活';
        }
        return;
    }

    const runCheck = async (userInitiated) => {
        if (busy) return;
        busy = true;

        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = '检测中…';
        }
        showMessage(messageEl, '');

        const proof = await getIntranetProof(challenge);
        busy = false;

        if (!proof) {
            if (proofInput) proofInput.value = '';
            renderConnectionType(statusEl, false);
            showMessage(messageEl, '无法连接内网检测服务。请确认已连接校园网，允许浏览器访问本地网络后重试。');
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = '重新检测当前网络';
            }
            return;
        }

        renderConnectionType(statusEl, true);
        if (btnEl) {
            btnEl.disabled = false;
            btnEl.textContent = '重新检测当前网络';
        }

        if (userInitiated || (formEl.dataset.autoActivate === '1' && !autoSubmitted)) {
            autoSubmitted = true;
            if (proofInput) proofInput.value = proof;
            formEl.submit();
        } else if (proofInput) {
            proofInput.value = proof;
        }
    };

    formEl.addEventListener('submit', (event) => {
        event.preventDefault();
        runCheck(true);
    });

    await runCheck(false);
}

(async () => {
    const statusEl = document.getElementById('network-status');
    const formEl = document.getElementById('recheck-form');

    if (formEl) {
        await initActivation(
            statusEl,
            formEl,
            document.getElementById('recheck-btn'),
            document.getElementById('recheck-message')
        );
        return;
    }

    if (statusEl) renderConnectionType(statusEl, await probeIntranet());
})();
</script>
@endpush
