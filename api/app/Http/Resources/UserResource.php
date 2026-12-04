<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status_slug' => $this->status_slug,
            'status_title' => $this->status_title,
            'created_at' => $this->created_at->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
        ];
    }
}
