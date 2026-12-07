<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurnstileRule implements ValidationRule
{
    public function __construct(private bool $failOpen = true)
    {
    }

    public static function isConfigured(): bool
    {
        return !empty(config('services.turnstile.site_key'))
            && !empty(config('services.turnstile.secret_key'));
    }

    /**
     * Jalankan validasi respon token Cloudflare Turnstile.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Turnstile dapat dimatikan secara eksplisit; route tetap dilindungi throttle.
        if (!config('services.turnstile.enabled', true)) {
            return;
        }

        $siteKey = config('services.turnstile.site_key');
        $secretKey = config('services.turnstile.secret_key');

        // Login/daftar tetap tersedia saat konfigurasi belum lengkap.
        // Booking menggunakan fail-closed agar reservasi selalu terverifikasi.
        if (empty($siteKey) || empty($secretKey)) {
            Log::warning('Cloudflare Turnstile is enabled but its keys are incomplete.');
            if (!$this->failOpen) {
                $fail('Verifikasi keamanan booking belum tersedia. Silakan coba lagi nanti atau hubungi pengelola.');
            }
            return;
        }

        // 2. Token wajib ada dari input browser
        if (empty($value) || !is_string($value)) {
            $fail('Verifikasi keamanan bot (Cloudflare Turnstile) wajib diselesaikan.');
            return;
        }

        // 3. Verifikasi token ke API resmi Cloudflare Turnstile
        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret'   => $secretKey,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if ($response->successful()) {
                $result = $response->json();

                if (!isset($result['success']) || $result['success'] !== true) {
                    Log::warning('Turnstile verification rejected by Cloudflare', [
                        'ip'          => request()->ip(),
                        'error-codes' => $result['error-codes'] ?? [],
                    ]);
                    $fail('Verifikasi bot gagal atau tiket keamanan telah kadaluarsa. Silakan coba kembali.');
                }
            } else {
                Log::warning('Cloudflare Turnstile API returned HTTP status: ' . $response->status());
                if (!$this->failOpen) {
                    $fail('Layanan verifikasi booking sedang tidak tersedia. Silakan coba lagi beberapa saat.');
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Cloudflare Turnstile connection failed: ' . $e->getMessage());
            if (!$this->failOpen) {
                $fail('Layanan verifikasi booking sedang tidak tersedia. Silakan coba lagi beberapa saat.');
            }
        }
    }
}
