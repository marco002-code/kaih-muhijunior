<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'external_id',
        'user_id',
        'classroom_id',
        'nis',
        'nisn',
        'name',
        'gender',
        'birth_date',
        'parent_name',
        'parent_phone',
        'is_active',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function kaihLogs(): HasMany
    {
        return $this->hasMany(KaihLog::class);
    }

    public function weeklyEvaluations(): HasMany
    {
        return $this->hasMany(KaihWeeklyEvaluation::class);
    }
}
