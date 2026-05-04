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