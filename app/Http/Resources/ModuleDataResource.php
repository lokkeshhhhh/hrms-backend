<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ModuleDataResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return match (true) {
            is_array($this->resource) => $this->resource,
            $this->resource instanceof Arrayable => $this->resource->toArray(),
            default => ['value' => $this->resource],
        };
    }
}
