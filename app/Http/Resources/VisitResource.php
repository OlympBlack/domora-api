<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisitResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'listing_id' => $this->listing_id,
            'listing_title' => $this->whenLoaded('listing', fn () => $this->listing->title),
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'message' => $this->message,
            'status' => $this->status,
            'requester' => $this->whenLoaded('requester', fn () => ['id' => $this->requester->id, 'name' => $this->requester->name]),
            'owner' => $this->whenLoaded('owner', fn () => ['id' => $this->owner->id, 'name' => $this->owner->name]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
