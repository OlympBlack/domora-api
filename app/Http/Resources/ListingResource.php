<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'kind' => $this->kind,
            'price' => $this->price,
            'city' => $this->city,
            'status' => $this->status,
            'availability' => $this->availability,
            'is_available_immediately' => (bool) $this->is_available_immediately,
            'available_from' => $this->available_from?->toDateString(),
            'views_count' => $this->views_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'rejection_note' => $this->rejection_note,
            'rejection_reason' => $this->whenLoaded('rejectionReason', fn () => $this->rejectionReason?->label),
            'property' => $this->whenLoaded('property', fn () => new PropertyResource($this->property)),
            'media' => $this->whenLoaded('media', fn () => ListingMediaResource::collection($this->media)),
            'is_favorite' => $this->when(isset($this->is_favorite), (bool) $this->is_favorite),
            'partner' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'avatar' => $this->user->avatar_path,
                'city' => $this->user->city,
                'company_name' => $this->user->company_name,
                'professional_status' => $this->user->professional_status,
                'member_since' => $this->user->created_at?->toIso8601String(),
                'phone' => $this->user->show_phone ? $this->user->phone : null,
                'email' => $this->user->show_email ? $this->user->email : null,
            ]),
        ];
    }
}
