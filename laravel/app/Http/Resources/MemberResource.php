<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'age'                      => $this->age,
            'membership_no'            => $this->membership_no,
            'first_name'               => $this->first_name,
            'last_name'                => $this->last_name,
            'full_name'                => trim("{$this->first_name} {$this->last_name}"),
            'contact_number'           => $this->contact_number,
            'email'                    => $this->email,
            'emergency_contact_number' => $this->emergency_contact_number,
            'address'                  => $this->address,
            'date_of_birth'            => $this->date_of_birth?->toDateString(),
            'gender'                   => $this->gender,
            'is_active'                => (bool) $this->is_active,
            'membership_start'         => $this->membership_start?->format('F j, Y - g:i A'),
            'membership_end'           => $this->membership_end?->format('F j, Y - g:i A'),
            'can_renew'                => (bool) $this->can_renew,
            'photo_url'                => $this->photo_url,
            'qr_token'                 => $this->qr_token,
            'qr_code_url'              => route('api.members.getQrCode', $this->id),
        ];
    }
}