<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'national_id')) {
                    $table->string('national_id', 20)->nullable()->unique()->after('email');
                }
                if (!Schema::hasColumn('users', 'student_national_id')) {
                    $table->string('student_national_id', 20)->nullable()->index()->after('national_id');
                }
            });
        }

        if (!Schema::hasTable('parent_messages')) {
            Schema::create('parent_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('teacher_id')->nullable()->index();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('parent_national_id', 20)->index();
                $table->unsignedBigInteger('student_id')->nullable()->index();
                $table->string('subject', 190)->default('تنبيه من المعلم');
                $table->text('body');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('monthly_tuition_records')) {
            Schema::create('monthly_tuition_records', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('student_id')->nullable()->index();
                $table->string('parent_national_id', 20)->nullable()->index();
                $table->string('month_key', 100);
                $table->string('month_label', 80);
                $table->decimal('amount', 10, 2)->default(0);
                $table->string('status', 25)->default('unpaid'); // paid | unpaid | pending
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['parent_national_id', 'month_key'], 'tuition_parent_month_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_tuition_records');
        Schema::dropIfExists('parent_messages');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'student_national_id')) {
                    $table->dropColumn('student_national_id');
                }
                if (Schema::hasColumn('users', 'national_id')) {
                    $table->dropColumn('national_id');
                }
            });
        }
    }
};