<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ListingMediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'url' => asset('storage/'.$this->path),
            'path' => $this->path,
            'sort_order' => $this->sort_order,
            'moderation_status' => $this->moderation_status,
        ];
    }
}
