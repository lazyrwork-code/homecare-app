<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppOtpJob implements ShouldQueue
{
    private WhatsAppService $service;
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected $user,
        protected string $otp,
    ) {
        $this->service = app(WhatsAppService::class);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Log
        Log::info('SendWhatsAppOtpJob', [
            'rawPhone' => $this->user->phone,
            'otp' => $this->otp,
            'recipient' => $this->user->name,
        ]);
        $sent = $this->service->sendOtp($this->user->phone, $this->otp, $this->user->name);

        Log::info('OTP Whatsapp sent', [
            'sent' => $sent,
        ]);

        if (!$sent) {
            Log::warning('OTP Whatsapp gagal terkirim, silakan verifikasi ulang di bagian profil', [
                'user_id' => $this->user->id,
                'phone'   => $this->user->phone,
            ]);
        }
        else {
            Log::info('OTP Whatsapp berhasil dikirim');
        }
    }
}
