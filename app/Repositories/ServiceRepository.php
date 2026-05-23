<?php

namespace App\Repositories;

use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class ServiceRepository
{
    public function all(): Collection
    {
        return Service::with(['caregivers', 'serviceOptions'])
            ->orderBy('order')
            ->orderByDesc('created_at')
            ->get();
    }

    public function find(int $id): ?Service
    {
        return Service::with(['caregivers', 'serviceOptions'])->find($id);
    }

    public function store(array $validated, ?object $photo = null): Service
    {
        if ($photo) {
            $validated['photo'] = $photo->store('services', 'public');
        }

        // Pisahkan data relasi dari data utama
        $caregiverNames = $validated['caregivers'] ?? [];
        $options        = $validated['options']    ?? [];

        $data = collect($validated)
            ->except(['caregivers', 'options'])
            ->toArray();

        $service = Service::create($data);

        $this->syncCaregivers($service, $caregiverNames);

        // Simpan options kalau tipe Layanan Paket
        if (!empty($options)) {
            $this->syncOptions($service, $options);
        }

        return $service->load(['caregivers', 'serviceOptions']);
    }

    public function update(Service $service, array $validated, ?object $photo = null): Service
    {
        if ($photo) {
            if ($service->photo) {
                Storage::disk('public')->delete($service->photo);
            }
            $validated['photo'] = $photo->store('services', 'public');
        }

        $caregiverNames = $validated['caregivers'] ?? [];
        $options        = $validated['options']    ?? [];

        $data = collect($validated)
            ->except(['caregivers', 'options'])
            ->toArray();

        $wasActive = $service->is_active;
        $service->update($data);
        $nowActive = $service->is_active;

        // ── Cascade is_active ke option & caregiver ──────────
        if ($wasActive && !$nowActive) {
            // Parent dinonaktifkan → nonaktifkan semua option master
            $service->serviceOptions()->update(['is_active' => false]);

            // Nonaktifkan pivot caregiver_services
            $service->caregivers()->updateExistingPivot(
                $service->caregivers()->pluck('users.id')->toArray(),
                ['is_active' => false]
            );

            // Nonaktifkan caregiver_service_prices untuk semua option service ini
            $optionIds = $service->serviceOptions()->pluck('id');
            \App\Models\CaregiverServicePrice::whereIn('service_option_id', $optionIds)
                ->update(['is_active' => false]);
        }
        // ─────────────────────────────────────────────────────

        $this->syncCaregivers($service, $caregiverNames);

        if ($validated['type'] === 'Layanan Paket') {
            $this->syncOptions($service, $options);
        } else {
            $service->serviceOptions()->delete();
        }

        return $service->fresh(['caregivers', 'serviceOptions']);
    }

    public function destroy(Service $service): void
    {
        if ($service->photo) {
            Storage::disk('public')->delete($service->photo);
        }

        $service->serviceOptions()->delete();
        $service->caregivers()->detach();
        $service->delete();
    }

    // ── Private Helpers ───────────────────────────────────

    private function syncCaregivers(Service $service, array $caregiverNames): void
    {
        if (empty($caregiverNames)) {
            $service->caregivers()->detach();
            return;
        }

        // Cari user_id dari caregiver_profiles berdasarkan profession
        $userIds = \App\Models\CaregiverProfile::whereIn('profession', $caregiverNames)
            ->pluck('user_id');

        $service->caregivers()->sync($userIds);
    }

    private function syncOptions(Service $service, array $options): void
    {
        // Hapus options lama, replace dengan yang baru
        $service->serviceOptions()->delete();

        foreach ($options as $option) {
            $service->serviceOptions()->create([
                'option_name'   => $option['option_name'],
                'type'          => $option['type'] ?? 'Layanan Paket',
                'duration'      => $option['duration'],
                'duration_unit' => $option['duration_unit'],
                'base_price'    => $option['base_price'],
                'price_unit'    => $option['price_unit'],
                'description'   => $option['description'] ?? null,
                'is_active'     => $option['is_active'] ?? true,
            ]);
        }
    }
}