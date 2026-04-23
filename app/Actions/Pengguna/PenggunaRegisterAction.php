<?php

namespace App\Actions\Pengguna;

use App\Models\Role;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\DB;

class PenggunaRegisterAction
{
    public function __construct(
        protected OtpService $otp
    ) {}

    public function execute(array $data): array
    {
        $byPhone = !empty($data['phone']);
        $type    = $byPhone ? 'phone' : 'email';
        $otpCode = $this->otp->generate();

        $user = DB::transaction(function () use ($data, $otpCode, $byPhone, $type) {
            // Hapus akun soft-deleted dengan identifier yang sama
            User::onlyTrashed()
                ->where($type, $data[$type])
                ->forceDelete();

            $user = User::create([
                'name'     => 'Pengguna',
                'email'    => $data['email'] ?? $this->placeholderEmailFromPhone($data['phone']),
                'phone'    => $data['phone'] ?? null,
                'role'     => 'pengguna',
                'role_id'  => Role::where('slug', 'user')->value('id'),
                'status'   => 'active',
                'password' => $data['password'],
            ]);

            $this->otp->send($user, $type, $otpCode);

            return $user;
        });

        $response = [
            'user' => [
                'id'   => $user->id,
                'name' => $user->name,
                $type  => $user->{$type},
            ],
        ];

        if (config('app.debug')) {
            $response['otp_debug'] = $otpCode;
        }

        return $response;
    }

    private function placeholderEmailFromPhone(?string $phone): string
    {
        $digits = $phone
            ? preg_replace('/[^0-9]/', '', $phone)
            : \Illuminate\Support\Str::random(8);

        return 'hp' . $digits . '@local.invalid';
    }
}