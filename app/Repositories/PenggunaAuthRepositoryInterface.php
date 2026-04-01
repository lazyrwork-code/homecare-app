<?php

namespace App\Repositories;

use App\Models\User;

interface PenggunaAuthRepositoryInterface
{
    public function findByEmailOrPhone(array $data): ?User;
    public function revokeAllSessions(User $user): void;
    public function createSession(User $user): array;
    public function verifyOtp(array $data): array;
    public function reactivate(array $data): array;
    public function loginWithGoogle(array $googleData): array;
}