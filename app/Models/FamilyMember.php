<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Database\Factories\FamilyMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FamilyMember extends Model
{
    /** @use HasFactory<FamilyMemberFactory> */
    use BelongsToFamily, HasFactory, SoftDeletes;

    protected $fillable = [
        'family_id',
        'first_name',
        'last_name',
        'dni',
        'nickname',
        'gender',
        'photo_path',
        'birth_date',
        'email',
        'phone',
        'bio',
        'is_minor',
        'guardian_member_id',
        'generation_level',
        'tree_position_x',
        'tree_position_y',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_minor' => 'boolean',
            'generation_level' => 'integer',
            'tree_position_x' => 'integer',
            'tree_position_y' => 'integer',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(self::class, 'guardian_member_id');
    }

    public function wards(): HasMany
    {
        return $this->hasMany(self::class, 'guardian_member_id');
    }

    public function relationships(): HasMany
    {
        return $this->hasMany(FamilyRelationship::class, 'member_id');
    }

    public function relatedToRelationships(): HasMany
    {
        return $this->hasMany(FamilyRelationship::class, 'related_member_id');
    }

    public function participations(): HasMany
    {
        return $this->hasMany(EventParticipant::class, 'family_member_id');
    }

    public function accessCodes(): HasMany
    {
        return $this->hasMany(FamilyAccessCode::class, 'family_member_id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class, 'family_member_id');
    }

    public function sentSecretMessages(): HasMany
    {
        return $this->hasMany(SecretMessage::class, 'sender_member_id');
    }

    public function receivedSecretMessages(): HasMany
    {
        return $this->hasMany(SecretMessage::class, 'recipient_member_id');
    }
}
