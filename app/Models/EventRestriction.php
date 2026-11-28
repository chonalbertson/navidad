<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRestriction extends Model
{
    use BelongsToFamily;

    protected $fillable = [
        'family_id',
        'event_id',
        'rule_type',
        'giver_member_id',
        'receiver_member_id',
        'is_bidirectional',
        'is_active',
        'is_exception',
        'reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_bidirectional' => 'boolean',
            'is_active' => 'boolean',
            'is_exception' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function giverMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'giver_member_id');
    }

    public function receiverMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'receiver_member_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
