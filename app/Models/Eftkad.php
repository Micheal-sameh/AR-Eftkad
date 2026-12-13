<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Eftkad extends Model
{
    use HasFactory;

    protected $fillable = [
        'membership_code',
        'date',
        'correspondence_address',
        'mass_attendence',
        'needs',
        'communication_means',
        'attend_meetings',
        'need_eftkad_from_meeting',
        'father_confession',
        'mother_confession',
        'children_confession',
        'father_confessor',
        'mother_confessor',
        'children_confessor',
        'need_eftkad_by_father',
        'location',
        'location_url',
        'general_notes',
        'father_membership_code',
        'servant_membership_code',
        'type',
    ];

    protected $casts = [
        'needs' => 'array',
        'communication_means' => 'array',
    ];

    /** Who recorded the visit; still named after their account is deleted. */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'membership_code')->withTrashed();
    }

    public function shares(): HasMany
    {
        return $this->hasMany(EftkadShare::class);
    }

    public function seen(): HasMany
    {
        return $this->hasMany(EftkadSeen::class);
    }

    protected function membershipCode(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : strtoupper($value),
        );
    }

    protected function fatherMembershipCode(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : strtoupper($value),
        );
    }

    protected function servantMembershipCode(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : strtoupper($value),
        );
    }
}
