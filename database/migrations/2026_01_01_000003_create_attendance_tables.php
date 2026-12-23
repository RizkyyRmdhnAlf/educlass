<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained('teaching_assignments')->restrictOnDelete();
            $t->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title')->nullable();
            $t->timestamp('starts_at')->nullable()->index();
            $t->timestamp('late_at')->nullable();        // check-in setelah ini = terlambat
            $t->timestamp('ends_at')->nullable();
            $t->timestamp('closed_at')->nullable();      // diakhiri guru lebih awal
            $t->string('code', 8)->index();
            $t->string('secret', 64);                    // kunci tanda tangan QR, tidak pernah dikirim ke klien
            $t->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $t) {
            $t->id();
            $t->foreignId('session_id')->constrained('attendance_sessions')->cascadeOnDelete();
            $t->foreignId('student_id')->constrained()->restrictOnDelete();
            $t->string('status', 10);                    // hadir | terlambat | izin | sakit | alpa
            $t->string('method', 10);                    // qr | kode | manual
            $t->timestamp('checked_in_at')->nullable();
            $t->string('note', 500)->nullable();
            $t->boolean('is_corrected')->default(false); // pernah diubah manual
            $t->timestamps();
            $t->unique(['session_id', 'student_id']);
            $t->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_sessions');
    }
};
