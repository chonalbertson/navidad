<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Database\Factories\WishlistFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wishlist extends Model
{
    /** @use HasFactory<WishlistFactory> */
    use BelongsToFamily, HasFactory;

    protected $fillable = [
        'family_id',
        'event_id',
        'event_participant_id',
        'family_member_id',
        'title',
        'general_notes',
    ];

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

    public function items(): HasMany
    {
        return $this->hasMany(WishlistItem::class)->orderBy('sort_order');
    }
}
