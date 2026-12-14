<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

use function is_numeric;
use function is_string;

class FortifyServiceProvider extends ServiceProvider {
    /**
     * Register any application services.
     */
    public function register(): void {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {
        $this->configureActions();
        $this->configureViews();
        $this->configurePasswordReset();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::authenticateUsing(static function (Request $request): ?User {
            $email = (string) $request->input(Fortify::username(), '');
            $password = (string) $request->input('password', '');

            $user = User::query()->where('email', $email)->first();

            if (!$user instanceof User || !Hash::check($password, $user->password)) {
                return null;
            }

            if (!$user->is_active) {
                AuditLogger::record(
                    'auth.blocked_inactive',
                    "Percobaan login akun nonaktif: {$user->email}",
                    $user,
                    $user,
                );

                throw ValidationException::withMessages([
                    Fortify::username() => ['Akun Anda tidak aktif. Hubungi Kepala Kampus.'],
                ]);
            }

            AuditLogger::record('auth.login', "Login berhasil: {$user->email}", $user, $user);

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void {
        Fortify::loginView(static fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(static fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->string('email')->toString(),
            'token' => (string) $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(static fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(static fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(static fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(static fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure localized password reset messages and notification emails.
     */
    private function configurePasswordReset(): void {
        $lines = [
            'passwords.reset' => 'Kata sandi Anda telah berhasil diatur ulang.',
            'passwords.sent' => 'Kami telah mengirimkan tautan atur ulang kata sandi ke alamat email Anda.',
            'passwords.throttled' => 'Mohon tunggu beberapa saat sebelum mencoba kembali.',
            'passwords.token' => 'Token atur ulang kata sandi ini tidak valid atau sudah kedaluwarsa.',
            'passwords.user' => 'Kami tidak dapat menemukan pengguna dengan alamat email tersebut.',
        ];

        foreach (['en', 'id'] as $locale) {
            Lang::addLines($lines, $locale);
        }

        ResetPassword::toMailUsing(static function (mixed $notifiable, string $token): MailMessage {
            $email = $notifiable instanceof CanResetPassword
                ? $notifiable->getEmailForPasswordReset()
                : '';

            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $email,
            ], false));

            $broker = config('auth.defaults.passwords');
            $brokerName = is_string($broker) ? $broker : 'users';
            $expireConfig = config("auth.passwords.$brokerName.expire");
            $expire = is_numeric($expireConfig) ? (int) $expireConfig : 60;

            $appNameConfig = config('app.name');
            $appName = is_string($appNameConfig) && $appNameConfig !== '' ? $appNameConfig : 'MONEV BJU';

            $greeting = $notifiable instanceof User ? "Halo, {$notifiable->name}!" : 'Halo!';

            return (new MailMessage)
                ->subject("Atur Ulang Kata Sandi — $appName")
                ->greeting($greeting)
                ->line("Kami menerima permintaan untuk mengatur ulang kata sandi akun $appName Anda.")
                ->action('Atur Ulang Kata Sandi', $url)
                ->line("Tautan atur ulang kata sandi ini akan kedaluwarsa dalam $expire menit.")
                ->line('Jika Anda tidak merasa meminta atur ulang kata sandi, abaikan email ini dan kata sandi Anda tidak akan berubah.')
                ->salutation("Hormat kami,\nTim $appName");
        });
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void {
        RateLimiter::for('two-factor', static function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', static function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input(Fortify::username())) . '|' . $request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', static function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()) . '|' . $request->ip(),
            );
        });
    }
}
