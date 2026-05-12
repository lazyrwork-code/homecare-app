<?php

namespace App\Repositories;

use App\Models\CaregiverServicePrice;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Collection;

class CaregiverServiceRepository
{
    /**
     * Ambil semua layanan milik caregiver.
     * $filter: 'all' | 'active' | 'inactive'
     */
    public function getByCaregiver(User $caregiver, string $filter = 'all'): Collection
    {
        $query = $caregiver->services()
            ->where('services.is_active', true)
            ->with([
                'serviceOptions.caregiverPrices' => function ($q) use ($caregiver) {
                    $q->where('caregiver_id', $caregiver->id);
                },
            ])
            ->withPivot('is_active', 'custom_price')
            ->orderBy('order');

        if ($filter === 'active') {
            $query->wherePivot('is_active', true);
        } elseif ($filter === 'inactive') {
            $query->wherePivot('is_active', false);
        }

        return $query->get();
    }

    /**
     * Ambil detail satu layanan milik caregiver.
     */
    public function findByCaregiver(User $caregiver, int $serviceId): ?Service
    {
        return $caregiver->services()
            ->where('services.id', $serviceId)
            ->with([
                'serviceOptions.caregiverPrices' => function ($q) use ($caregiver) {
                    $q->where('caregiver_id', $caregiver->id);
                },
            ])
            ->withPivot('is_active', 'custom_price')
            ->first();
    }

    public function getCounts(User $caregiver): array
    {
        $all = $caregiver->services()
            ->where('services.is_active', true)
            ->count();

        $active = $caregiver->services()
            ->where('services.is_active', true)
            ->wherePivot('is_active', true)
            ->count();

        $inactive = $caregiver->services()
            ->where('services.is_active', true)
            ->wherePivot('is_active', false)
            ->count();

        return [
            'total'    => $all,
            'active'   => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Update status + tarif (Layanan Langsung)
     * Update status + tarif per opsi (Layanan Paket)
     */
    public function update(User $caregiver, Service $service, array $data): Service
    {
        if ($service->type === 'Layanan Langsung') {
            $caregiver->services()->updateExistingPivot($service->id, [
                'is_active'    => $data['is_active'],
                'custom_price' => $data['custom_price'],
            ]);
        }

        if ($service->type === 'Layanan Paket' && !empty($data['options'])) {
            $caregiver->services()->updateExistingPivot($service->id, [
                'is_active' => $data['is_active'],
            ]);

            foreach ($data['options'] as $optionData) {
                CaregiverServicePrice::updateOrCreate(
                    [
                        'caregiver_id'      => $caregiver->id,
                        'service_option_id' => $optionData['id'],
                    ],
                    [
                        'custom_price' => $optionData['custom_price'],
                        'is_active'    => $optionData['is_active'],
                    ]
                );
            }
        }

        return $this->findByCaregiver($caregiver, $service->id);
    }

    public function updateLangsung(User $caregiver, Service $service, array $data): Service
    {
        $caregiver->services()->updateExistingPivot($service->id, [
            'is_active'    => $data['is_active'],
            'custom_price' => $data['custom_price'],
        ]);

        return $this->findByCaregiver($caregiver, $service->id);
    }

    public function updatePaket(User $caregiver, Service $service, array $data): Service
    {
        // Update harga & status per option dulu
        foreach ($data['options'] as $optionData) {
            CaregiverServicePrice::updateOrCreate(
                [
                    'caregiver_id'      => $caregiver->id,
                    'service_option_id' => $optionData['id'],
                ],
                [
                    'custom_price' => $optionData['custom_price'],
                    'is_active'    => $optionData['is_active'],
                ]
            );
        }

        // ── Auto-nonaktif pivot ──────────────────────────────
        $allOptionIds = $service->serviceOptions()->pluck('id');

        $aktifCount = CaregiverServicePrice::where('caregiver_id', $caregiver->id)
            ->whereIn('service_option_id', $allOptionIds)
            ->where('is_active', true)
            ->count();

        $sudahAdaIds = CaregiverServicePrice::where('caregiver_id', $caregiver->id)
            ->whereIn('service_option_id', $allOptionIds)
            ->pluck('service_option_id');

        $belumAdaCount = $allOptionIds->diff($sudahAdaIds)->count();

        $pivotIsActive = ($aktifCount + $belumAdaCount) > 0;

        $caregiver->services()->updateExistingPivot($service->id, [
            'is_active' => $pivotIsActive,
        ]);
        // ────────────────────────────────────────────────────

        return $this->findByCaregiver($caregiver, $service->id);
    }
}