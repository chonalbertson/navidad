<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Database\Factories\GiftBudgetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GiftBudget extends Model
{
    /** @use HasFactory<GiftBudgetFactory> */
    use BelongsToFamily, HasFactory;

    protected $fillable = [
        'family_id',
        'event_id',
        'min_amount',
        'max_amount',
        'recommended_amount',
        'currency',
        'comments',
    ];

    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'recommended_amount' => 'decimal:2',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
