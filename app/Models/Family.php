<?php

namespace App\Models;

use Database\Factories\FamilyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Family extends Model
{
    /** @use HasFactory<FamilyFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'cover_photo_path',
        'description',
        'settings',
        'timezone',
        'currency',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'family_user')
            ->withPivot(['role', 'permissions'])
            ->withTimestamps();
    }

    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function relationships(): HasMany
    {
        return $this->hasMany(FamilyRelationship::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function accessCodes(): HasMany
    {
        return $this->hasMany(FamilyAccessCode::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(EventMedia::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
