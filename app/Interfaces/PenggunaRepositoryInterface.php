<?php

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface PenggunaRepositoryInterface
{
    public function all(): Collection;
    public function allTrashed(): Collection;
    public function restore(int $id): ?User;
    public function forceDelete(int $id): bool;
    public function find(int $id): ?User;
    public function findTrashed(int $id): ?User;
    public function store(array $validated, array $files = []): User;
    public function update(User $user, array $validated, array $files = []): User;
    public function updatePhoto(User $user, string $path): User;
    public function destroy(User $user): void;
}