<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RatingCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'category_name' => $this->category_name,
            'description'   => $this->description,
            'is_active'     => $this->is_active,
            'created_at'    => $this->created_at?->format('d/m/Y H:i'),
            'updated_at'    => $this->updated_at?->format('d/m/Y H:i'),
        ];
    }
}