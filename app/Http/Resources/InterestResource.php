<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InterestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'listing_title' => $this->whenLoaded('listing', fn () => $this->listing->title),
            'percentage' => $this->percentage,
            'guaranteed_amount' => $this->guaranteed_amount,
            'status' => $this->status,
            'note' => $this->note,
            'user' => $this->whenLoaded('user', fn () => ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
