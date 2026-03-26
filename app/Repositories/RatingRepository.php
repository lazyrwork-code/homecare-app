<?php

namespace App\Repositories;

use App\Models\Rating;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RatingRepository
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $search  = $filters['search']   ?? null;
        $perPage = $filters['per_page'] ?? 10;

        return Rating::query()
            ->with([
                'reviewer',
                'reviewee',
                'ratingCategory',
                'order',
            ])
            ->when($search, fn($q) => $q
                ->whereHas('reviewer', fn($q) => $q
                    ->where('name', 'like', "%{$search}%")
                )
                ->orWhereHas('reviewee', fn($q) => $q
                    ->where('name', 'like', "%{$search}%")
                )
                ->orWhereHas('ratingCategory', fn($q) => $q
                    ->where('category_name', 'like', "%{$search}%")
                )
            )
            ->latest()
            ->paginate($perPage);
    }

    public function findOrFail(int $id): Rating
    {
        return Rating::with([
            'reviewer',
            'reviewee',
            'ratingCategory',
            'order',
        ])->findOrFail($id);
    }

    public function delete(int $id): void
    {
        $this->findOrFail($id)->delete();
    }
}