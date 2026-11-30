<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'partner_type' => $this->partner_type,
            'company_name' => $this->company_name,
            'registration_number' => $this->registration_number,
            'professional_status' => $this->professional_status,
            'account_status' => $this->account_status,
            'city' => $this->city,
            'address' => $this->address,
            'bio' => $this->bio,
            'avatar' => $this->avatar_path,
            'show_phone' => (bool) $this->show_phone,
            'show_email' => (bool) $this->show_email,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
