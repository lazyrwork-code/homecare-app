<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caregiver\UpdateCaregiverServiceRequest;
use App\Http\Requests\Caregiver\UpdateLangsungRequest;
use App\Http\Requests\Caregiver\UpdatePaketRequest;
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

    public function show(Request $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');
        $found     = $this->repository->findByCaregiver($caregiver, $service->id);

        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        return $this->success('Detail layanan berhasil diambil.', new CaregiverServiceResource($found));
    }

    // method lama — tetap ada untuk backward compatibility
    public function update(UpdateCaregiverServiceRequest $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');
        $data      = $request->validated();

        $found = $this->repository->findByCaregiver($caregiver, $service->id);
        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        if ($service->type !== 'Layanan Langsung') {
            return $this->error('Gunakan endpoint /langsung untuk layanan ini.', 422);
        }

        if ($data['custom_price'] < $service->base_price) {
            return $this->error('Tarif tidak boleh lebih rendah dari harga standar.', 422);
        }

        $updated = $this->repository->update($caregiver, $service, $data);

        return $this->success('Layanan berhasil diperbarui.', new CaregiverServiceResource($updated));
    }

    /**
     * PUT /api/caregiver/layanan/{service}/langsung
     */
    public function updateLangsung(UpdateLangsungRequest $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');
        $data      = $request->validated();

        $found = $this->repository->findByCaregiver($caregiver, $service->id);
        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        if ($service->type !== 'Layanan Langsung') {
            return $this->error('Layanan ini bukan tipe Layanan Langsung.', 422);
        }

        if ($data['custom_price'] < $service->base_price) {
            return $this->error('Tarif tidak boleh lebih rendah dari harga standar yang ditentukan.', 422);
        }

        $updated = $this->repository->updateLangsung($caregiver, $service, $data);

        return $this->success('Layanan langsung berhasil diperbarui.', new CaregiverServiceResource($updated));
    }

    /**
     * PUT /api/caregiver/layanan/{service}/paket
     */
    public function updatePaket(UpdatePaketRequest $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');
        $data      = $request->validated();

        $found = $this->repository->findByCaregiver($caregiver, $service->id);
        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        if ($service->type !== 'Layanan Paket') {
            return $this->error('Layanan ini bukan tipe Layanan Paket.', 422);
        }

        // Validasi custom_price >= base_price per option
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

        $updated = $this->repository->updatePaket($caregiver, $service, $data);

        return $this->success('Layanan paket berhasil diperbarui.', new CaregiverServiceResource($updated));
    }

    public function showLangsung(Request $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');

        if ($service->type !== 'Layanan Langsung') {
            return $this->error('Layanan ini bukan tipe Layanan Langsung.', 422);
        }

        $found = $this->repository->findByCaregiver($caregiver, $service->id);
        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        return $this->success('Detail layanan langsung berhasil diambil.', new CaregiverServiceResource($found));
    }

    public function showPaket(Request $request, Service $service): JsonResponse
    {
        $caregiver = $request->attributes->get('caregiver_user');

        if ($service->type !== 'Layanan Paket') {
            return $this->error('Layanan ini bukan tipe Layanan Paket.', 422);
        }

        $found = $this->repository->findByCaregiver($caregiver, $service->id);
        if (!$found) {
            return $this->error('Layanan tidak ditemukan.', 404);
        }

        return $this->success('Detail layanan paket berhasil diambil.', new CaregiverServiceResource($found));
    }
}