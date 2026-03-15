<?php

namespace App\Repositories;

use App\Models\Region;
use Illuminate\Database\Eloquent\Collection;

class RegionRepository
{
    public function all(): Collection
    {
        return Region::with('kabupaten')->get();
    }

    public function find(int $id): ?Region
    {
        return Region::with('kabupaten')->find($id);
    }

    public function store(array $validated): Region
    {
        return Region::create([
            'name'         => $validated['name'],
            'kabupaten_id' => $validated['kabupaten_id'],
            'description'  => $validated['description'] ?? null,
            'is_active'    => $validated['is_active'] ?? true,
        ]);
    }

    public function update(Region $region, array $validated): Region
    {
        foreach (['name', 'kabupaten_id', 'description', 'is_active'] as $field) {
            if (array_key_exists($field, $validated)) {
                $region->$field = $validated[$field];
            }
        }

        $region->save();

        return $region->fresh('kabupaten');
    }

    public function destroy(Region $region): void
    {
        $region->delete();
    }
}