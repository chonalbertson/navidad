<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyRelationship extends Model
{
    use BelongsToFamily;

    protected $fillable = [
        'family_id',
        'member_id',
        'related_member_id',
        'relationship_type',
        'is_direct',
        'is_verified',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_direct' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'member_id');
    }

    public function relatedMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'related_member_id');
    }
}
