<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegularCallLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'called_by' => $this->called_by,
            'outcome' => $this->outcome,
            'note' => $this->note,
            'called_at' => $this->created_at?->format('d-m-Y H:i'),
        ];
    }
}
