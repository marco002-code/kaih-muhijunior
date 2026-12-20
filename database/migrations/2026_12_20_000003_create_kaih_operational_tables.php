<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kaih_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120); // contoh: KAIH Semester Ganjil 2026/2027
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('kaih_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kaih_period_id')->constrained()->cascadeOnDelete();
            $table->date('log_date');
            $table->enum('habit_code', [
                'bangun_pagi',
                'beribadah',
                'berolahraga',
                'makan_sehat',
                'gemar_belajar',
                'bermasyarakat',
                'tidur_cepat',
            ]);
            $table->boolean('is_completed')->default(true);
            $table->string('time_value', 16)->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->enum('review_status', ['submitted', 'reviewed', 'flagged'])->default('submitted');
            $table->timestamps();

            $table->unique(['student_id', 'log_date', 'habit_code']);
            $table->index(['kaih_period_id', 'log_date']);
        });

        Schema::create('kaih_weekly_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kaih_period_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('week_number');
            $table->unsignedTinyInteger('total_score')->default(0);
            $table->enum('category', ['Sangat Baik', 'Baik', 'Perlu Pembimbingan']);
            $table->text('parent_note')->nullable();
            $table->text('homeroom_note')->nullable();
            $table->text('bk_note')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'kaih_period_id', 'week_number'], 'kaih_weekly_eval_unique');
        });

        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('entity', 32); // all, academic_years, classrooms, teachers, students
            $table->string('source', 64)->default('induk.muhijunior.id');
            $table->enum('status', ['running', 'success', 'failed']);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('deactivated_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('kaih_weekly_evaluations');
        Schema::dropIfExists('kaih_logs');
        Schema::dropIfExists('kaih_periods');
    }
};
