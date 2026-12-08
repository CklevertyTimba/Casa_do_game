<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Códigos de 6 números para repor a palavra-passe.
 * Só guardamos uma "impressão digital" do código; vale 10 minutos, 5 tentativas.
 */
class PasswordResetCodeService
{
    public const TTL_MINUTES     = 10;
    public const MAX_ATTEMPTS    = 5;
    public const COOLDOWN_SECONDS = 60;

    /** Cria um código novo para a conta (substitui o anterior) e devolve-o. */
    public function issue(User $user): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_codes')->updateOrInsert(
            ['email' => $user->email],
            [
                'code_hash'    => $this->hash($code),
                'attempts'     => 0,
                'expires_at'   => now()->addMinutes(self::TTL_MINUTES),
                'last_sent_at' => now(),
                'created_at'   => now(),
                'updated_at'   => now(),
            ]
        );

        return $code;
    }

    /** Segundos que faltam até se poder enviar outro código (0 = já pode). */
    public function cooldownRemaining(string $email): int
    {
        $row = DB::table('password_reset_codes')->where('email', $email)->first();

        if (! $row) {
            return 0;
        }

        $elapsed = now()->timestamp - Carbon::parse($row->last_sent_at)->timestamp;

        return max(0, self::COOLDOWN_SECONDS - $elapsed);
    }

    /** @return string ok | invalid | expired | locked */
    public function verify(string $email, string $code): string
    {
        $row = DB::table('password_reset_codes')->where('email', $email)->first();

        if (! $row) {
            return 'invalid';
        }

        if (Carbon::parse($row->expires_at)->isPast()) {
            DB::table('password_reset_codes')->where('email', $email)->delete();

            return 'expired';
        }

        if ((int) $row->attempts >= self::MAX_ATTEMPTS) {
            return 'locked';
        }

        if (! hash_equals($row->code_hash, $this->hash($code))) {
            DB::table('password_reset_codes')->where('email', $email)->increment('attempts');

            return ((int) $row->attempts + 1) >= self::MAX_ATTEMPTS ? 'locked' : 'invalid';
        }

        // Código certo: gasta-se (só serve uma vez).
        DB::table('password_reset_codes')->where('email', $email)->delete();

        return 'ok';
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
