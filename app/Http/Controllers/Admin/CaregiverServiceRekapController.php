<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\UpdateCaregiverServiceRequest;
use App\Http\Requests\Service\UpdateLayananOptionRequest;
use App\Http\Resources\Rekap\RekapCaregiverResource;
use App\Http\Resources\Rekap\RekapCaregiverDetailResource;
use App\Http\Resources\Rekap\RekapLayananResource;
use App\Http\Resources\Rekap\RekapLayananDetailResource;
use App\Http\Resources\Rekap\RekapLayananEditResource;
use App\Http\Resources\Rekap\RekapLayananOptionEditResource;
use App\Models\Service;
use App\Models\User;
use App\Repositories\CaregiverServiceRekapRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class CaregiverServiceRekapController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverServiceRekapRepository $repository
    ) {}

    // ── Rekap Caregiver ───────────────────────────────────

    public function rekapCaregiver(): JsonResponse
    {
        $data = $this->repository->getAllCaregivers();

        return $this->success(
            'Rekap caregiver berhasil diambil.',
            RekapCaregiverResource::collection($data)
        );
    }

    public function rekapCaregiverDetail(int $id): JsonResponse
    {
        $caregiver = $this->repository->getCaregiverDetail($id);

        $services = $caregiver->services->map(function ($service) use ($caregiver) {
            $pivot   = $service->pivot;
            $data    = [
                'id'            => $service->id,
                'name'          => $service->name,
                'type'          => $service->type,
                'duration'      => $service->duration,
                'duration_unit' => $service->duration_unit,
                'base_price'    => $service->base_price,
                'price_unit'    => $service->price_unit,
                'custom_price'  => $pivot->custom_price ?? $service->base_price,
                'is_active'     => (bool) $pivot->is_active,
            ];

            if ($service->type === 'Layanan Paket') {
                $options = $service->serviceOptions->map(function ($option) use ($caregiver) {
                    $price = \App\Models\CaregiverServicePrice::where('caregiver_id', $caregiver->id)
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
                })->values();

                $totalPaketAktif         = $options->filter(fn($o) => $o['is_active'])->count();
                $data['options']          = $options;
                $data['total_paket']      = $options->count();
                $data['total_paket_aktif']    = $totalPaketAktif;
                $data['total_paket_nonaktif'] = $options->count() - $totalPaketAktif;

                unset($data['base_price'], $data['custom_price']);
            }

            return $data;
        });

        return $this->success('Detail rekap caregiver berhasil diambil.', [
            'caregiver' => [
                'id'         => $caregiver->id,
                'name'       => $caregiver->name,
                'profession' => $caregiver->caregiverProfile?->profession ?? '—',
            ],
            'services' => RekapCaregiverDetailResource::collection($services),
        ]);
    }

    public function rekapCaregiverServiceEdit(int $id, int $serviceId): JsonResponse
    {
        $data = $this->repository->getCaregiverServiceEditData($id, $serviceId);

        if (empty($data)) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        return $this->success(
            'Data edit layanan caregiver berhasil diambil.',
            new RekapLayananEditResource((object) $data)
        );
    }

    public function updateCaregiverService(UpdateCaregiverServiceRequest $request, int $id, int $serviceId): JsonResponse
    {
        $caregiver = User::findOrFail($id);
        $service   = Service::with('serviceOptions')->findOrFail($serviceId);

        $pivot = $caregiver->services()->where('service_id', $serviceId)->first();
        if (!$pivot) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        if ($service->type === 'Layanan Langsung' && isset($request->custom_price)) {
            if ($request->custom_price < $service->base_price) {
                return $this->error('Tarif tidak boleh lebih rendah dari harga standar.', 422);
            }
        }

        if ($service->type === 'Layanan Paket' && $request->options) {
            foreach ($request->options as $optionData) {
                $option = $service->serviceOptions->find($optionData['id']);
                if ($option && $optionData['custom_price'] < $option->base_price) {
                    return $this->error(
                        "Tarif paket \"{$option->option_name}\" tidak boleh lebih rendah dari harga standar.",
                        422
                    );
                }
            }
        }

        $this->repository->updateCaregiverService($caregiver, $service, $request->validated());

        return $this->success('Layanan caregiver berhasil diperbarui.');
    }

    // ── Rekap Layanan ─────────────────────────────────────

    public function rekapLayanan(): JsonResponse
    {
        $data = $this->repository->getAllLayanan();

        return $this->success(
            'Rekap layanan berhasil diambil.',
            RekapLayananResource::collection($data)
        );
    }

    public function rekapLayananDetail(int $id): JsonResponse
    {
        $service    = $this->repository->getLayananDetail($id);
        $caregivers = $service->caregivers->map(
            fn($caregiver) => $this->repository->mapLayananDetailCaregiverPublic($service, $caregiver)
        );

        return $this->success('Detail rekap layanan berhasil diambil.', [
            'service' => [
                'id'            => $service->id,
                'name'          => $service->name,
                'type'          => $service->type,
                'duration'      => $service->duration,
                'duration_unit' => $service->duration_unit,
                'total_paket'   => $service->serviceOptions->count(),
            ],
            'caregivers' => RekapLayananDetailResource::collection($caregivers),
        ]);
    }

    public function rekapLayananDetailPaket(int $serviceId, int $caregiverId): JsonResponse
    {
        $data = $this->repository->getLayananDetailPaket($serviceId, $caregiverId);

        return $this->success('Detail paket caregiver berhasil diambil.', $data);
    }

    public function rekapLayananCaregiverEdit(int $serviceId, int $caregiverId): JsonResponse
    {
        $data = $this->repository->getCaregiverServiceEditData($caregiverId, $serviceId);

        if (empty($data)) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        return $this->success(
            'Data edit layanan caregiver berhasil diambil.',
            new RekapLayananEditResource((object) $data)
        );
    }

    public function updateLayananCaregiver(UpdateCaregiverServiceRequest $request, int $serviceId, int $caregiverId): JsonResponse
    {
        return $this->updateCaregiverService($request, $caregiverId, $serviceId);
    }

    public function rekapLayananOptionEdit(int $serviceId, int $caregiverId, int $optionId): JsonResponse
    {
        $data = $this->repository->getOptionEditData($serviceId, $caregiverId, $optionId);

        if (empty($data)) {
            return $this->error('Layanan tidak ditemukan untuk caregiver ini.', 404);
        }

        return $this->success(
            'Data edit option berhasil diambil.',
            new RekapLayananOptionEditResource((object) $data)
        );
    }

    public function updateLayananOption(UpdateLayananOptionRequest $request, int $serviceId, int $caregiverId, int $optionId): JsonResponse
    {
        $service   = Service::with('serviceOptions')->findOrFail($serviceId);
        $caregiver = User::findOrFail($caregiverId);
        $option    = $service->serviceOptions()->where('is_active', true)->findOrFail($optionId);

        if ($request->custom_price < $option->base_price) {
            return $this->error(
                "Tarif tidak boleh lebih rendah dari harga standar ({$option->option_name}).",
                422
            );
        }

        $this->repository->updateLayananOption($caregiver, $service, $optionId, $request->validated());

        return $this->success('Tarif paket berhasil diperbarui.');
    }
}