<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OtpService
{
    /**
     * Generate, hash, save on the user row, and deliver an OTP code.
     *
     * @return array{expires_in_seconds: int, debug_otp?: string}
     */
    public function send(User $user): array
    {
        $length = max(4, min(8, (int) config('otp.length', 6)));
        $max = (10 ** $length) - 1;
        $code = str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
        $ttlMinutes = (int) config('otp.ttl_minutes', 5);

        $user->update([
            'otp' => Hash::make($code),
            'otp_expires_at' => now()->addMinutes($ttlMinutes),
        ]);

        $this->deliver($user->phone, $code, $ttlMinutes);

        $result = [
            'expires_in_seconds' => $ttlMinutes * 60,
            'resend_after_seconds' => (int) config('otp.resend_after_seconds', 60),
        ];

        if (config('otp.expose_in_response') && ! app()->isProduction()) {
            $result['debug_otp'] = $code;
        }

        return $result;
    }

    /**
     * Verify a submitted OTP code against the user row and clear it on success.
     *
     * @return array{valid: bool, error: ?string}
     */
    public function verify(User $user, string $code): array
    {
        if (! $user->otp || ! $user->otp_expires_at) {
            return [
                'valid' => false,
                'error' => 'No active OTP found. Please request a new code.',
            ];
        }

        if ($user->otp_expires_at->isPast()) {
            return [
                'valid' => false,
                'error' => 'This OTP has expired. Please request a new code.',
            ];
        }

        if (! Hash::check($code, $user->otp)) {
            return [
                'valid' => false,
                'error' => 'Invalid OTP code. Please try again.',
            ];
        }

        $user->update([
            'otp' => null,
            'otp_expires_at' => null,
            'is_verified' => true,
            'phone_verified_at' => now(),
        ]);

        return [
            'valid' => true,
            'error' => null,
        ];
    }

    protected function deliver(string $phone, string $code, int $ttlMinutes): void
    {
        $driver = config('otp.driver', 'log');

        if ($driver === 'log') {
            Log::info("[Ridematez OTP] Phone: {$phone} | Code: {$code} | Valid for {$ttlMinutes} min");

            return;
        }

        throw new RuntimeException("Unsupported OTP driver [{$driver}]. Configure 'log' or implement a provider in OtpService::deliver().");
    }
}
