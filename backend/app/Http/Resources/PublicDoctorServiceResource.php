<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PublicDoctorServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service_id' => $this->service_id,
            'name' => $this->name,
            'duration_minutes' => (int) $this->duration_minutes,
            'price' => number_format((float) $this->price, 2, '.', ''),
            'currency' => $this->currency,
            'effective_from' => $this->effective_from,
        ];
    }
}
