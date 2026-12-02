<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegularCallResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $eftkad = $this->eftkad;
        $last = $this->lastLog;

        return [
            'id' => $this->id,
            'membership_code' => $this->membership_code,
            'eftkad_id' => $this->eftkad_id,
            'address' => $eftkad?->location ?: $eftkad?->correspondence_address,
            'location_url' => $eftkad?->location_url,
            'servant_membership_code' => $this->servant_membership_code,
            'frequency_days' => $this->frequency_days,
            'next_call_at' => $this->next_call_at?->format('d-m-Y'),
            // Days past the due date (0 = due today, negative = not due yet); null when unscheduled.
            'days_overdue' => $this->next_call_at ? (int) $this->next_call_at->diffInDays(today(), false) : null,
            'last_called_at' => $this->last_called_at?->format('d-m-Y'),
            'needs_attention' => (bool) $this->needs_attention,
            'status' => $this->status,
            'last_log' => $last ? new RegularCallLogResource($last) : null,
        ];
    }
}
