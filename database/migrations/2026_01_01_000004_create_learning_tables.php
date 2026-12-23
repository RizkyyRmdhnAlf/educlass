<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained('teaching_assignments')->restrictOnDelete();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('link', 1000)->nullable();
            $t->timestamp('published_at')->nullable();   // null = draf
            $t->timestamps();
        });

        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained('teaching_assignments')->restrictOnDelete();
            $t->string('title');
            $t->text('body');
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained('teaching_assignments')->restrictOnDelete();
            $t->string('title');
            $t->text('instructions');
            $t->timestamp('due_at')->nullable();
            $t->unsignedSmallInteger('weight')->default(1);
            $t->boolean('allow_resubmit')->default(true);
            $t->boolean('allow_late')->default(true);
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('submissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assignment_id')->constrained()->restrictOnDelete();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('latest_version')->default(0);
            $t->timestamp('submitted_at')->nullable();
            $t->boolean('is_late')->default(false);
            $t->decimal('score', 5, 2)->nullable();
            $t->text('feedback')->nullable();
            $t->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('graded_at')->nullable();
            $t->unsignedSmallInteger('graded_version')->nullable();
            $t->timestamp('grade_published_at')->nullable();
            $t->timestamps();
            $t->unique(['assignment_id', 'student_id']);
        });

        Schema::create('submission_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('version');
            $t->longText('text')->nullable();
            $t->boolean('is_late')->default(false);
            $t->string('receipt', 20)->unique();
            $t->string('idempotency_key', 60);
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
            $t->unique(['submission_id', 'version']);
            $t->unique(['submission_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        foreach (['submission_versions', 'submissions', 'assignments', 'announcements', 'materials'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
