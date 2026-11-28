<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecretMessage extends Model
{
    use BelongsToFamily;

    protected $fillable = [
        'family_id',
        'event_id',
        'draw_assignment_id',
        'sender_member_id',
        'recipient_member_id',
        'direction',
        'sender_alias',
        'message',
        'is_read',
        'read_at',
        'is_flagged',
        'moderation_status',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'is_flagged' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function drawAssignment(): BelongsTo
    {
        return $this->belongsTo(DrawAssignment::class);
    }

    public function senderMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'sender_member_id');
    }

    public function recipientMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'recipient_member_id');
    }
}
