<?php

namespace App\Repositories;

use App\Models\RatingCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RatingCategoryRepository
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $search  = $filters['search']   ?? null;
        $perPage = $filters['per_page'] ?? 10;

        return RatingCategory::query()
            ->when($search, fn($q) => $q
                ->where('category_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
            )
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): RatingCategory
    {
        return RatingCategory::create($data);
    }

    public function findOrFail(int $id): RatingCategory
    {
        return RatingCategory::findOrFail($id);
    }

    public function update(int $id, array $data): RatingCategory
    {
        $item = $this->findOrFail($id);
        $item->update($data);
        return $item->fresh();
    }

    public function delete(int $id): void
    {
        $this->findOrFail($id)->delete();
    }
}