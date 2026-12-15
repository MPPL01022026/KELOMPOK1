<?php
namespace App\Core;

use SessionHandlerInterface;

/**
 * Signed & encrypted cookie session handler for stateless serverless environments (Vercel).
 */
class CookieSessionHandler implements SessionHandlerInterface
{
    private const COOKIE_NAME = 'YF_SESS_DATA';
    private const TTL_SECONDS = 86400;
    private string $key;
    private bool $secure;

    public function __construct(string $secret, bool $secure = true)
    {
        $this->key = hash('sha256', $secret, true);
        $this->secure = $secure;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $raw = $_COOKIE[self::COOKIE_NAME] ?? '';
        if (!is_string($raw) || $raw === '' || !str_contains($raw, '.')) {
            return '';
        }

        [$payloadB64, $sigHex] = explode('.', $raw, 2);
        $expectedSig = hash_hmac('sha256', $payloadB64, $this->key);
        if (!hash_equals($expectedSig, $sigHex)) {
            return '';
        }

        $json = base64_decode(strtr($payloadB64, '-_', '+/'), true);
        if ($json === false) {
            return '';
        }

        $envelope = json_decode($json, true);
        if (!is_array($envelope) || ($envelope['exp'] ?? 0) < time()) {
            return '';
        }

        $cipherB64 = $envelope['d'] ?? '';
        $ivB64 = $envelope['iv'] ?? '';
        if ($cipherB64 === '' || $ivB64 === '' || !function_exists('openssl_decrypt')) {
            return is_string($envelope['p'] ?? null) ? $envelope['p'] : '';
        }

        $cipher = base64_decode($cipherB64, true);
        $iv = base64_decode($ivB64, true);
        if ($cipher === false || $iv === false) {
            return '';
        }

        $decrypted = openssl_decrypt($cipher, 'aes-256-cbc', $this->key, OPENSSL_RAW_DATA, $iv);
        return $decrypted !== false ? $decrypted : '';
    }

    public function write(string $id, string $data): bool
    {
        if (headers_sent()) {
            return false;
        }

        if ($data === '') {
            return $this->destroy($id);
        }

        $envelope = ['exp' => time() + self::TTL_SECONDS];
        if (function_exists('openssl_encrypt')) {
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($data, 'aes-256-cbc', $this->key, OPENSSL_RAW_DATA, $iv);
            if ($cipher === false) {
                return false;
            }
            $envelope['iv'] = base64_encode($iv);
            $envelope['d'] = base64_encode($cipher);
        } else {
            $envelope['p'] = $data;
        }

        $payloadB64 = rtrim(strtr(base64_encode((string)json_encode($envelope)), '+/', '-_'), '=');
        $sigHex = hash_hmac('sha256', $payloadB64, $this->key);
        $value = $payloadB64 . '.' . $sigHex;

        $_COOKIE[self::COOKIE_NAME] = $value;
        return setcookie(self::COOKIE_NAME, $value, [
            'expires' => time() + self::TTL_SECONDS,
            'path' => '/',
            'secure' => $this->secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public function destroy(string $id): bool
    {
        unset($_COOKIE[self::COOKIE_NAME]);
        if (headers_sent()) {
            return true;
        }
        return setcookie(self::COOKIE_NAME, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $this->secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public function gc(int $max_lifetime): int|false
    {
        return 0;
    }
}

