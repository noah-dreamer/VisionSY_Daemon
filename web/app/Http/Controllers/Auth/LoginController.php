<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\MediaResource;
use App\Support\LibraryNavigation;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(
        Request $request,
        AuditLogger $audit,
    ): RedirectResponse {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [], ['email' => '邮箱', 'password' => '密码']);

        // PlayCaptcha 人机验证：滑块拼图通过后签发的一次性 token
        $captcha = app(\App\Services\Captcha\PlayCaptchaService::class);
        if ($captcha->enabled() && ! $captcha->consumePass($request->input('captcha_token'))) {
            throw ValidationException::withMessages([
                'captcha' => '请先完成人机验证后再登录。',
            ]);
        }

        $throttleKey = mb_strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "登录尝试过于频繁，请 {$seconds} 秒后再试。",
            ]);
        }

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user !== null && $user->isDisabled()) {
            RateLimiter::hit($throttleKey, 60);
            $audit->log('user.login_blocked_disabled', null, 'user', (string) $user->id);

            throw ValidationException::withMessages([
                'email' => '该账号已被禁用，如有疑问请联系管理员。',
            ]);
        }

        if (! Auth::attempt(
            ['email' => $credentials['email'], 'password' => $credentials['password']],
            $request->boolean('remember'),
        )) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => '邮箱或密码不正确。',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        $audit->log('user.logged_in', $user, 'user', (string) $user->id);

        // Only reconstruct an internal, authorized detail URL. Never start a download on login.
        if ($user->isActive() && $request->integer('media_id') > 0) {
            $resource = MediaResource::find($request->integer('media_id'));
            if ($resource && $user->can('view', $resource)) {
                $request->session()->forget('url.intended');
                $url = route('media.show', [
                    'resource' => $resource,
                    'return_to' => LibraryNavigation::returnUrl($request->input('return_to')),
                ]);

                return redirect()->to($url.($request->input('intent') === 'download' ? '#download' : ''));
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
