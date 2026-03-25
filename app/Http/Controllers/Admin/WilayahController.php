<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WilayahRequest;
use App\Http\Resources\WilayahResource;
use App\Repositories\WilayahRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly WilayahRepository $repository) {}

    public function index(Request $request, string $type): JsonResponse
    {
        $paginator = $this->repository->paginate($type, $request->only([
            'search',
            'parent_code',
            'per_page',
        ]));

        return $this->success(
            "Data {$type} berhasil diambil.",
            [
                'data'  => WilayahResource::collection($paginator->items()),
                'meta'  => [
                    'current_page' => $paginator->currentPage(),
                    'last_page'    => $paginator->lastPage(),
                    'from'         => $paginator->firstItem(),
                    'to'           => $paginator->lastItem(),
                    'total'        => $paginator->total(),
                ],
                'links' => [
                    'first' => $paginator->url(1),
                    'last'  => $paginator->url($paginator->lastPage()),
                    'prev'  => $paginator->previousPageUrl(),
                    'next'  => $paginator->nextPageUrl(),
                ],
            ]
        );
    }

    public function store(WilayahRequest $request, string $type): JsonResponse
    {
        $item = $this->repository->create($type, $request->validated());

        return $this->success(
            "{$type} berhasil ditambahkan.",
            new WilayahResource($item),
            201
        );
    }

    public function show(string $type, string $id): JsonResponse
    {
        $item = $this->repository->findOrFail($type, $id);

        return $this->success(
            "Detail {$type}.",
            new WilayahResource($item)
        );
    }

    public function update(WilayahRequest $request, string $type, string $id): JsonResponse
    {
        $item = $this->repository->update($type, $id, $request->validated());

        return $this->success(
            "{$type} berhasil diperbarui.",
            new WilayahResource($item)
        );
    }

    public function destroy(string $type, string $id): JsonResponse
    {
        $this->repository->delete($type, $id);

        return $this->success("{$type} berhasil dihapus.");
    }
}