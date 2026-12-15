<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LeaveResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->attributesToArray() + [
            'status_label' => $this->resource->statusValue()->label(),
            'leave_type' => $this->whenLoaded('leaveType'),
            'employee' => $this->whenLoaded('employee'),
            'leave_year' => $this->whenLoaded('leaveYear'),
        ];
    }
}
