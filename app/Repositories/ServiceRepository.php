<?php

namespace App\Repositories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class ServiceRepository
{
    public function all(): Collection
    {
        return Service::orderBy('name')->get();
    }

    public function find(int $id): ?Service
    {
        return Service::find($id);
    }

    public function store(array $validated, ?object $photo = null): Service
    {
        if ($photo) {
            $validated['photo'] = $photo->store('services', 'public');
        }

        return Service::create($validated);
    }

    public function update(Service $service, array $validated, ?object $photo = null): Service
    {
        if ($photo) {
            if ($service->photo) {
                Storage::disk('public')->delete($service->photo);
            }
            $validated['photo'] = $photo->store('services', 'public');
        }

        $service->update($validated);

        return $service->fresh();
    }

    public function destroy(Service $service): void
    {
        if ($service->photo) {
            Storage::disk('public')->delete($service->photo);
        }

        $service->delete();
    }
}