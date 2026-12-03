<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePasswordResetMail();

        Route::model('cashier', User::class);
    }

    /**
     * Send the password reset email in Indonesian, matching the storefront.
     */
    protected function configurePasswordResetMail(): void
    {
        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $email = $notifiable instanceof CanResetPassword
                ? $notifiable->getEmailForPasswordReset()
                : '';

            $expiresIn = (int) config('auth.passwords.users.expire', 60);

            return (new MailMessage)
                ->subject('Atur Ulang Password '.config('palugada.store.name'))
                ->greeting('Halo!')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun Anda.')
                ->action('Buat Password Baru', route('password.reset', ['token' => $token, 'email' => $email]))
                ->line("Tautan ini berlaku selama {$expiresIn} menit.")
                ->line('Jika Anda tidak meminta pengaturan ulang password, abaikan email ini.')
                ->salutation('Salam, '.config('palugada.store.name'));
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
