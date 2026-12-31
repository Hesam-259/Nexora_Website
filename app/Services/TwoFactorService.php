<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Atomic one-time consumption for administrator two-factor authentication.
 * Row locks protect MySQL/MariaDB; the conditional update on the timestep also prevents
 * double-use on engines where row locks are not enforced (SQLite).
 */
class TwoFactorService
{
    public function __construct(private TotpService $totp) {}

    /** Consume a TOTP timestep exactly once. */
    public function consumeTotp(User $user, int $timestep): bool
    {
        return DB::transaction(function () use ($user, $timestep) {
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $fresh) {
                return false;
            }
            if ($timestep <= (int) ($fresh->two_factor_last_timestep ?? 0)) {
                return false;
            }

            $updated = User::whereKey($fresh->id)
                ->where(function ($query) use ($timestep) {
                    $query->whereNull('two_factor_last_timestep')
                        ->orWhere('two_factor_last_timestep', '<', $timestep);
                })
                ->update(['two_factor_last_timestep' => $timestep]);

            if ($updated !== 1) {
                return false;
            }

            $user->setAttribute('two_factor_last_timestep', $timestep);
            $user->syncOriginalAttribute('two_factor_last_timestep');

            return true;
        });
    }

    /** Consume a recovery code exactly once by hashing and removing it inside a locked transaction. */
    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $hash = $this->totp->hashRecoveryCode($code);

        return DB::transaction(function () use ($user, $hash) {
            $fresh = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $fresh) {
                return false;
            }

            $codes = is_array($fresh->two_factor_recovery_codes) ? $fresh->two_factor_recovery_codes : [];
            foreach ($codes as $index => $stored) {
                if (is_string($stored) && hash_equals($stored, $hash)) {
                    unset($codes[$index]);
                    $codes = array_values($codes);
                    $fresh->forceFill(['two_factor_recovery_codes' => $codes])->save();
                    $user->setAttribute('two_factor_recovery_codes', $codes);
                    $user->syncOriginalAttribute('two_factor_recovery_codes');

                    return true;
                }
            }

            return false;
        });
    }
}
