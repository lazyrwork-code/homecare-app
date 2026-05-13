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
        $wasActive = $option->is_active;
        $option->update($validated);
        $nowActive = $option->is_active;

        if ($wasActive && !$nowActive) {
            \App\Models\CaregiverServicePrice::where('service_option_id', $option->id)
                ->update(['is_active' => false]);

            $service = $option->service->load([
                'serviceOptions' => fn($q) => $q->where('is_active', true),
                'caregivers',
            ]);

            $activeOptionIds = $service->serviceOptions->pluck('id');

            foreach ($service->caregivers as $caregiver) {
                $adaAktif = \App\Models\CaregiverServicePrice::where('caregiver_id', $caregiver->id)
                    ->whereIn('service_option_id', $activeOptionIds)
                    ->where('is_active', true)
                    ->exists();

                $sudahAdaIds = \App\Models\CaregiverServicePrice::where('caregiver_id', $caregiver->id)
                    ->whereIn('service_option_id', $activeOptionIds)
                    ->pluck('service_option_id');

                $adaBelumAda = $activeOptionIds->diff($sudahAdaIds)->isNotEmpty();

                if (!$adaAktif && !$adaBelumAda) {
                    $service->caregivers()->updateExistingPivot($caregiver->id, [
                        'is_active' => false,
                    ]);
                }
            }
        }

        return $option->fresh();
    }

    public function destroy(ServiceOption $option): void
    {
        $option->delete();
    }
}