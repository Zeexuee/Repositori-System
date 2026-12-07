<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DecreeHistory extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'decree_id',
        'user_id',
        'action',
        'changes',
        'previous_file_path',
        'previous_file_name',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }

    public function decree(): BelongsTo
    {
        return $this->belongsTo(Decree::class, 'decree_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
