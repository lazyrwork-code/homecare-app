<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caregiver\UpdateCaregiverServiceRequest;
use App\Http\Resources\Caregiver\CaregiverServiceResource;
use App\Models\Service;
use App\Repositories\CaregiverServiceRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaregiverServiceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverServiceRepository $repository
    ) {}

    /**
     * GET /api/caregiver/layanan?filter=all|active|inactive
     */
    public function index(Request $request): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');
        $filter    = $request->query('filter', 'all');

        $services = $this->repository->getByCaregiver($caregiver, $filter);
        $counts   = $this->repository->getCounts($caregiver);

        return $this->success('Daftar layanan berhasil diambil.', [
            'meta' => $counts,
            'data' => CaregiverServiceResource::collection($services),
        ]);
    }

    /**
     * GET /api/caregiver/layanan/{service}
     */
    public function show(Request $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');
        $found     = $this->repository->findByCaregiver($caregiver, $service->id);

        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        return $this->success(
            'Detail layanan berhasil diambil.',
            new CaregiverServiceResource($found)
        );
    }

    /**
     * PUT /api/caregiver/layanan/{service}
     */
    public function update(UpdateCaregiverServiceRequest $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');
        $data      = $request->validated();

        $found = $this->repository->findByCaregiver($caregiver, $service->id);

        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        // Validasi harga Layanan Langsung
        if ($service->type === 'Layanan Langsung') {
            if ($data['custom_price'] < $service->base_price) {
                return $this->error(
                    'Tarif tidak boleh lebih rendah dari harga standar yang ditentukan.',
                    422
                );
            }
        }

        // Validasi harga per option Layanan Paket
        if ($service->type === 'Layanan Paket' && !empty($data['options'])) {
            $service->load('serviceOptions');
            foreach ($data['options'] as $optionData) {
                $option = $service->serviceOptions->find($optionData['id']);
                if ($option && $optionData['custom_price'] < $option->base_price) {
                    return $this->error(
                        "Tarif paket \"{$option->option_name}\" tidak boleh lebih rendah dari harga standar.",
                        422
                    );
                }
            }
        }

        $updated = $this->repository->update($caregiver, $service, $data);

        return $this->success(
            'Layanan berhasil diperbarui.',
            new CaregiverServiceResource($updated)
        );
    }
}