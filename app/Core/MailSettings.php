<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Mail settings saved from the admin page (Settings → Email), for hosts where nobody can edit
 * config.php or the container's environment. They live in a file under storage/ (never in the
 * database, so a dump or phpMyAdmin never shows them) and the SMTP password is encrypted with the
 * app key. When the file exists it takes precedence over config.php and the PANTEEN_* variables.
 */
final class MailSettings
{
    public static function path(): string
    {
        return getenv('PANTEEN_MAIL_SETTINGS') ?: STORAGE_PATH . '/mail-settings.json';
    }

    /**
     * The 'mail' configuration with the saved settings laid over it. A missing, unreadable or
     * undecryptable file (say the app key changed) changes nothing.
     * @param array<string, mixed> $mail
     * @return array<string, mixed>
     */
    public static function apply(array $mail, string $appKey, ?string $path = null): array
    {
        $file = $path ?? self::path();
        if (!is_file($file)) {
            return $mail;
        }
        $s = json_decode((string) @file_get_contents($file), true);
        if (!is_array($s) || !in_array($s['driver'] ?? '', ['log', 'smtp'], true)) {
            return $mail;
        }
        $password = '';
        if (($s['password'] ?? '') !== '') {
            $password = self::decrypt((string) $s['password'], $appKey);
            if ($password === null) {
                return $mail;
            }
        }
        $mail['driver'] = $s['driver'];
        if ($s['driver'] === 'smtp') {
            $mail['smtp'] = [
                'host' => (string) $s['host'], 'port' => (int) $s['port'], 'encryption' => (string) $s['encryption'],
                'username' => (string) $s['username'], 'password' => $password,
                'timeout' => (int) (($mail['smtp']['timeout'] ?? 15) ?: 15),
            ];
            if (($s['from_email'] ?? '') !== '') {
                $mail['from_email'] = (string) $s['from_email'];
            }
        }
        return $mail;
    }

    /**
     * @param array{driver: string, host?: string, port?: int, encryption?: string, username?: string, password?: string, from_email?: string} $s
     */
    public static function save(array $s, string $appKey, ?string $path = null): void
    {
        $file = $path ?? self::path();
        $data = [
            'driver' => $s['driver'],
            'host' => (string) ($s['host'] ?? ''), 'port' => (int) ($s['port'] ?? 587), 'encryption' => (string) ($s['encryption'] ?? 'tls'),
            'username' => (string) ($s['username'] ?? ''),
            'password' => ($s['password'] ?? '') !== '' ? self::encrypt((string) $s['password'], $appKey) : '',
            'from_email' => (string) ($s['from_email'] ?? ''),
            'saved_at' => date('c'),
        ];
        $tmp = $file . '.tmp';
        if (file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            throw new \RuntimeException('cannot write ' . $tmp);
        }
        @chmod($tmp, 0600);
        rename($tmp, $file);
    }

    private static function cipherKey(string $appKey): string
    {
        return hash_hmac('sha256', 'panteen-mail-settings', $appKey, true);
    }

    public static function encrypt(string $plain, string $appKey): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', self::cipherKey($appKey), OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $ct);
    }

    public static function decrypt(string $sealed, string $appKey): ?string
    {
        $raw = base64_decode($sealed, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::cipherKey($appKey), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? null : $plain;
    }
}
