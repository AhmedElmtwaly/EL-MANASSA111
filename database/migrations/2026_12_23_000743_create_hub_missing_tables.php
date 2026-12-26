<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('assignments')) {
            Schema::create('assignments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('teacher_id')->nullable()->index();
                $table->string('title');
                $table->string('course_name')->nullable();
                $table->string('educational_stage', 50)->nullable()->index();
                $table->text('description')->nullable();
                $table->date('due_date')->nullable();
                $table->decimal('max_score', 8, 2)->default(20);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('submissions')) {
            Schema::create('submissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('assignment_id')->nullable()->index();
                $table->unsignedBigInteger('student_id')->index();
                $table->string('title')->nullable();
                $table->string('file_path')->nullable();
                $table->text('notes')->nullable();
                $table->decimal('score', 8, 2)->nullable();
                $table->decimal('max_score', 8, 2)->default(20);
                $table->text('feedback')->nullable();
                $table->string('status', 30)->default('submitted');
                $table->string('attendance_status', 30)->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('attendances')) {
            Schema::create('attendances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->unsignedBigInteger('teacher_id')->nullable()->index();
                $table->string('session_name')->nullable();
                $table->date('attendance_date')->nullable()->index();
                $table->string('status', 30)->default('حاضر');
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payment_proofs')) {
            Schema::create('payment_proofs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->index();
                $table->string('method', 60)->nullable();
                $table->string('month_label', 100)->nullable();
                $table->date('paid_date')->nullable();
                $table->string('reference_note')->nullable();
                $table->string('screenshot_path')->nullable();
                $table->string('status', 30)->default('pending');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('platform_notifications')) {
            Schema::create('platform_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('title');
                $table->text('message');
                $table->string('type', 30)->default('info');
                $table->string('url')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_notifications');
        Schema::dropIfExists('payment_proofs');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('assignments');
    }
};