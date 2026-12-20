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
                'can_download_watermarked' => ['下载压缩图', '带水印版本'],
                'can_download_original' => ['下载原图', '无水印原文件'],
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
    <div class="member-page member-dashboard">
        <div class="member-shell">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-semibold">个人中心</h1>
                <a class="member-button member-button--quiet" href="{{ route('settings.index') }}">账号设置</a>
            </div>

            <section class="member-account" aria-labelledby="account-title">
                <div class="member-account-id">
                    @if ($user->avatar_path)
                        <img src="{{ Storage::disk('public')->url($user->avatar_path) }}"
                             alt="{{ $user->display_name }} 的头像"
                             class="member-avatar">
                    @else
                        <div class="member-avatar member-avatar--fallback" aria-hidden="true">
                            {{ mb_substr($user->display_name, 0, 1) }}
                        </div>
                    @endif

                    <div class="member-account-copy">
                        <p class="member-kicker">
                            <span class="member-dot" aria-hidden="true"></span>
                            账号状态 · {{ $statusLabel }}
                        </p>
                        <h2 id="account-title" class="member-title">{{ $user->display_name }}</h2>
                        <p class="member-email">{{ $user->email }}</p>

                        <div class="member-badges">
                            <x-badge tone="gray">{{ $user->role->label() }}</x-badge>
                            <x-status-badge :status="$user->status" />
                        </div>
                    </div>
                </div>

                <dl class="member-account-meta">
                    <div>
                        <dt>所属组别</dt>
                        <dd>{{ $groupName }}</dd>
                    </div>
                    <div>
                        <dt>上次登录</dt>
                        <dd>{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>账号激活</dt>
                        <dd>{{ $user->activated_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            @if ($statusValue === 'pending_email_verification')
                <section class="member-state member-state--email" aria-labelledby="state-title">
                    <p class="member-section-no">01 <span>待完成 / ACTION REQUIRED</span></p>
                    <h2 id="state-title" class="member-state-title">先验证邮箱，再继续使用</h2>

                    <div class="alert-info">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                        <span>请先验证邮箱：我们已向 <span class="font-medium">{{ $user->email }}</span> 发送了 6 位数字验证码。验证完成后回到此页即可查看下一步。</span>
                    </div>

                    <div class="member-state-actions">
                        <a href="{{ route('verification.notice') }}" class="member-button member-button--primary">
                            前往验证邮箱
                        </a>
                    </div>
                </section>
            @elseif ($statusValue === 'pending_activation')
                <section class="member-state member-state--activation" aria-labelledby="state-title">
                    <p class="member-section-no">01 <span>待完成 / ACTION REQUIRED</span></p>
                    <h2 id="state-title" class="member-state-title">连接校园网，完成激活</h2>

                    <div class="alert-warning">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                        <div>
                            <p class="font-medium">请连接校园网后登录以激活账号。</p>
                            <p class="mt-1 text-amber-800/80">激活只需在校园网环境登录官网一次。激活后可在任意网络环境使用媒体库。</p>
                        </div>
                    </div>

                    <div class="member-state-connection">
                        <span class="member-micro-label">连接方式</span>
                        <span id="network-status" class="member-connection text-ink-400" role="status" aria-live="polite">
                            <span class="h-2 w-2 rounded-full bg-ink-300" aria-hidden="true"></span>检测中...
                        </span>
                    </div>

                    <form id="recheck-form" method="POST" action="{{ url('/dashboard/recheck-activation') }}" data-auto-activate="{{ session('activation_probe_failed') ? '0' : '1' }}" class="member-recheck-form">
                        @csrf
                        <input type="hidden" name="intranet_proof" id="recheck-proof" value="">
                        <button type="submit" id="recheck-btn" class="member-button member-button--primary" disabled>检测中...</button>
                        <p id="recheck-message" class="hidden" role="status" aria-live="polite"></p>
                    </form>
                </section>
            @elseif ($statusValue === 'disabled')
                <section class="member-state member-state--disabled" aria-labelledby="state-title">
                    <p class="member-section-no">01 <span>账号受限 / RESTRICTED</span></p>
                    <h2 id="state-title" class="member-state-title">账号已被禁用</h2>

                    <div class="alert-error">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <span>账号已被禁用，无法使用媒体库。如有疑问，请联系系统管理员。</span>
                    </div>
                </section>
            @else
                <div class="account-panels">
                    <section class="member-panel" aria-labelledby="permissions-title">
                        <h2 id="permissions-title">账号权限</h2>
                        <p>{{ $permissionSource }} · 仅能编辑自己供稿的素材信息</p>
                        <ul class="account-rights">
                            @forelse ($abilities as [$label, $note])
                                <li><strong>{{ $label }}</strong><span>{{ $note }}</span></li>
                            @empty
                                <li>尚未开通媒体操作权限</li>
                            @endforelse
                        </ul>
                    </section>
                    <section class="member-panel" aria-labelledby="connection-title">
                        <h2 id="connection-title">连接信息</h2>
                        <dl class="account-connection">
                            <div>
                                <dt>连接方式</dt>
                                <dd id="network-status" class="member-connection" role="status">
                                    <span class="h-2 w-2 rounded-full bg-ink-300" aria-hidden="true"></span>检测中…
                                </dd>
                            </div>
                            <div><dt>服务地址</dt><dd>{{ request()->getHttpHost() }}</dd></div>
                            <div><dt>当前 IP</dt><dd>{{ request()->ip() }}</dd></div>
                            <div><dt>访问协议</dt><dd>{{ request()->isSecure() ? 'HTTPS' : 'HTTP' }}</dd></div>
                        </dl>
                    </section>
                </div>

                @if (! $isAdmin)
                    <section class="member-quota" aria-labelledby="quota-title">
                        <div class="member-quota-head">
                            <div>
                                <p class="member-section-no">03 <span>额度 / ALLOWANCE</span></p>
                                <h2 id="quota-title">下载额度</h2>
                            </div>
                            <p class="member-quota-caption">按账号权限实时计算</p>
                        </div>

                        @if ($downloadUnlimited)
                            <div class="member-quota-unlimited">
                                <span class="member-micro-label">状态</span>
                                <p>{{ $user->userGroup ? '不限额' : '按账号默认额度' }}</p>
                            </div>
                        @else
                            <dl class="member-quota-grid">
                                <div>
                                    <dt>今日已用</dt>
                                    <dd>{{ $downloadUsed }}<small>次</small></dd>
                                </div>
                                <div>
                                    <dt>每日总额</dt>
                                    <dd>{{ $downloadLimit }}<small>次</small></dd>
                                </div>
                                <div class="{{ $downloadRemaining === 0 ? 'is-empty' : '' }}">
                                    <dt>剩余</dt>
                                    <dd>{{ $downloadRemaining }}<small>次</small></dd>
                                </div>
                            </dl>
                            <div class="member-quota-bar" role="img" aria-label="今日下载额度已使用 {{ $downloadPercent }}%">
                                <span style="width: {{ $downloadPercent }}%"></span>
                            </div>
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
    const isCapsule = el.classList.contains('rounded-full');

    if (isCapsule) {
        el.classList.remove('text-ink-600', 'text-emerald-600', 'text-amber-600', 'border-ink-200', 'border-emerald-200', 'border-amber-200', 'bg-ink-100', 'bg-emerald-50', 'bg-amber-50');
        el.classList.add(
            isCampus ? 'text-emerald-600' : 'text-amber-600',
            isCampus ? 'border-emerald-200' : 'border-amber-200',
            isCampus ? 'bg-emerald-50' : 'bg-amber-50'
        );
    } else {
        el.classList.remove('text-ink-400', 'text-emerald-600', 'text-amber-600');
        el.classList.add(isCampus ? 'text-emerald-600' : 'text-amber-600');
    }

    const dot = el.querySelector('span');
    if (dot) {
        dot.className = 'h-2 w-2 rounded-full ' + (isCampus ? 'bg-emerald-500' : 'bg-amber-500');
    }

    const text = isCampus ? '直连服务器' : '中转连接服务器';
    for (const child of el.childNodes) {
        if (child.nodeType === Node.TEXT_NODE && child.textContent.trim()) {
            child.textContent = text;
            return;
        }
    }
}

function showMessage(el, text) {
    if (!el) return;
    el.textContent = text;
    el.classList.toggle('hidden', !text);
}

function renderUnavailableStatus(el) {
    if (!el) return;
    const dot = el.querySelector('span');
    if (dot) dot.className = 'h-2 w-2 rounded-full bg-ink-300';
    for (const child of el.childNodes) {
        if (child.nodeType === Node.TEXT_NODE && child.textContent.trim()) {
            child.textContent = '检测不可用';
            return;
        }
    }
}

async function initActivation(statusEl, formEl, btnEl, messageEl) {
    const proofInput = document.getElementById('recheck-proof');
    const challenge = document.querySelector('meta[name="intranet-challenge"]')?.content.trim() || '';
    let busy = false;
    let autoSubmitted = false;

    if (!/^[0-9a-f]{64}$/i.test(challenge)) {
        renderUnavailableStatus(statusEl);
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
            btnEl.textContent = '检测中...';
        }
        showMessage(messageEl, '');

        const proof = await getIntranetProof(challenge);
        busy = false;

        if (!proof) {
            if (proofInput) proofInput.value = '';
            renderConnectionType(statusEl, false);
            showMessage(messageEl, '未能连接内网检测服务。请确认已连接校园网，并允许浏览器访问本地网络后重试；仍有问题请联系管理员。');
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

    const isCampus = await probeIntranet();
    if (statusEl) {
        renderConnectionType(statusEl, isCampus);
    }
})();
</script>
@endpush
