<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use BelongsToFamily, HasFactory, SoftDeletes;

    protected $fillable = [
        'family_id',
        'name',
        'slug',
        'event_type',
        'description',
        'cover_image_path',
        'celebration_date',
        'opens_at',
        'registration_deadline',
        'timezone',
        'min_budget',
        'max_budget',
        'currency',
        'max_participants',
        'status',
        'restriction_settings',
        'reveal_settings',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'celebration_date' => 'datetime',
            'opens_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'min_budget' => 'decimal:2',
            'max_budget' => 'decimal:2',
            'max_participants' => 'integer',
            'restriction_settings' => 'array',
            'reveal_settings' => 'array',
            'is_locked' => 'boolean',
        ];
    }

    public function participants(): HasMany
    {
        return $this->hasMany(EventParticipant::class);
    }

    public function accessCodes(): HasMany
    {
        return $this->hasMany(FamilyAccessCode::class);
    }

    public function restrictions(): HasMany
    {
        return $this->hasMany(EventRestriction::class);
    }

    public function draws(): HasMany
    {
        return $this->hasMany(Draw::class);
    }

    public function activeDraw(): HasOne
    {
        return $this->hasOne(Draw::class)->where('status', 'completed')->latestOfMany('version_number');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DrawAssignment::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function giftBudget(): HasOne
    {
        return $this->hasOne(GiftBudget::class);
    }

    public function secretMessages(): HasMany
    {
        return $this->hasMany(SecretMessage::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(EventNotification::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(EventMedia::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(EventInvitation::class);
    }

    public function drawAuditLogs(): HasMany
    {
        return $this->hasMany(DrawAuditLog::class);
    }
}
