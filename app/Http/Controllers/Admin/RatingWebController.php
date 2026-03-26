<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\RatingResource;
use App\Repositories\RatingRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RatingWebController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly RatingRepository $repository
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->repository->paginate(
            $request->only(['search', 'per_page'])
        );

        return $this->success('Data rating berhasil diambil.', [
            'data' => RatingResource::collection($paginator->items()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'from'         => $paginator->firstItem(),
                'to'           => $paginator->lastItem(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $item = $this->repository->findOrFail($id);

        return $this->success('Detail rating.', new RatingResource($item));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->repository->delete($id);

        return $this->success('Rating berhasil dihapus.');
    }
}