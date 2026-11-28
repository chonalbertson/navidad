<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Database\Factories\WishlistItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WishlistItem extends Model
{
    /** @use HasFactory<WishlistItemFactory> */
    use BelongsToFamily, HasFactory;

    protected $fillable = [
        'wishlist_id',
        'family_id',
        'name',
        'description',
        'image_path',
        'reference_url',
        'priority',
        'estimated_price',
        'comments',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'estimated_price' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function wishlist(): BelongsTo
    {
        return $this->belongsTo(Wishlist::class);
    }
}
