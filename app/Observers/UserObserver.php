<?php

namespace App\Observers;

use App\Models\User;
use App\Services\FCMService;

class UserObserver
{
    protected $fcm;

    public function __construct(FCMService $fcm)
    {
        $this->fcm = $fcm;
    }

    public function updated(User $user)
    {
        \Log::info('UserObserver triggered', ['user_id' => $user->id]);

        if (empty($user->fcm_token)) return;

        $this->fcm->sendSilentToToken($user->fcm_token, [
            'type'   => 'PROFILE_UPDATED',
            'module' => 'pengguna',
        ]);
    }
}