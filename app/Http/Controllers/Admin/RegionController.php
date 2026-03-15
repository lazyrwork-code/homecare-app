<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Region\RegionRequest;
use App\Repositories\RegionRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class RegionController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RegionRepository $repository
    ) {}

    public function index(): JsonResponse
    {
        $regions = $this->repository->all();

        return $this->success('Daftar wilayah berhasil diambil.', $regions);
    }

    public function store(RegionRequest $request): JsonResponse
    {
        $region = $this->repository->store($request->validated());

        return $this->success('Wilayah berhasil ditambahkan.', $region, 201);
    }

    public function show(int $id): JsonResponse
    {
        $region = $this->repository->find($id);

        if (!$region) {
            return $this->error('Wilayah tidak ditemukan.', status: 404);
        }

        return $this->success('Detail wilayah berhasil diambil.', $region);
    }

    public function update(RegionRequest $request, int $id): JsonResponse
    {
        $region = $this->repository->find($id);

        if (!$region) {
            return $this->error('Wilayah tidak ditemukan.', status: 404);
        }

        $updated = $this->repository->update($region, $request->validated());

        return $this->success('Wilayah berhasil diperbarui.', $updated);
    }

    public function destroy(int $id): JsonResponse
    {
        $region = $this->repository->find($id);

        if (!$region) {
            return $this->error('Wilayah tidak ditemukan.', status: 404);
        }

        $this->repository->destroy($region);

        return $this->success('Wilayah berhasil dihapus.');
    }
}