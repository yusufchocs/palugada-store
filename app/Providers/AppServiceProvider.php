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

/**
 * PENGATURAN AWAL APLIKASI
 *
 * Method boot() dijalankan sekali setiap kali aplikasi dimulai, sebelum
 * permintaan apa pun diproses.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Tempat mendaftarkan layanan. Saat ini tidak ada yang perlu didaftarkan.
     */
    public function register(): void
    {
        //
    }

    /**
     * Dijalankan saat aplikasi dimulai.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configurePasswordResetMail();

        // {cashier} di routes/admin.php otomatis dicari sebagai model User.
        Route::model('cashier', User::class);
    }

    /**
     * Isi email "lupa password" dalam bahasa Indonesia.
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
     * Pengaturan bawaan:
     *  - Tanggal memakai CarbonImmutable (tidak berubah tanpa sengaja).
     *  - Di server produksi, perintah yang menghapus seluruh database diblokir.
     *  - Di server produksi, password wajib minimal 12 karakter dengan huruf
     *    besar, huruf kecil, angka, simbol, dan belum pernah bocor di internet.
     *    Di laptop (lokal) aturan ini dilonggarkan supaya mudah dicoba.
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
