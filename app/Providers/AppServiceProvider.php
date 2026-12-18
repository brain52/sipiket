<?php

namespace App\Providers;

use App\Models\ClassRoom;
use App\Models\Setting;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            $request = request();
            $setting = $request->attributes->get('_sipiket_setting');

            if (!$setting) {
                $setting = Setting::current();
                $request->attributes->set('_sipiket_setting', $setting);
            }

            $view->with('globalSetting', $setting);
            $view->with('globalAppName', !empty($setting->app_name) ? $setting->app_name : 'SI PIKET SMK');
            $view->with('showViolationPoints', (bool) ($setting->show_violation_points ?? false));
        });

        View::composer('layouts.app', function ($view) {
            $waliKelasMenu = null;
            if (auth()->check()) {
                try {
                    $waliKelasMenu = ClassRoom::where('user_id', auth()->id())->first(['id', 'name']);
                } catch (\Throwable $e) {
                    $waliKelasMenu = null;
                }
            }
            $view->with('waliKelasMenu', $waliKelasMenu);
        });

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
