<?php

namespace App\Models;

use App\Models\Concerns\BelongsToFamily;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventMedia extends Model
{
    use BelongsToFamily;

    protected $table = 'event_media';

    protected $fillable = [
        'family_id',
        'event_id',
        'uploaded_by_user_id',
        'uploaded_by_member_id',
        'media_type',
        'title',
        'disk',
        'file_path',
        'thumbnail_path',
        'mime_type',
        'file_size',
        'is_private',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_private' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function uploadedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    public function uploadedByMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'uploaded_by_member_id');
    }
}
