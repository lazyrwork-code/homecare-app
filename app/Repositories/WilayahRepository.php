<?php

namespace App\Repositories;

use App\Models\Provinsi;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WilayahRepository
{
    private function resolveModel(string $type): string
    {
        return match($type) {
            'provinsi'  => Provinsi::class,
            'kabupaten' => Kabupaten::class,
            'kecamatan' => Kecamatan::class,
            'kelurahan' => Kelurahan::class,
            default     => abort(404, 'Tipe wilayah tidak valid.')
        };
    }

    private function parentField(string $type): ?string
    {
        return match($type) {
            'kabupaten' => 'provinsi_code',
            'kecamatan' => 'kabupaten_code',
            'kelurahan' => 'kecamatan_code',
            default     => null,
        };
    }

    public function paginate(string $type, array $filters = []): LengthAwarePaginator
    {
        $model       = $this->resolveModel($type);
        $search      = $filters['search'] ?? null;
        $parentField = $this->parentField($type);
        $parentCode  = $filters['parent_code'] ?? null;
        $perPage     = $filters['per_page'] ?? 15;

        $query = $model::query()->orderBy('code');

        if ($search) {
            $query->where(fn($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
            );
        }

        if ($parentField && $parentCode) {
            $query->where($parentField, $parentCode);
        }

        return $query->paginate($perPage);
    }

    public function create(string $type, array $data): object
    {
        $model = $this->resolveModel($type);
        return $model::create($data);
    }

    public function findOrFail(string $type, string $id): object
    {
        $model = $this->resolveModel($type);
        return $model::findOrFail($id);
    }

    public function update(string $type, string $id, array $data): object
    {
        $item = $this->findOrFail($type, $id);
        $item->update($data);
        return $item->fresh();
    }

    public function delete(string $type, string $id): void
    {
        $item = $this->findOrFail($type, $id);
        $item->delete();
    }
}