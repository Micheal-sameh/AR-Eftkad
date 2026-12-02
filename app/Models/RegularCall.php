<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** A family on the regular calls list (see the create_regular_calls_tables migration). */
class RegularCall extends Model
{
    public const ACTIVE = 'active';
    public const CLOSED = 'closed';

    /** How often a leader may ask for the family to be called, in days. */
    public const FREQUENCIES = [3, 7];

    public const ANSWERED = 'answered';
    public const NO_ANSWER = 'no_answer';
    public const NEEDS_HELP = 'needs_help';
    public const OUTCOMES = [self::ANSWERED, self::NO_ANSWER, self::NEEDS_HELP];

    protected $fillable = [
        'membership_code',
        'eftkad_id',
        'servant_membership_code',
        'frequency_days',
        'next_call_at',
        'last_called_at',
        'needs_attention',
        'status',
        'assigned_by',
    ];

    protected $casts = [
        'next_call_at' => 'date',
        'last_called_at' => 'datetime',
        'needs_attention' => 'boolean',
        'frequency_days' => 'integer',
    ];

    public function eftkad(): BelongsTo
    {
        return $this->belongsTo(Eftkad::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RegularCallLog::class)->latest('id');
    }

    public function lastLog(): HasOne
    {
        return $this->hasOne(RegularCallLog::class)->latestOfMany();
    }
}
