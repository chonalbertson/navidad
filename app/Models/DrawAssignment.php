<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DrawAssignment extends Model
{
    use BelongsToFamily;

    protected $fillable = [
        'family_id',
        'event_id',
        'draw_id',
        'giver_participant_id',
        'receiver_participant_id',
        'giver_member_id',
        'receiver_member_id',
        'is_revealed',
        'revealed_at',
        'revealed_ip',
    ];

    protected function casts(): array
    {
        return [
            'is_revealed' => 'boolean',
            'revealed_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function draw(): BelongsTo
    {
        return $this->belongsTo(Draw::class);
    }

    public function giverParticipant(): BelongsTo
    {
        return $this->belongsTo(EventParticipant::class, 'giver_participant_id');
    }

    public function receiverParticipant(): BelongsTo
    {
        return $this->belongsTo(EventParticipant::class, 'receiver_participant_id');
    }

    public function giverMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'giver_member_id');
    }

    public function receiverMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'receiver_member_id');
    }

    public function secretMessages(): HasMany
    {
        return $this->hasMany(SecretMessage::class);
    }
}
