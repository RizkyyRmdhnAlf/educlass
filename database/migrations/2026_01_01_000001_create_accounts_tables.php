<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('username', 60)->unique();
            $t->string('email')->nullable()->unique();
            $t->string('role', 10)->index();              // student | teacher | admin
            $t->string('password');
            $t->boolean('is_active')->default(true);
            $t->boolean('must_change_password')->default(false);
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('students', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('nis', 30)->unique();
            $t->timestamps();
        });

        Schema::create('teachers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('nip', 30)->nullable()->unique();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('actor_name')->nullable();
            $t->string('action', 60)->index();
            $t->string('subject_type', 60)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('summary', 500);
            $t->json('changes')->nullable();
            $t->string('reason', 500)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['subject_type', 'subject_id']);
        });

        // Pencatatan indikator pilot: berhasil, ditolak dengan benar, atau gagal karena sistem/jaringan.
        Schema::create('metric_events', function (Blueprint $t) {
            $t->id();
            $t->string('name', 40);                       // attendance.checkin | assignment.submit | exam.submit | exam.autosave
            $t->string('outcome', 12);                    // success | rejected | network | error
            $t->string('reason', 60)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['name', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30);
            $t->string('title');
            $t->string('body', 500)->nullable();
            $t->string('url', 500)->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['user_id', 'read_at']);
        });

        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->morphs('attachable');
            $t->string('path');
            $t->string('name');
            $t->string('mime', 150)->nullable();
            $t->unsignedBigInteger('size')->default(0);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['attachments', 'notifications', 'metric_events', 'audit_logs', 'settings', 'teachers', 'students', 'password_reset_tokens', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
