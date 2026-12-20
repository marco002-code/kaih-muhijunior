<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends Model
{
    protected $fillable = [
        'external_id',
        'academic_year_id',
        'name',
        'grade_level',
        'homeroom_teacher_id',
        'is_active',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'grade_level' => 'integer',
            'is_active' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function bkTeachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'bk_class_assignments');
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
