<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Support\LibrarySelection;
use App\Services\AccountActivationService;
use App\Services\IntranetProofService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(Request $request, IntranetProofService $intranetProof): View
    {
        $user = $request->user();
        $downloadRemaining = null;
        $downloadLimit = null;
        $downloadUnlimited = true;

        if (! $user->isSystemAdmin() && $user->userGroup) {
            $downloadRemaining = $user->userGroup->remainingDownloadsToday($user);
            $downloadLimit = $user->userGroup->download_limit_per_day;
            $downloadUnlimited = $downloadRemaining === null;
        }

        return view('dashboard', [
            'user' => $user,
            'submissions' => LibrarySelection::query(['mine' => '1'], $user)
                ->limit(4)->get(['id', 'title', 'original_name', 'has_thumb', 'uploaded_by', 'created_at']),
            'intranetProbeUrl' => config('visionsy.intranet_probe_url'),
            'intranetChallenge' => $user->status === UserStatus::PendingActivation
                ? $intranetProof->challenge($request)
                : '',
            'downloadRemaining' => $downloadRemaining,
            'downloadLimit' => $downloadLimit,
            'downloadUnlimited' => $downloadUnlimited,
        ]);
    }

    public function recheckActivation(
        Request $request,
        AccountActivationService $activation,
    ): RedirectResponse {
        $validated = $request->validate(['intranet_proof' => ['nullable', 'string', 'max:160']]);
        $proof = $validated['intranet_proof'] ?? '';

        $activated = $activation->attemptActivation($request->user(), $request, $proof);

        $status = match (true) {
            $activated => '激活成功！现在可以进入媒体库了。',
            default => '未能完成内网检测，请确认网络或联系管理员后重试。',
        };

        return redirect()->route('dashboard')->with('status', $status)
            ->with('activation_probe_failed', ! $activated);
    }
}
