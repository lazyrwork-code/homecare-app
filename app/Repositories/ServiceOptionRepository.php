<?php

namespace App\Repositories;

use App\Models\Service;
use App\Models\ServiceOption;
use Illuminate\Database\Eloquent\Collection;

class ServiceOptionRepository
{
    public function allByService(Service $service): Collection
    {
        return $service->serviceOptions()->orderBy('option_name')->get();
    }

    public function find(int $id): ?ServiceOption
    {
        return ServiceOption::find($id);
    }

    public function store(Service $service, array $validated): ServiceOption
    {
        return $service->serviceOptions()->create($validated);
    }

    public function update(ServiceOption $option, array $validated): ServiceOption
    {
        $option->update($validated);

        return $option->fresh();
    }

    public function destroy(ServiceOption $option): void
    {
        $option->delete();
    }
}