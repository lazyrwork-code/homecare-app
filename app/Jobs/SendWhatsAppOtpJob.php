<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsAppOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $backoff = 10;

    public function __construct(
        protected User $user,
        protected string $otp,
    ) {}

    public function handle(WhatsAppService $service): void
    {
        Log::info('Mencoba mengirim OTP WhatsApp', [
            'user_id' => $this->user->id,
            'phone'   => $this->user->phone,
        ]);

        $sent = $service->sendOtp($this->user->phone, $this->otp, $this->user->name);

        if (!$sent) {
            throw new \RuntimeException("Gagal mengirim OTP WhatsApp ke {$this->user->phone}");
        }

        Log::info('OTP WhatsApp berhasil dikirim', ['user_id' => $this->user->id]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Gagal mengirim OTP WhatsApp setelah semua retry', [
            'user_id' => $this->user->id,
            'phone'   => $this->user->phone,
            'error'   => $e->getMessage(),
        ]);
    }
}