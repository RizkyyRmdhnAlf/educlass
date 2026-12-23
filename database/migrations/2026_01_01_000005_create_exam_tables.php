<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bank soal milik guru
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->foreignId('subject_id')->constrained()->restrictOnDelete();
            $t->string('type', 10);                      // pilihan | esai
            $t->string('topic', 80)->nullable();
            $t->text('body');
            $t->text('explanation')->nullable();
            $t->string('image_path')->nullable();
            $t->decimal('points', 6, 2)->default(1);
            $t->timestamp('archived_at')->nullable();
            $t->timestamps();
        });

        Schema::create('question_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->text('body');
            $t->boolean('is_correct')->default(false);
        });

        Schema::create('exam_periods', function (Blueprint $t) {
            $t->id();
            $t->foreignId('academic_term_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
        });

        Schema::create('exams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('teacher_id')->constrained()->restrictOnDelete();
            $t->foreignId('subject_id')->constrained()->restrictOnDelete();
            $t->foreignId('exam_period_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->text('instructions')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedSmallInteger('duration_minutes');
            $t->unsignedTinyInteger('max_attempts')->default(1);
            $t->boolean('shuffle_questions')->default(false);
            $t->boolean('shuffle_options')->default(false);
            $t->boolean('show_review')->default(false);  // kunci & pembahasan tampil setelah hasil terbit
            $t->timestamp('published_at')->nullable();   // null = draf
            $t->timestamp('results_published_at')->nullable();
            $t->timestamps();
        });

        Schema::create('exam_course', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained('teaching_assignments')->restrictOnDelete();
            $t->unique(['exam_id', 'course_id']);
        });

        // Salinan (snapshot) soal: perubahan di bank soal tidak menyentuh ujian.
        Schema::create('exam_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('position');
            $t->string('type', 10);
            $t->text('body');
            $t->text('explanation')->nullable();
            $t->string('image_path')->nullable();
            $t->decimal('points', 6, 2);
            $t->timestamps();
        });

        Schema::create('exam_question_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->text('body');
            $t->boolean('is_correct')->default(false);
        });

        // Susulan (percobaan baru) atau pemulihan (lanjut dari jawaban tersimpan), wajib dengan alasan.
        Schema::create('exam_reschedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10);                      // susulan | pemulihan
            $t->unsignedBigInteger('source_attempt_id')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedSmallInteger('duration_minutes');
            $t->string('reason', 500);
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('exam_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->restrictOnDelete();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->foreignId('reschedule_id')->nullable()->constrained('exam_reschedules')->nullOnDelete();
            $t->unsignedTinyInteger('attempt_no');
            $t->string('kind', 10)->default('utama');    // utama | susulan | pemulihan
            $t->string('active_key', 40)->nullable()->unique(); // menjamin hanya satu percobaan aktif per siswa per ujian
            $t->string('status', 12)->default('berjalan'); // berjalan | dikirim | waktu_habis
            $t->timestamp('started_at')->nullable();
            $t->timestamp('deadline_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->json('question_order');
            $t->json('option_order');
            $t->decimal('points_earned', 8, 2)->nullable();
            $t->decimal('points_total', 8, 2)->nullable();
            $t->decimal('score', 5, 2)->nullable();
            $t->boolean('is_graded')->default(false);
            $t->timestamps();
            $t->unique(['exam_id', 'student_id', 'attempt_no']);
            $t->index(['status', 'deadline_at']);
        });

        Schema::create('exam_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $t->foreignId('exam_question_id')->constrained()->restrictOnDelete();
            $t->foreignId('option_id')->nullable()->constrained('exam_question_options')->restrictOnDelete();
            $t->longText('text')->nullable();
            $t->unsignedInteger('rev')->default(0);      // urutan perubahan dari perangkat siswa
            $t->timestamp('saved_at')->nullable();
            $t->decimal('points', 6, 2)->nullable();
            $t->text('feedback')->nullable();
            $t->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('graded_at')->nullable();
            $t->unique(['exam_attempt_id', 'exam_question_id']);
        });

        // Wewenang khusus admin membaca isi jawaban satu ujian: diberikan guru, beralasan, berbatas waktu.
        Schema::create('exam_access_grants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('reason', 500);
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['exam_access_grants', 'exam_answers', 'exam_attempts', 'exam_reschedules', 'exam_question_options', 'exam_questions', 'exam_course', 'exams', 'exam_periods', 'question_options', 'questions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
