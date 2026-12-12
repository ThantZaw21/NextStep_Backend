<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'country' => $this->whenLoaded('country', fn() => [
                'id' => $this->country?->id,
                'name' => $this->country?->name,
            ]),

            'state' => $this->whenLoaded('state', fn() => [
                'id' => $this->state?->id,
                'name' => $this->state?->name,
            ]),

            'district' => $this->whenLoaded('district', fn() => [
                'id' => $this->district?->id,
                'name' => $this->district?->name,
            ]),

            'township' => $this->whenLoaded('township', fn() => [
                'id' => $this->township?->id,
                'name' => $this->township?->name,
            ]),

            'ward' => $this->whenLoaded('ward', fn() => [
                'id' => $this->ward?->id,
                'name' => $this->ward?->name,
            ]),
        ];
    }
}