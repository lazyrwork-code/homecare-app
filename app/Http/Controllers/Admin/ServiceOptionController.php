<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\ServiceOptionRequest;
use App\Http\Resources\ServiceOptionResource;
use App\Models\Service;
use App\Models\ServiceOption;
use App\Repositories\ServiceOptionRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class ServiceOptionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly ServiceOptionRepository $repository
    ) {}

    public function index(Service $service): JsonResponse
    {
        $options = $this->repository->allByService($service);

        return $this->success('Daftar opsi layanan berhasil diambil.', ServiceOptionResource::collection($options));
    }

    public function show(Service $service, ServiceOption $option): JsonResponse
    {
        return $this->success('Detail opsi layanan berhasil diambil.', new ServiceOptionResource($option));
    }

    public function store(ServiceOptionRequest $request, Service $service): JsonResponse
    {
        $option = $this->repository->store($service, $request->validated());

        return $this->success('Opsi layanan berhasil ditambahkan.', new ServiceOptionResource($option), 201);
    }

    public function update(ServiceOptionRequest $request, Service $service, ServiceOption $option): JsonResponse
    {
        $updated = $this->repository->update($option, $request->validated());

        return $this->success('Opsi layanan berhasil diperbarui.', new ServiceOptionResource($updated));
    }

    public function destroy(Service $service, ServiceOption $option): JsonResponse
    {
        $this->repository->destroy($option);

        return $this->success('Opsi layanan berhasil dihapus.');
    }
}