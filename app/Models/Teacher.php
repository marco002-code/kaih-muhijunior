<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teacher extends Model
{
    protected $fillable = [
        'external_id',
        'user_id',
        'nip',
        'nuptk',
        'name',
        'email',
        'phone',
        'is_bk',
        'is_active',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_bk' => 'boolean',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function homeroomClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    public function bkClassrooms(): BelongsToMany
    {
        return $this->belongsToMany(Classroom::class, 'bk_class_assignments');
    }
}
