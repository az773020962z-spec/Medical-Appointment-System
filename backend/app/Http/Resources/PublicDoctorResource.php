<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PublicDoctorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $path = $this->image_path;

        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'title' => $this->title,
            'image_url' => is_string($path) && preg_match('#^/storage/doctors/[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)$#D', $path)
                ? $path : null,
            'departments' => $this->departments->map(fn (object $d) => ['id' => $d->id, 'name' => $d->name])->values()->all(),
            'specialties' => $this->specialties->map(fn (object $s) => ['id' => $s->id, 'name' => $s->name])->values()->all(),
            'biography' => $this->when(property_exists($this->resource, 'biography'), fn () => $this->biography),
        ];
    }
}
