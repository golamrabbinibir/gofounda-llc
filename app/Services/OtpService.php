<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/** 6-digit one-time codes sent by email (account verification + admin/staff sign-in). */
class OtpService
{
    private const TTL_MINUTES = 10;

    private const MAX_TRIES = 5;

    private const RESEND_AFTER = 30; // seconds

    private function key(string $purpose, int $userId): string
    {
        return "otp:{$purpose}:{$userId}";
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    /** Create a fresh code and email it. Returns the plain code (used only for the local test hint). */
    public function issue(User $user, string $purpose): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->key($purpose, $user->id), ['h' => $this->hash($code), 'tries' => 0, 'sent' => time()], now()->addMinutes(self::TTL_MINUTES));

        try {
            app(EmailService::class)->sendTemplate(
                $user->email,
                $purpose === 'login' ? 'otp_login' : 'otp_verify',
                ['name' => $user->name, 'code' => substr($code, 0, 3).' '.substr($code, 3), 'site' => config('app.name'), 'minutes' => self::TTL_MINUTES]
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return $code;
    }

    public function canResend(User $user, string $purpose): bool
    {
        $d = Cache::get($this->key($purpose, $user->id));

        return ! $d || time() - ($d['sent'] ?? 0) >= self::RESEND_AFTER;
    }

    public function verify(User $user, string $purpose, string $input): bool
    {
        $k = $this->key($purpose, $user->id);
        $d = Cache::get($k);
        $input = preg_replace('/\D/', '', $input);
        if (! $d || strlen($input) !== 6) {
            return false;
        }
        if (($d['tries'] ?? 0) >= self::MAX_TRIES) {
            Cache::forget($k);

            return false;
        }
        if (hash_equals($d['h'], $this->hash($input))) {
            Cache::forget($k);

            return true;
        }
        $d['tries'] = ($d['tries'] ?? 0) + 1;
        Cache::put($k, $d, now()->addMinutes(self::TTL_MINUTES));

        return false;
    }

    /** Local test mode: mail goes to the log, so show the code on screen. Never in production. */
    public function devHint(string $code): ?string
    {
        return app()->isLocal() && config('mail.default') === 'log' ? $code : null;
    }
}
