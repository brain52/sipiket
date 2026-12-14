<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator; // TAMBAHKAN BARIS INI
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {

    Paginator::useBootstrapFive();
    
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            return (new MailMessage)
                ->subject('Reset Password - SI PIKET SMK Candra Naya')
                ->greeting('Halo!')
                ->line('Anda menerima email ini karena kami menerima permintaan pembuatan ulang (reset) password untuk akun Anda di sistem SI PIKET.')
                ->action('Buat Password Baru', url(route('password.reset', [
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ], false)))
                ->line('Tautan ini hanya berlaku selama 60 menit.')
                ->line('Jika Anda tidak merasa meminta reset password, abaikan saja email ini dan pastikan akun Anda tetap aman.')
                ->salutation('Salam Hangat, Tim Admin SI PIKET');
        });
    }
}