<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique(); // contoh: 2026/2027-GANJIL
            $table->string('year', 20)->index();  // contoh: 2026/2027
            $table->string('name', 100);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->string('external_id', 64)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nip', 32)->nullable()->unique();
            $table->string('nuptk', 32)->nullable()->unique();
            $table->string('name', 150);
            $table->string('email', 150)->nullable();
            $table->string('phone', 32)->nullable();
            $table->boolean('is_bk')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->string('external_id', 64)->nullable()->unique();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->string('name', 32); // contoh: VII A, VIII B
            $table->unsignedTinyInteger('grade_level'); // 7, 8, 9
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'name']);
        });

        Schema::create('bk_class_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained()->cascadeOnDelete();
            $table->unique(['teacher_id', 'classroom_id']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('external_id', 64)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nis', 32)->unique();
            $table->string('nisn', 32)->nullable()->unique();
            $table->string('name', 150);
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->date('birth_date')->nullable();
            $table->string('parent_name', 150)->nullable();
            $table->string('parent_phone', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        Schema::dropIfExists('bk_class_assignments');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('academic_years');
    }
};
