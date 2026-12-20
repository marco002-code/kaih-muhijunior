<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KaihWeeklyEvaluation extends Model
{
    protected $fillable = [
        'student_id',
        'kaih_period_id',
        'week_number',
        'total_score',
        'category',
        'parent_note',
        'homeroom_note',
        'bk_note',
        'validated_by',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'week_number' => 'integer',
            'total_score' => 'integer',
            'validated_at' => 'datetime',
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

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
