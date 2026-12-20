<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KaihLog extends Model
{
    protected $fillable = [
        'student_id',
        'kaih_period_id',
        'log_date',
        'habit_code',
        'is_completed',
        'time_value',
        'duration_minutes',
        'notes',
        'photo_path',
        'review_status',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'is_completed' => 'boolean',
            'duration_minutes' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(KaihPeriod::class, 'kaih_period_id');
    }
}
