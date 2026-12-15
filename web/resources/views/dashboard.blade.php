@extends('layouts.app')

@section('title', '开始使用 · VisionSY')

@push('head')
    <meta name="intranet-probe-url" content="{{ $intranetProbeUrl }}">
    <meta name="intranet-challenge" content="{{ $intranetChallenge ?? '' }}">
@endpush

@php
    $statusValue = $user->status->value;

    $isAdmin = $user->isSystemAdmin();
    $group = $user->userGroup;
    $groupName = $group?->name ?? '未分组';
    $permissionSource = $isAdmin
        ? '系统管理员权限'
        : ($group ? '所属组别权限' : '未分配用户组');

    $abilities = [];
    $downloadAbilities = [];

    if ($statusValue === 'active') {
        if ($isAdmin) {
            $abilities = [
                ['浏览与检索', '全部可见图库'],
                ['高清预览与下载', '不受限额'],
                ['上传与投稿', '向图库提交素材'],
                ['管理素材', '编辑、归档、删除'],
            ];
            $downloadAbilities = ['高清预览与下载'];
        } elseif ($group) {
            $abilityFlags = [
                'can_browse' => ['浏览与检索', '访问可见图库与素材'],
                'can_preview' => ['高清预览', '查看大图预览'],
                'can_download_watermarked' => ['下载压缩图', '带水印版本'],
                'can_download_original' => ['下载原图', '无水印原文件'],
                'can_upload' => ['上传投稿', '向图库提交素材'],
                'can_manage_media' => ['管理素材', '编辑与归档'],
            ];

            foreach ($abilityFlags as $flag => [$label, $note]) {
                if ($group->{$flag}) {
                    $abilities[] = [$label, $note];

                    if ($flag === 'can_download_watermarked' || $flag === 'can_download_original') {
                        $downloadAbilities[] = $label;
                    }
                }
            }
        }
        // 未分组账号不推测任何组权限。
    }

    $downloadUnlimited = $downloadUnlimited ?? false;
    $downloadLimit = $downloadLimit ?? 0;
    $downloadRemaining = $downloadRemaining ?? 0;
    $downloadUsed = max(0, $downloadLimit - $downloadRemaining);
    $downloadPercent = $downloadLimit > 0
        ? min(100, (int) round(($downloadUsed / $downloadLimit) * 100))
        : 0;

    $canDownload = $isAdmin
        || ($group !== null && ($group->can_download_watermarked || $group->can_download_original));

    if ($isAdmin) {
        $heroEyebrow = '管理工作台';
        $heroTitle = '浏览与上传素材';
    } elseif (! $group) {
        $heroEyebrow = '媒体库';
        $heroTitle = '查看图库素材';
    } elseif (! $canDownload) {
        $heroEyebrow = '媒体库';
        $heroTitle = '浏览图库素材';
    } elseif ($downloadUnlimited) {
        $heroEyebrow = '今日下载';
        $heroTitle = '今日下载不限额';
    } elseif ($downloadLimit > 0) {
        $heroEyebrow = '今日下载';
        $heroTitle = '今日剩余 '.$downloadRemaining.' 次下载';
    } else {
        $heroEyebrow = '今日下载';
        $heroTitle = '进入图库下载素材';
    }

    $identityTag = $isAdmin ? '管理员' : ($group ? '组成员' : '未分组');
    $canUpload = $statusValue === 'active' && $user->can('create', \App\Models\MediaResource::class);

    $quotaRadius = 48;
    $quotaCircumference = round(2 * M_PI * $quotaRadius, 2);
    $quotaRatio = $downloadLimit > 0
        ? min(1, max(0, $downloadUsed / $downloadLimit))
        : 0;
    $quotaOffset = round($quotaCircumference * (1 - $quotaRatio), 2);
@endphp

@section('content')
    <div class="member-page member-dashboard">
        <div class="member-shell">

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
                        <h1 id="account-title" class="member-title">{{ $user->display_name }}</h1>
                        <p class="member-email">{{ $user->email }}</p>

                        <div class="member-badges">
                            <x-badge tone="gray">{{ $user->role->label() }}</x-badge>
                            <x-status-badge :status="$user->status" />
                        </div>
                    </div>
                </div>

                @if ($statusValue !== 'active')
                    <details class="member-account-more">
                        <summary>账号信息</summary>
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
                    </details>
                @endif
            </section>

            @if ($statusValue === 'pending_email_verification')
                <section class="member-state member-state--email" aria-labelledby="state-title">
                    <div class="member-state-head">
                        <div class="member-state-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48" fill="none">
                                <rect x="7" y="11" width="34" height="26" rx="6" stroke="currentColor" stroke-width="2.2"/>
                                <path d="m10 16 14 11 14-11" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="38" cy="12" r="4" fill="currentColor"/>
                            </svg>
                        </div>
                        <div>
                            <p class="member-kicker"><span class="member-dot" aria-hidden="true"></span>完成邮箱验证</p>
                            <h2 id="state-title" class="member-state-title">先验证邮箱，再继续使用</h2>
                        </div>
                    </div>

                    <div class="alert-info">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
                        <span>请先验证邮箱：我们已向 <span class="font-medium">{{ $user->email }}</span> 发送了 6 位数字验证码。验证完成后回到此页即可查看下一步。</span>
                    </div>

                    <div class="member-state-actions">
                        <a href="{{ route('verification.notice') }}" class="member-button member-button--primary">
                            前往验证邮箱
                            <svg class="member-button-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                        </a>
                    </div>
                </section>
            @elseif ($statusValue === 'pending_activation')
                <section class="member-state member-state--activation" aria-labelledby="state-title">
                    <div class="member-state-head">
                        <div class="member-state-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48" fill="none">
                                <path d="M24 7v18" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                                <path d="m17 31 7 7 7-7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M11 15a17 17 0 1 0 26 0" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div>
                            <p class="member-kicker"><span class="member-dot" aria-hidden="true"></span>在校园网内完成</p>
                            <h2 id="state-title" class="member-state-title">连接校园网，完成激活</h2>
                        </div>
                    </div>

                    <div class="alert-warning">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
                        <div>
                            <p class="font-medium">请连接校园网后登录以激活账号。</p>
                            <p class="mt-1 text-amber-800/80">激活只需在校园网环境登录官网一次。激活后可在任意网络环境使用媒体库。</p>
                        </div>
                    </div>

                    <div class="member-state-connection">
                        <span class="member-micro-label">当前网络</span>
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
                    <div class="member-state-head">
                        <div class="member-state-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48" fill="none">
                                <circle cx="24" cy="24" r="17" stroke="currentColor" stroke-width="2.4"/>
                                <path d="m12 12 24 24" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div>
                            <p class="member-kicker"><span class="member-dot" aria-hidden="true"></span>使用受限</p>
                            <h2 id="state-title" class="member-state-title">账号已被禁用</h2>
                        </div>
                    </div>

                    <div class="alert-error">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <span>账号已被禁用，无法使用媒体库。如有疑问，请联系系统管理员。</span>
                    </div>
                </section>
            @else
                <div class="member-workbench {{ $isAdmin ? 'is-solo' : '' }}">
                    <section class="member-panel member-next member-hero" aria-labelledby="next-step-title">
                        <div class="member-hero-copy">
                            <p class="member-hero-status">
                                <span class="member-dot" aria-hidden="true"></span>
                                {{ $heroEyebrow }}
                            </p>
                            <h2 id="next-step-title" class="member-next-title">{{ $heroTitle }}</h2>

                            <div class="member-next-actions">
                                <a href="{{ $mediaLibraryUrl }}" class="member-button member-button--primary">
                                    进入媒体库
                                    <svg class="member-button-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3"/></svg>
                                </a>

                                @if ($canUpload)
                                    <a href="{{ route('media.create') }}" class="member-button member-button--quiet">
                                        上传素材
                                    </a>
                                @endif
                            </div>

                            <div class="member-connection-row">
                                <span class="member-micro-label">当前网络</span>
                                <span id="network-status" class="member-connection text-ink-400" role="status" aria-live="polite">
                                    <span class="h-2 w-2 rounded-full bg-ink-300" aria-hidden="true"></span>检测中...
                                </span>
                            </div>
                        </div>

                        <div class="member-hero-visual" aria-hidden="true">
                            <svg class="member-hero-art" viewBox="0 0 560 420" fill="none">
                                <g class="member-art-layer member-art-layer--1" stroke="rgba(255,255,255,.58)" stroke-width="2.2" stroke-linecap="round">
                                    <path d="M42 104V56a14 14 0 0 1 14-14h48"/>
                                    <path d="M456 42h48a14 14 0 0 1 14 14v48"/>
                                    <path d="M518 316v48a14 14 0 0 1-14 14h-48"/>
                                    <path d="M104 378H56a14 14 0 0 1-14-14v-48"/>
                                </g>

                                <g class="member-art-layer member-art-layer--2">
                                    <rect x="104" y="128" width="168" height="206" rx="18" transform="rotate(-11 188 231)" fill="rgba(255,255,255,.08)" stroke="rgba(255,255,255,.4)" stroke-width="2"/>
                                    <rect x="130" y="142" width="168" height="206" rx="18" transform="rotate(-4 214 245)" fill="rgba(16,24,44,.2)" stroke="rgba(255,255,255,.56)" stroke-width="2"/>
                                    <rect x="158" y="156" width="168" height="206" rx="18" transform="rotate(5 242 259)" fill="rgba(255,255,255,.1)" stroke="rgba(255,255,255,.82)" stroke-width="2.5"/>
                                    <path d="m192 302 38-44 30 30 22-24 44 50" transform="rotate(5 242 259)" stroke="rgba(255,255,255,.68)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                                    <circle cx="286" cy="210" r="12" transform="rotate(5 242 259)" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.72)" stroke-width="2.5"/>
                                </g>

                                <g class="member-art-layer member-art-layer--3">
                                    <rect x="252" y="112" width="250" height="180" rx="32" fill="#1b45c9" stroke="rgba(255,255,255,.94)" stroke-width="3"/>
                                    <path d="m298 112 14-24h66l14 24" stroke="rgba(255,255,255,.94)" stroke-width="3" stroke-linejoin="round"/>
                                    <rect x="282" y="94" width="44" height="16" rx="8" fill="rgba(255,255,255,.16)" stroke="rgba(255,255,255,.66)" stroke-width="2"/>
                                    <circle cx="460" cy="106" r="10" fill="#d5fc64"/>
                                    <path d="M274 148h44M274 160h26" stroke="rgba(255,255,255,.58)" stroke-width="3" stroke-linecap="round"/>
                                </g>

                                <g class="member-art-layer member-art-layer--4">
                                    <circle cx="382" cy="202" r="68" fill="rgba(16,24,44,.28)" stroke="rgba(255,255,255,.92)" stroke-width="3"/>
                                    <circle cx="382" cy="202" r="50" stroke="rgba(255,255,255,.66)" stroke-width="2.5"/>
                                    <circle cx="382" cy="202" r="31" stroke="rgba(255,255,255,.4)" stroke-width="2"/>
                                    <path d="M382 171v31l27 16M382 233l24-14M351 219l27-16" stroke="rgba(255,255,255,.78)" stroke-width="2.5" stroke-linecap="round"/>
                                </g>

                                <g class="member-art-layer member-art-layer--5">
                                    <path d="M382 152a50 50 0 0 1 44 25" stroke="#d5fc64" stroke-width="4" stroke-linecap="round"/>
                                    <path d="M288 334h68" stroke="#d5fc64" stroke-width="4" stroke-linecap="round"/>
                                </g>

                                <g class="member-art-layer member-art-layer--6" stroke="rgba(255,255,255,.48)" stroke-width="2.2" stroke-linecap="round">
                                    <path d="M382 120v18M382 266v18M300 202h18M446 202h18"/>
                                </g>
                            </svg>
                        </div>
                    </section>

                    <aside class="member-panel member-identity" aria-labelledby="identity-title">
                        <div class="member-panel-head">
                            <div>
                                <p class="member-kicker"><span class="member-dot" aria-hidden="true"></span>账号权限</p>
                                <h2 id="identity-title">身份与权限</h2>
                            </div>
                            <span class="member-tag">{{ $identityTag }}</span>
                        </div>

                        <div class="member-permission-summary">
                            <div class="member-permission-fact {{ $downloadAbilities !== [] ? 'is-on' : 'is-off' }}">
                                <span class="member-permission-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0 4.5-4.5M12 15l-4.5-4.5M4.5 19.5h15"/></svg>
                                </span>
                                <div>
                                    <span>下载</span>
                                    <strong>
                                        @if ($downloadAbilities !== [])
                                            {{ implode('、', $downloadAbilities) }}
                                        @elseif ($isAdmin || $group)
                                            当前无下载权限
                                        @else
                                            未分组，无组权限
                                        @endif
                                    </strong>
                                </div>
                            </div>
                            <div class="member-permission-fact {{ $canUpload ? 'is-on' : 'is-off' }}">
                                <span class="member-permission-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V3m0 0L7.5 7.5M12 3l4.5 4.5M4.5 19.5h15"/></svg>
                                </span>
                                <div>
                                    <span>投稿</span>
                                    <strong>{{ $canUpload ? '可上传素材' : '当前不可上传' }}</strong>
                                </div>
                            </div>
                        </div>

                        <dl class="member-ledger">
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
                            <div>
                                <dt>权限说明</dt>
                                <dd>{{ $permissionSource }}</dd>
                            </div>
                            <div class="member-ledger-ability">
                                <dt>可以做什么</dt>
                                <dd>
                                    @if ($abilities !== [])
                                        <ul class="member-ability-list">
                                            @foreach ($abilities as [$label, $note])
                                                <li>
                                                    <span class="member-ability-check" aria-hidden="true">
                                                        <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.5 8.5 3 3 6-7"/></svg>
                                                    </span>
                                                    <span class="member-ability-copy">
                                                        <strong>{{ $label }}</strong>
                                                        <span>{{ $note }}</span>
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @elseif (! $isAdmin && ! $group)
                                        <p class="member-permission-note">尚未分配用户组，请联系管理员配置权限。</p>
                                    @else
                                        <p class="member-permission-note">当前账号尚未开通媒体操作权限，请联系管理员。</p>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <a href="{{ route('settings.index') }}" class="member-text-link">
                            {{ $isAdmin ? '账户与系统设置' : '账户与设置' }}
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                        </a>
                    </aside>

                    @if (! $isAdmin)
                        <section class="member-panel member-quota {{ $downloadRemaining === 0 && ! $downloadUnlimited ? 'is-empty' : '' }}" aria-labelledby="quota-title">
                            <div class="member-quota-head">
                                <div>
                                    <p class="member-kicker"><span class="member-dot" aria-hidden="true"></span>下载额度</p>
                                    <h2 id="quota-title">今日可用额度</h2>
                                </div>
                                <p class="member-quota-caption">按账号权限实时计算</p>
                            </div>

                            @if ($downloadUnlimited)
                                <div class="member-quota-unlimited">
                                    <div class="member-quota-unlimited-mark" aria-hidden="true">
                                        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M15 24a9 9 0 0 1 9-9h5a9 9 0 0 1 0 18h-5a9 9 0 0 1-9-9Z"/>
                                            <path d="M33 24a9 9 0 0 1-9 9h-5a9 9 0 0 1 0-18h5a9 9 0 0 1 9 9Z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="member-micro-label">状态</span>
                                        <p>{{ $user->userGroup ? '不限额' : '按账号默认额度' }}</p>
                                    </div>
                                </div>
                            @else
                                <div class="member-quota-body">
                                    <div class="member-quota-gauge">
                                        <svg viewBox="0 0 120 120" role="img" aria-label="今日下载额度已使用 {{ $downloadPercent }}%">
                                            <circle class="member-quota-ring-track" cx="60" cy="60" r="{{ $quotaRadius }}"/>
                                            <circle class="member-quota-ring-value" cx="60" cy="60" r="{{ $quotaRadius }}"
                                                    stroke-dasharray="{{ $quotaCircumference }}"
                                                    stroke-dashoffset="{{ $quotaOffset }}"
                                                    transform="rotate(-90 60 60)"/>
                                        </svg>
                                        <div class="member-quota-gauge-label">
                                            <strong>{{ $downloadRemaining }}</strong>
                                            <span>剩余次数</span>
                                        </div>
                                    </div>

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
                                </div>
                                <div class="member-quota-bar" role="img" aria-label="今日下载额度已使用 {{ $downloadPercent }}%">
                                    <span style="width: {{ $downloadPercent }}%"></span>
                                </div>
                            @endif
                        </section>
                    @endif
                </div>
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
