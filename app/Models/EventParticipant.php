<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Database\Factories\EventParticipantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EventParticipant extends Model
{
    /** @use HasFactory<EventParticipantFactory> */
    use BelongsToFamily, HasFactory;

    protected $fillable = [
        'family_id',
        'event_id',
        'family_member_id',
        'status',
        'confirmed_at',
        'has_revealed',
        'first_revealed_at',
        'reveal_count',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'has_revealed' => 'boolean',
            'first_revealed_at' => 'datetime',
            'reveal_count' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'family_member_id');
    }

    public function accessCodes(): HasMany
    {
        return $this->hasMany(FamilyAccessCode::class);
    }

    public function activeAccessCode(): HasOne
    {
        return $this->hasOne(FamilyAccessCode::class)->where('status', 'active')->latestOfMany();
    }

    public function wishlist(): HasOne
    {
        return $this->hasOne(Wishlist::class);
    }

    public function giverAssignments(): HasMany
    {
        return $this->hasMany(DrawAssignment::class, 'giver_participant_id');
    }

    public function receiverAssignments(): HasMany
    {
        return $this->hasMany(DrawAssignment::class, 'receiver_participant_id');
    }
}
