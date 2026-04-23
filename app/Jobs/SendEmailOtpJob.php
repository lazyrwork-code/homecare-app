<?php

namespace App\Jobs;

use App\Mail\OtpVerificationMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendEmailOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $backoff = 10;

    public function __construct(
        protected User $user,
        protected string $otp,
    ) {}

    public function handle(): void
    {
        Log::info('Mencoba mengirim email OTP', [
            'user_id' => $this->user->id,
            'email'   => $this->user->email,
        ]);

        Mail::to($this->user->email)
            ->send(new OtpVerificationMail($this->otp, $this->user->name));

        Log::info('Email OTP berhasil dikirim', ['user_id' => $this->user->id]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Gagal mengirim email OTP setelah semua retry', [
            'user_id' => $this->user->id,
            'email'   => $this->user->email,
            'error'   => $e->getMessage(),
        ]);
    }
}