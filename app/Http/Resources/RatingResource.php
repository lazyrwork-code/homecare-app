<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RatingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'rating'          => $this->rating,
            'review'          => $this->review,
            'reviewer'        => $this->whenLoaded('reviewer', fn() => [
                'id'   => $this->reviewer->id,
                'name' => $this->reviewer->name,
            ]),
            'reviewee'        => $this->whenLoaded('reviewee', fn() => [
                'id'   => $this->reviewee->id,
                'name' => $this->reviewee->name,
            ]),
            'rating_category' => $this->whenLoaded('ratingCategory', fn() => [
                'id'            => $this->ratingCategory->id,
                'category_name' => $this->ratingCategory->category_name,
            ]),
            'order'           => $this->whenLoaded('order', fn() => [
                'id' => $this->order->id,
            ]),
            'created_at'      => $this->created_at?->format('d/m/Y H:i'),
        ];
    }
}