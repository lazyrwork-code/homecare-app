<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RatingCategoryRequest;
use App\Http\Resources\RatingCategoryResource;
use App\Repositories\RatingCategoryRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RatingCategoryController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RatingCategoryRepository $repository
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->repository->paginate(
            $request->only(['search', 'per_page'])
        );

        return $this->success('Data kategori rating berhasil diambil.', [
            'data' => RatingCategoryResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    public function store(RatingCategoryRequest $request): JsonResponse
    {
        $item = $this->repository->create($request->validated());

        return $this->success(
            'Kategori rating berhasil ditambahkan.',
            new RatingCategoryResource($item),
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        $item = $this->repository->findOrFail($id);

        return $this->success(
            'Detail kategori rating.',
            new RatingCategoryResource($item)
        );
    }

    public function update(RatingCategoryRequest $request, int $id): JsonResponse
    {
        $item = $this->repository->update($id, $request->validated());

        return $this->success(
            'Kategori rating berhasil diperbarui.',
            new RatingCategoryResource($item)
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $this->repository->delete($id);

        return $this->success('Kategori rating berhasil dihapus.');
    }
}