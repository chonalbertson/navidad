<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draw extends Model
{
    use BelongsToFamily;

    protected $fillable = [
        'family_id',
        'event_id',
        'version_number',
        'algorithm_version',
        'status',
        'participants_count',
        'restrictions_snapshot',
        'compatibility_stats',
        'executed_by',
        'executed_at',
        'annulled_by',
        'annulled_at',
        'annulment_reason',
        'verification_hash',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'participants_count' => 'integer',
            'restrictions_snapshot' => 'array',
            'compatibility_stats' => 'array',
            'executed_at' => 'datetime',
            'annulled_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DrawAssignment::class);
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function annuller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annulled_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(DrawAuditLog::class);
    }
}
