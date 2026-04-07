<?php

namespace App\Interfaces;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface AdminRepositoryInterface
{
    public function all(): Collection;
    public function find(int $id): ?User;
    public function store(array $validated, array $files = []): User;
    public function update(User $admin, array $validated, array $files = []): User;
    public function updatePhoto(User $admin, string $path): User;
    public function destroy(User $admin): void;
    public function findWithRegions(int $id): ?User;
}