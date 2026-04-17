<?php

namespace App\Jobs;

use App\Mail\OtpVerificationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailOtpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected $user,
        protected string $otp,
        protected $customEmail = null,
    ) { }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $email = $this->user->email;
        if($this->customEmail !== null){
            $email = $this->customEmail;
        }

        Log::info('Mencoba mengirim email OTP Pengguna', [
            'user_id' => $this->user->id,
            'email'   => $email,
        ]);

        // Kirim via email
        try {
            Mail::to($email)->send(new OtpVerificationMail($this->otp, $this->user->name));

            Log::info('Email OTP berhasil dikirim');
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email OTP Pengguna', [
                'user_id' => $this->user->id,
                'email'   => $email,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}
