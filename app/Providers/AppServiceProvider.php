<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use App\Interfaces\PenggunaAuthRepositoryInterface;
use App\Repositories\PenggunaAuthRepository;
use App\Interfaces\AdminRepositoryInterface;
use App\Repositories\AdminRepository;
use App\Interfaces\PenggunaRepositoryInterface;
use App\Repositories\PenggunaRepository;
use App\Interfaces\PatientDataRepositoryInterface;
use App\Repositories\PatientDataRepository;
use App\Repositories\CaregiverScheduleRepository;
use App\Interfaces\CaregiverScheduleRepositoryInterface;
use App\Services\FCMService;
use App\Models\User;
use App\Observers\UserObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PenggunaAuthRepositoryInterface::class, PenggunaAuthRepository::class);
        $this->app->bind(AdminRepositoryInterface::class, AdminRepository::class);
        $this->app->bind(PenggunaRepositoryInterface::class, PenggunaRepository::class);
        $this->app->bind(PatientDataRepositoryInterface::class, PatientDataRepository::class);
        $this->app->bind(CaregiverScheduleRepositoryInterface::class, CaregiverScheduleRepository::class);
       
        $this->app->singleton(FCMService::class, function ($app) {
            return new FCMService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(UserObserver::class);
        
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
        ResetPassword::createUrlUsing(function ($user, string $token) {
            return config('app.url').'/reset-password?token='.$token.'&email='.$user->email;
        });

        ResetPassword::toMailUsing(function ($user, string $token) {
            $url = config('app.url').'/reset-password?token='.$token.'&email='.$user->email;

            return (new MailMessage)
                ->subject('Reset Password Akun SOMA Homecare')
                ->greeting('Halo,')
                ->line('Kami menerima permintaan untuk mengatur ulang password akun SOMA Homecare Anda.')
                ->line('Silakan klik tombol di bawah ini untuk membuat password baru.')
                ->action('Reset Password', $url)
                ->line('Link reset password ini hanya berlaku selama 60 menit.')
                ->line('Jika Anda tidak merasa meminta reset password, abaikan saja email ini.')
                ->salutation("Salam hangat,\nTim SOMA Homecare");
        });
    }
}
