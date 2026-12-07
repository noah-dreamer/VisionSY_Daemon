<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * 内网可达性证明：后端下发一次性 nonce，LAN-only 探针用共享密钥签名，
 * 浏览器回传证明后由后端校验。整个过程不依赖来源 IP / CIDR 判断。
 */
class IntranetProofService
{
    private const SESSION_NONCE = 'intranet_proof.nonce';
    private const SESSION_EXPIRES_AT = 'intranet_proof.expires_at';
    private const SESSION_USER_ID = 'intranet_proof.user_id';

    private const CHALLENGE_TTL_SECONDS = 180;
    private const MAX_PROOF_AHEAD_SECONDS = 90;

    /**
     * 为当前已登录浏览器会话生成或复用挑战 nonce。
     * 密钥配置不足时返回空字符串。
     */
    public function challenge(Request $request): string
    {
        $secret = $this->secret();
        if ($secret === null) {
            return '';
        }

        $userId = $request->user()?->getAuthIdentifier();
        if ($userId === null) {
            return '';
        }

        $session = $request->session();
        $now = time();

        $nonce = $session->get(self::SESSION_NONCE);
        $expiresAt = $session->get(self::SESSION_EXPIRES_AT);
        $boundUserId = $session->get(self::SESSION_USER_ID);

        $reusable = is_string($nonce)
            && preg_match('/\A[0-9a-f]{64}\z/', $nonce) === 1
            && (is_int($expiresAt) || (is_string($expiresAt) && ctype_digit($expiresAt)))
            && (int) $expiresAt > $now
            && (string) $boundUserId === (string) $userId;

        if (! $reusable) {
            $nonce = bin2hex(random_bytes(32));
            $expiresAt = $now + self::CHALLENGE_TTL_SECONDS;

            $session->put([
                self::SESSION_NONCE => $nonce,
                self::SESSION_EXPIRES_AT => $expiresAt,
                self::SESSION_USER_ID => (string) $userId,
            ]);
        }

        return $nonce;
    }

    /**
     * 校验格式为 nonce.expiry.signature 的内网证明。
     * 仅在校验完全通过后消费会话 nonce，防止重放。
     */
    public function verify(Request $request, string $proof): bool
    {
        $secret = $this->secret();
        if ($secret === null) {
            return false;
        }

        $userId = $request->user()?->getAuthIdentifier();
        if ($userId === null) {
            return false;
        }

        $parts = explode('.', $proof);
        if (count($parts) !== 3) {
            return false;
        }

        [$nonce, $expiry, $signature] = $parts;

        if (preg_match('/\A[0-9a-f]{64}\z/', $nonce) !== 1
            || preg_match('/\A[0-9]{10}\z/', $expiry) !== 1
            || preg_match('/\A[0-9a-f]{64}\z/', $signature) !== 1) {
            return false;
        }

        $session = $request->session();
        $sessionNonce = $session->get(self::SESSION_NONCE);
        $sessionExpiresAt = $session->get(self::SESSION_EXPIRES_AT);
        $boundUserId = $session->get(self::SESSION_USER_ID);

        if (! is_string($sessionNonce)
            || preg_match('/\A[0-9a-f]{64}\z/', $sessionNonce) !== 1) {
            return false;
        }

        if (! is_int($sessionExpiresAt)
            && ! (is_string($sessionExpiresAt) && ctype_digit($sessionExpiresAt))) {
            return false;
        }

        $now = time();

        if ((int) $sessionExpiresAt < $now) {
            return false;
        }

        if ((string) $boundUserId !== (string) $userId) {
            return false;
        }

        if (! hash_equals($sessionNonce, $nonce)) {
            return false;
        }

        $expiresAt = (int) $expiry;

        if ($expiresAt < $now || $expiresAt > $now + self::MAX_PROOF_AHEAD_SECONDS) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $nonce.'.'.$expiry, $secret);

        if (! hash_equals($expectedSignature, $signature)) {
            return false;
        }

        $session->forget([
            self::SESSION_NONCE,
            self::SESSION_EXPIRES_AT,
            self::SESSION_USER_ID,
        ]);

        return true;
    }

    private function secret(): ?string
    {
        $secret = config('visionsy.intranet_probe_secret', '');

        return is_string($secret) && strlen($secret) >= 32 ? $secret : null;
    }
}
