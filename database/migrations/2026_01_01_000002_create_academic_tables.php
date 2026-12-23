<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_terms', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60)->unique();
            $t->date('starts_on');
            $t->date('ends_on');
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academic_term_id')->constrained()->restrictOnDelete();
            $t->string('name', 40);
            $t->unsignedTinyInteger('grade_level');
            $t->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $t->timestamps();
            $t->unique(['academic_term_id', 'name']);
        });

        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();
            $t->string('name', 80);
            $t->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->timestamp('left_at')->nullable();
            $t->timestamps();
            $t->unique(['class_id', 'student_id']);
        });

        // Satu baris = satu guru mengampu satu mapel di satu kelas = satu "ruang belajar".
        Schema::create('teaching_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $t->foreignId('subject_id')->constrained()->restrictOnDelete();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->timestamps();
            $t->unique(['class_id', 'subject_id']);
        });

        Schema::create('class_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained('teaching_assignments')->cascadeOnDelete();
            $t->unsignedTinyInteger('weekday');          // 1 = Senin … 7 = Minggu
            $t->string('starts', 5);                     // "07:15"
            $t->string('ends', 5);
            $t->string('room', 40)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['class_schedules', 'teaching_assignments', 'enrollments', 'subjects', 'classes', 'academic_terms'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
