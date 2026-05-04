<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Repositories\ServiceRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ServiceRepository $repository
    ) {}

    public function index(): JsonResponse
    {
        $services = $this->repository->all();

        return $this->success('Daftar layanan berhasil diambil.', ServiceResource::collection($services));
    }

    public function publicIndex(): JsonResponse
    {
        $services = Service::where('is_active', true)
            ->orderBy('order')
            ->get(['id', 'name', 'photo', 'type', 'order']);

        $data = $services->map(fn($s) => [
            'id'    => $s->id,
            'name'  => $s->name,
            'type'  => $s->type,
            'order' => $s->order,
            'photo' => $s->photo ? asset('storage/' . $s->photo) : null,
        ]);

        return $this->success('Daftar layanan berhasil diambil.', $data);
    }

    public function publicShow(Service $service): JsonResponse
    {
        if (!$service->is_active) {
            return $this->error('Layanan tidak ditemukan.');
        }

        $service->load('caregivers');

        if ($service->type === 'Layanan Paket') {
            $service->load([
                'serviceOptions' => fn($q) => $q->where('is_active', true)
                    ->select(['id', 'service_id', 'option_name', 'duration', 'duration_unit', 'base_price', 'price_unit', 'description']),
            ]);
        }

        return $this->success('Detail layanan berhasil diambil.', new ServiceResource($service));
    }

    public function show(Service $service): JsonResponse
    {
        $service->load(['caregivers', 'serviceOptions']);
        return $this->success('Detail layanan berhasil diambil.', new ServiceResource($service));
    }

    public function store(ServiceRequest $request): JsonResponse
    {
        $service = $this->repository->store(
            $request->validated(),
            $request->file('photo')
        );

        return $this->success('Layanan berhasil ditambahkan.', new ServiceResource($service), 201);
    }

    public function update(ServiceRequest $request, Service $service): JsonResponse
    {
        $updated = $this->repository->update(
            $service,
            $request->validated(),
            $request->file('photo')
        );

        return $this->success('Layanan berhasil diperbarui.', new ServiceResource($updated));
    }

    public function destroy(Service $service): JsonResponse
    {
        $this->repository->destroy($service);

        return $this->success('Layanan berhasil dihapus.');
    }
}