<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bureau extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'bureau_id');
    }

    public function ownedDecrees(): HasMany
    {
        return $this->hasMany(Decree::class, 'owner_bureau_id');
    }

    public function allowedDecrees(): BelongsToMany
    {
        return $this->belongsToMany(Decree::class, 'decree_allowed_bureaus', 'bureau_id', 'decree_id')
            ->withTimestamps();
    }

    public function getDisplayNameAttribute(): string
    {
        return filled($this->code) ? "{$this->name} ({$this->code})" : $this->name;
    }
}
