<?php

namespace App\Http\Resources\Caregiver;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaregiverServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $caregiver = $request->attributes->get('caregiver_user');

        $pivot = $this->caregivers
            ->where('id', $caregiver->id)
            ->first()?->pivot;

        $isActive    = $pivot?->is_active ?? false;
        $customPrice = $pivot?->custom_price;

        $data = [
            'id'                   => $this->id,
            'name'                 => $this->name,
            'type'                 => $this->type,
            'description'          => $this->description,
            'special_requirements' => $this->special_requirements,
            'duration'             => $this->duration,
            'duration_unit'        => $this->duration_unit,
            'price_unit'           => $this->price_unit,
            'photo'                => $this->photo
                                        ? asset('storage/' . $this->photo)
                                        : null,
            'is_active'            => $isActive,
            'base_price'           => $this->base_price,
            'custom_price'         => $customPrice ?? $this->base_price,
        ];

        if ($this->type === 'Layanan Paket') {
            $data['options'] = $this->serviceOptions
                ->map(function ($option) use ($caregiver) {
                    $caregiverPrice = $option->caregiverPrices
                        ->where('caregiver_id', $caregiver->id)
                        ->first();

                    // is_active per caregiver dari caregiver_service_prices
                    // fallback ke master jika belum ada record
                    $isActiveOption = $caregiverPrice ? (bool) $caregiverPrice->is_active : $option->is_active;

                    return [
                        'id'            => $option->id,
                        'option_name'   => $option->option_name,
                        'duration'      => $option->duration,
                        'duration_unit' => $option->duration_unit,
                        'price_unit'    => $option->price_unit,
                        'description'   => $option->description,
                        'is_active'     => $isActiveOption,
                        'base_price'    => $option->base_price,
                        'custom_price'  => $caregiverPrice?->custom_price ?? $option->base_price,
                    ];
                })
                ->filter(fn($opt) => $opt['is_active']) // filter setelah map, pakai is_active per caregiver
                ->values();
        }

        return $data;
    }
}