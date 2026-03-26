<?php

namespace App\Http\Resources;

use App\Models\UserShift;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserShiftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'      => $this->id,
            'date'    => $this->date?->format('Y-m-d'),
            'status'  => $this->status,
            'status_label' => UserShift::STATUSES[$this->status] ?? $this->status,
            'note'    => $this->note,

            // Relasi user
            'user' => $this->whenLoaded('user', fn() => [
                'id'      => $this->user->id,
                'name'    => $this->user->name,
                'email'   => $this->user->email,
                'phone'   => $this->user->phone,
                'role'    => $this->user->role,
                'role_id' => $this->user->role_id,
            ]),

            // Relasi shift
            'shift' => $this->whenLoaded('shift', fn() => [
                'id'          => $this->shift->id,
                'name'        => $this->shift->name,
                'start_time'  => $this->shift->start_time,
                'end_time'    => $this->shift->end_time,
                'is_overnight'=> $this->shift->is_overnight,
                'color'       => $this->shift->color,
            ]),

            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}