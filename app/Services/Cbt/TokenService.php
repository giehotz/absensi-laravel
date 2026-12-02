<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtToken;
use Illuminate\Support\Facades\Cache;

class TokenService
{
    private const ALLOWED_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function getOrCreateToken(?int $ujianPeriodeId = null): CbtToken
    {
        $token = CbtToken::query()
            ->when(
                $ujianPeriodeId !== null,
                fn ($q) => $q->where('ujian_periode_id', $ujianPeriodeId),
                fn ($q) => $q->whereNull('ujian_periode_id')
            )
            ->latest('id')
            ->first();

        if ($token) {
            return $token;
        }

        return CbtToken::create([
            'ujian_periode_id' => $ujianPeriodeId,
            'token' => $this->generateRandomToken(),
            'is_auto' => false,
            'interval_minutes' => 15,
            'refreshed_at' => now(),
        ]);
    }

    public function getValidToken(?int $ujianPeriodeId = null): CbtToken
    {
        $token = $this->getOrCreateToken($ujianPeriodeId);

        if (! $token->is_auto) {
            return $token;
        }

        $interval = max(1, (int) $token->interval_minutes);
        $lastRefreshed = $token->refreshed_at ?? $token->updated_at ?? now()->subMinutes($interval + 1);

        if (now()->diffInMinutes($lastRefreshed) < $interval) {
            return $token;
        }

        $lockKey = 'cbt_token_refresh_'.($ujianPeriodeId ?? 0);

        return Cache::lock($lockKey, 5)->block(3, function () use ($token, $interval): CbtToken {
            $fresh = $token->fresh();
            if (! $fresh || ! $fresh->is_auto) {
                return $fresh ?? $token;
            }

            $freshRefreshed = $fresh->refreshed_at ?? $fresh->updated_at ?? now()->subMinutes($interval + 1);
            if (now()->diffInMinutes($freshRefreshed) >= $interval) {
                $fresh->update([
                    'token' => $this->generateRandomToken(),
                    'refreshed_at' => now(),
                ]);
            }

            return $fresh->fresh();
        });
    }

    public function regenerate(?int $ujianPeriodeId = null, ?bool $isAuto = null, ?int $intervalMinutes = null): CbtToken
    {
        $token = $this->getOrCreateToken($ujianPeriodeId);

        $token->update([
            'token' => $this->generateRandomToken(),
            'is_auto' => $isAuto ?? $token->is_auto,
            'interval_minutes' => $intervalMinutes !== null ? max(1, $intervalMinutes) : $token->interval_minutes,
            'refreshed_at' => now(),
        ]);

        return $token->fresh();
    }

    public function updateSettings(?int $ujianPeriodeId, bool $isAuto, int $intervalMinutes): CbtToken
    {
        $token = $this->getOrCreateToken($ujianPeriodeId);

        $token->update([
            'is_auto' => $isAuto,
            'interval_minutes' => max(1, $intervalMinutes),
        ]);

        return $token->fresh();
    }

    public function validateInput(string $inputToken, ?int $ujianPeriodeId = null): bool
    {
        $normalized = strtoupper(trim($inputToken));
        if ($normalized === '') {
            return false;
        }

        $activeToken = $this->getValidToken($ujianPeriodeId);

        return hash_equals(strtoupper($activeToken->token), $normalized);
    }

    public function generateRandomToken(int $length = 6): string
    {
        $chars = self::ALLOWED_CHARS;
        $max = strlen($chars) - 1;
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            $result .= $chars[random_int(0, $max)];
        }

        return $result;
    }
}
