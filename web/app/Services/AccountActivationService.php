<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * 校园网激活：pending_activation 用户在校园网环境登录/检测后激活为 active + normal_user。
 * 校园网可达性由 LAN-only 探针签发的证明验证，不依赖来源 IP / CIDR。
 */
class AccountActivationService
{
    public function __construct(
        private TrustedProxyIpResolver $ipResolver,
        private AuditLogger $audit,
        private IntranetProofService $intranetProof,
    ) {
    }

    /**
     * 校验探针证明并完成激活。返回 true 表示本次完成了激活。
     */
    public function attemptActivation(User $user, Request $request, string $proof): bool
    {
        if ($user->status !== UserStatus::PendingActivation) {
            return false;
        }

        if (! $this->intranetProof->verify($request, $proof)) {
            return false;
        }

        $ip = $this->ipResolver->resolve($request);

        $user->forceFill([
            'status' => UserStatus::Active,
            'role' => $user->role ?? UserRole::NormalUser,
            'activated_at' => now(),
            'activation_ip' => $ip,
            'activation_user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
        ])->save();

        $this->audit->log(
            action: 'user.activated_by_intranet_probe',
            actor: $user,
            targetType: 'user',
            targetId: (string) $user->id,
            context: ['ip' => $ip],
            request: $request,
        );

        return true;
    }
}
