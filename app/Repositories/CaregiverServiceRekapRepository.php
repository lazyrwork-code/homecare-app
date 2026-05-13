<?php

namespace App\Repositories;

use App\Models\CaregiverServicePrice;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CaregiverServiceRekapRepository
{
    // ── Rekap Caregiver ───────────────────────────────────

    public function getAllCaregivers(): Collection
    {
        return User::caregiver()
            ->with([
                'caregiverProfile:user_id,profession',
                'services' => fn($q) => $q->where('services.is_active', true)
                    ->withPivot('is_active', 'custom_price')
                    ->with(['serviceOptions' => fn($q) => $q->where('is_active', true)]),
            ])
            ->get()
            ->map(fn($user) => $this->mapCaregiverSummary($user));
    }

    public function getCaregiverDetail(int $id): User
    {
        return User::with([
            'caregiverProfile:user_id,profession',
            'services' => fn($q) => $q->where('services.is_active', true)
                ->withPivot('is_active', 'custom_price')
                ->with(['serviceOptions' => fn($q) => $q->where('is_active', true)]),
        ])->findOrFail($id);
    }

    public function getCaregiverServiceEditData(int $caregiverId, int $serviceId): array
    {
        $caregiver = User::with('caregiverProfile:user_id,profession')->findOrFail($caregiverId);
        $service   = Service::with([
            'serviceOptions' => fn($q) => $q->where('is_active', true),
        ])->findOrFail($serviceId);

        $pivot = $caregiver->services()
            ->where('service_id', $serviceId)
            ->withPivot('is_active', 'custom_price', 'updated_at')
            ->first();

        if (!$pivot) return [];

        $data = [
            'id'                   => $service->id,
            'name'                 => $service->name,
            'type'                 => $service->type,
            'duration'             => $service->duration,
            'duration_unit'        => $service->duration_unit,
            'standard_price'       => $service->base_price,
            'price_unit'           => $service->price_unit,
            'custom_price'         => $pivot->pivot->custom_price ?? $service->base_price,
            'is_active'            => (bool) $pivot->pivot->is_active,
            'caregiver_name'       => $caregiver->name,
            'caregiver_profession' => $caregiver->caregiverProfile?->profession ?? '—',
            'updated_at'           => $pivot->pivot->updated_at
                ? Carbon::parse($pivot->pivot->updated_at)->format('d M Y, H:i')
                : '—',
        ];

        if ($service->type === 'Layanan Paket') {
            $options = $service->serviceOptions->map(function ($option) use ($caregiverId) {
                $price = CaregiverServicePrice::where('caregiver_id', $caregiverId)
                    ->where('service_option_id', $option->id)
                    ->first();
                return [
                    'id'           => $option->id,
                    'option_name'  => $option->option_name,
                    'base_price'   => $option->base_price,
                    'price_unit'   => $option->price_unit,
                    'custom_price' => $price?->custom_price ?? $option->base_price,
                    'is_active'    => $price ? (bool) $price->is_active : true,
                ];
            });

            $data['options']           = $options;
            $data['total_paket']       = $options->count();
            $data['total_paket_aktif'] = $options->filter(fn($o) => $o['is_active'])->count();

            unset($data['standard_price'], $data['custom_price']);
        }

        return $data;
    }

    // ── Rekap Layanan ─────────────────────────────────────

    public function getAllLayanan(): Collection
    {
        return Service::where('is_active', true)
            ->with([
                'caregivers' => fn($q) => $q->withPivot('is_active', 'custom_price'),
            ])
            ->orderBy('order')
            ->get()
            ->map(fn($service) => $this->mapLayananSummary($service));
    }

    public function getLayananDetail(int $id): Service
    {
        return Service::with([
            'serviceOptions' => fn($q) => $q->where('is_active', true),
            'caregivers'     => fn($q) => $q
                ->withPivot('is_active', 'custom_price')
                ->with('caregiverProfile:user_id,profession'),
        ])->findOrFail($id);
    }

    public function getLayananDetailPaket(int $serviceId, int $caregiverId): array
    {
        $service   = Service::with([
            'serviceOptions' => fn($q) => $q->where('is_active', true),
        ])->findOrFail($serviceId);
        $caregiver = User::with('caregiverProfile:user_id,profession')->findOrFail($caregiverId);

        $options = $service->serviceOptions->map(function ($option) use ($caregiverId) {
            $price = CaregiverServicePrice::where('caregiver_id', $caregiverId)
                ->where('service_option_id', $option->id)
                ->first();
            return [
                'id'            => $option->id,
                'option_name'   => $option->option_name,
                'duration'      => $option->duration,
                'duration_unit' => $option->duration_unit,
                'base_price'    => $option->base_price,
                'price_unit'    => $option->price_unit,
                'custom_price'  => $price?->custom_price ?? $option->base_price,
                'is_active'     => $price ? (bool) $price->is_active : true,
            ];
        });

        return [
            'service' => [
                'id'   => $service->id,
                'name' => $service->name,
                'type' => $service->type,
            ],
            'caregiver' => [
                'id'         => $caregiver->id,
                'name'       => $caregiver->name,
                'profession' => $caregiver->caregiverProfile?->profession ?? '—',
            ],
            'options' => $options,
        ];
    }

    public function getOptionEditData(int $serviceId, int $caregiverId, int $optionId): array
    {
        $service   = Service::with('serviceOptions')->findOrFail($serviceId);
        $caregiver = User::with('caregiverProfile:user_id,profession')->findOrFail($caregiverId);
        $option    = $service->serviceOptions()->where('is_active', true)->findOrFail($optionId);

        $pivot = $caregiver->services()
            ->where('service_id', $serviceId)
            ->withPivot('is_active', 'updated_at')
            ->first();

        if (!$pivot) return [];

        $price = CaregiverServicePrice::where('caregiver_id', $caregiverId)
            ->where('service_option_id', $optionId)
            ->first();

        return [
            'id'                   => $service->id,
            'name'                 => $service->name,
            'type'                 => $service->type,
            'duration'             => $option->duration,
            'duration_unit'        => $option->duration_unit,
            'standard_price'       => $option->base_price,
            'price_unit'           => $option->price_unit,
            'custom_price'         => $price?->custom_price ?? $option->base_price,
            'is_active'            => $price ? (bool) $price->is_active : true,
            'caregiver_name'       => $caregiver->name,
            'caregiver_profession' => $caregiver->caregiverProfile?->profession ?? '—',
            'updated_at'           => $pivot->pivot->updated_at
                ? Carbon::parse($pivot->pivot->updated_at)->format('d M Y, H:i')
                : '—',
        ];
    }

    // ── Update ────────────────────────────────────────────

    public function updateCaregiverService(User $caregiver, Service $service, array $data): void
    {
        $pivotData = ['is_active' => $data['is_active']];

        if ($service->type === 'Layanan Langsung' && isset($data['custom_price'])) {
            $pivotData['custom_price'] = $data['custom_price'];
        }

        $caregiver->services()->updateExistingPivot($service->id, $pivotData);

        if ($service->type === 'Layanan Paket' && !empty($data['options'])) {
            foreach ($data['options'] as $optionData) {
                CaregiverServicePrice::updateOrCreate(
                    [
                        'caregiver_id'      => $caregiver->id,
                        'service_option_id' => $optionData['id'],
                    ],
                    ['custom_price' => $optionData['custom_price']]
                );
            }
        }
    }

    public function updateLayananOption(User $caregiver, Service $service, int $optionId, array $data): void
    {
        CaregiverServicePrice::updateOrCreate(
            [
                'caregiver_id'      => $caregiver->id,
                'service_option_id' => $optionId,
            ],
            [
                'custom_price' => $data['custom_price'],
                'is_active'    => $data['is_active'],
            ]
        );

        $allOptionIds = $service->serviceOptions->pluck('id');

        $aktifCount = CaregiverServicePrice::where('caregiver_id', $caregiver->id)
            ->whereIn('service_option_id', $allOptionIds)
            ->where('is_active', true)
            ->count();

        $sudahAdaIds   = CaregiverServicePrice::where('caregiver_id', $caregiver->id)
            ->whereIn('service_option_id', $allOptionIds)
            ->pluck('service_option_id');
        $belumAdaCount = $allOptionIds->diff($sudahAdaIds)->count();

        $caregiver->services()->updateExistingPivot($service->id, [
            'is_active' => ($aktifCount + $belumAdaCount) > 0,
        ]);
    }

    // ── Private Helpers ───────────────────────────────────

    private function mapCaregiverSummary(User $user): array
    {
        $services     = $user->services;
        $totalLayanan = $services->count();
        $aktif        = 0;
        $nonaktif     = 0;

        foreach ($services as $service) {
            if ($service->type === 'Layanan Langsung') {
                $service->pivot->is_active ? $aktif++ : $nonaktif++;
            } elseif ($service->type === 'Layanan Paket') {
                $allOptionIds = $service->serviceOptions->pluck('id');

                $adaAktif = CaregiverServicePrice::where('caregiver_id', $user->id)
                    ->whereIn('service_option_id', $allOptionIds)
                    ->where('is_active', true)
                    ->exists();

                $sudahAdaIds = CaregiverServicePrice::where('caregiver_id', $user->id)
                    ->whereIn('service_option_id', $allOptionIds)
                    ->pluck('service_option_id');

                ($adaAktif || $allOptionIds->diff($sudahAdaIds)->isNotEmpty())
                    ? $aktif++
                    : $nonaktif++;
            }
        }

        return [
            'id'            => $user->id,
            'name'          => $user->name,
            'profession'    => $user->caregiverProfile?->profession ?? '—',
            'total_layanan' => $totalLayanan,
            'aktif'         => $aktif,
            'nonaktif'      => $nonaktif,
        ];
    }

    private function mapLayananSummary(Service $service): array
    {
        $caregivers = $service->caregivers;

        return [
            'id'              => $service->id,
            'name'            => $service->name,
            'type'            => $service->type,
            'total_caregiver' => $caregivers->count(),
            'aktif'           => $caregivers->where('pivot.is_active', true)->count(),
            'nonaktif'        => $caregivers->where('pivot.is_active', false)->count(),
        ];
    }

    // Ubah dari private ke public
    public function mapLayananDetailCaregiverPublic(Service $service, User $caregiver): array
    {
        return $this->mapLayananDetailCaregiver($service, $caregiver);
    }

    private function mapLayananDetailCaregiver(Service $service, User $caregiver): array
    {
        $pivot = $caregiver->pivot;

        $data = [
            'id'         => $caregiver->id,
            'name'       => $caregiver->name,
            'profession' => $caregiver->caregiverProfile?->profession ?? '—',
            'is_active'  => (bool) $pivot->is_active,
            'type'       => $service->type,
        ];

        if ($service->type === 'Layanan Langsung') {
            $data['custom_price'] = $pivot->custom_price ?? $service->base_price;
            $data['price_unit']   = $service->price_unit;
        }

        if ($service->type === 'Layanan Paket') {
            $totalPaket      = $service->serviceOptions->count();
            $totalPaketAktif = $service->serviceOptions->filter(function ($option) use ($caregiver) {
                $price = CaregiverServicePrice::where('caregiver_id', $caregiver->id)
                    ->where('service_option_id', $option->id)
                    ->first();
                return $price ? (bool) $price->is_active : true;
            })->count();

            $data['total_paket']          = $totalPaket;
            $data['total_paket_aktif']    = $totalPaketAktif;
            $data['total_paket_nonaktif'] = $totalPaket - $totalPaketAktif;
        }

        return $data;
    }
}