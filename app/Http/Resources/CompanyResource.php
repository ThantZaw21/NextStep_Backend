<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'registration_number' => $this->registration_number,
            'description' => $this->description,
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'industry' => $this->industry,
            'company_size' => $this->company_size,
            'founded_year' => $this->founded_year,
            'facebook_url' => $this->facebook_url,
            'logo_url' => $this->logo?->file_path
                ? asset('storage/' . $this->logo->file_path)
                : null,

            'address' => $this->whenLoaded('address', function () {
                return new AddressResource($this->address);
            }),
        ];
    }
}
