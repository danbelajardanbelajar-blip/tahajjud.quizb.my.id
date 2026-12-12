<?php
namespace app\Core;

/**
 * Secret bersama endpoint api_notify.php (dipakai juga oleh QuizB dan Wirid).
 * Tidak disimpan di Git: dibaca dari env TAHAJJUD_NOTIFY_SECRET, atau file
 * TAHAJJUD_NOTIFY_SECRET_FILE (default /etc/quizb/tahajjud-notify.secret, minimal 32 karakter).
 */
class AdminNotify {
    public const URL = 'https://tahajjud.quizb.my.id/api_notify.php';

    public static function secret(): string {
        $secret = getenv('TAHAJJUD_NOTIFY_SECRET');
        if (!is_string($secret) || trim($secret) === '') {
            $file = getenv('TAHAJJUD_NOTIFY_SECRET_FILE') ?: '/etc/quizb/tahajjud-notify.secret';
            $secret = is_file($file) && is_readable($file) ? (string)@file_get_contents($file) : '';
        }
        $secret = trim($secret);
        return strlen($secret) >= 32 ? $secret : '';
    }

    /** Kirim sinyal setelah respons selesai agar halaman tidak tertahan. */
    public static function sendLater(string $message): void {
        $secret = self::secret();
        if ($secret === '' || trim($message) === '') {
            if ($secret === '') error_log('[AdminNotify] secret belum dikonfigurasi; notifikasi dilewati');
            return;
        }
        register_shutdown_function(static function () use ($secret, $message): void {
            if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();
            $ch = curl_init(self::URL);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query(['secret' => $secret, 'message' => $message]),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_NOSIGNAL       => true,
            ]);
            $ok = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($ok === false || $status !== 200) error_log('[AdminNotify] gagal, HTTP ' . $status);
        });
    }
}
