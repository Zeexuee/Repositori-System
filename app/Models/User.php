<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Roles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'bureau_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Dispositions sent by this user.
     */
    public function sentDispositions(): HasMany
    {
        return $this->hasMany(MailDisposition::class, 'sender_id');
    }

    /**
     * Dispositions received by this user.
     */
    public function receivedDispositions(): HasMany
    {
        return $this->hasMany(MailDisposition::class, 'receiver_id');
    }

    /**
     * Bureau/unit assigned to this user (for Biro role accounts).
     */
    public function bureau(): BelongsTo
    {
        return $this->belongsTo(Bureau::class, 'bureau_id');
    }

    public function isBiro(): bool
    {
        return $this->hasRole(Roles::BIRO);
    }

    public function isInternalUser(): bool
    {
        return $this->hasAnyRole(Roles::internal());
    }

    /**
     * Audit logs performed by this user.
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }
}
