<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KaihPeriod extends Model
{
    protected $fillable = [
        'academic_year_id',
        'title',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(KaihLog::class);
    }

    public function weeklyEvaluations(): HasMany
    {
        return $this->hasMany(KaihWeeklyEvaluation::class);
    }
}
