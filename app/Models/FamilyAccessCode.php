<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyAccessCode extends Model
{
    use BelongsToFamily;

    protected $fillable = [
        'family_id',
        'event_id',
        'event_participant_id',
        'family_member_id',
        'code_prefix',
        'code_hash',
        'plain_code_encrypted',
        'status',
        'expires_at',
        'failed_attempts',
        'locked_until',
        'last_used_at',
        'last_ip',
        'generated_by',
    ];

    protected $hidden = [
        'code_hash',
        'plain_code_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(EventParticipant::class, 'event_participant_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'family_member_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
