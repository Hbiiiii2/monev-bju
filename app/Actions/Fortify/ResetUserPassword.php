<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords {
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void {
        if (!$user->is_active) {
            AuditLogger::record(
                'auth.password_reset_blocked_inactive',
                "Percobaan reset kata sandi akun nonaktif: {$user->email}",
                $user,
                $user,
            );

            throw ValidationException::withMessages([
                'email' => ['Akun Anda tidak aktif. Hubungi Kepala Kampus.'],
            ]);
        }

        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->forceFill([
            'password' => $input['password'],
        ])->save();

        AuditLogger::record(
            'auth.password_reset',
            "Reset kata sandi berhasil: {$user->email}",
            $user,
            $user,
        );
    }
}
