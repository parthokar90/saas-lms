<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;

use Illuminate\Http\Resources\Json\JsonResource;

class LiveClassResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'title'      => $this->title,
            'start_time' => $this->start_time,
            'duration'   => $this->duration . ' mins',
            'max_seats'  => $this->max_seats,
            'created_at' => $this->created_at->diffForHumans(),
        ];
    }
}
