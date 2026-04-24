<?php

namespace App\Http\Resources;

use App\Models\CaregiverSchedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaregiverScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'day'        => $this->day,
            'day_label'  => $this->day_label,
            'start_time' => $this->start_time,
            'end_time'   => $this->end_time,
            'is_active'  => $this->is_active,
        ];
    }
}