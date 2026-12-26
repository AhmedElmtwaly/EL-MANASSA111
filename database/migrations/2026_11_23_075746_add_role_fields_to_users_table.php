<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            $hasRole = Schema::hasColumn('users', 'role');
            $hasPhone = Schema::hasColumn('users', 'phone');
            $hasNationalId = Schema::hasColumn('users', 'national_id');

            Schema::table('users', function (Blueprint $table) use ($hasRole, $hasPhone, $hasNationalId) {
                if (!Schema::hasColumn('users', 'phone')) {
                    $table->string('phone', 30)->nullable();
                    $hasPhone = true;
                }
                if (!Schema::hasColumn('users', 'educational_stage')) {
                    $col = $table->string('educational_stage', 50)->nullable();
                    if ($hasRole) {
                        $col->after('role');
                    }
                }
                if (!Schema::hasColumn('users', 'national_id')) {
                    $col = $table->string('national_id', 20)->nullable()->unique();
                    if ($hasPhone) {
                        $col->after('phone');
                    }
                    $hasNationalId = true;
                }
                if (!Schema::hasColumn('users', 'parent_id')) {
                    $col = $table->unsignedBigInteger('parent_id')->nullable();
                    if ($hasNationalId) {
                        $col->after('national_id');
                    }
                }
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                if (!Schema::hasColumn('lessons', 'educational_stage')) {
                    $table->string('educational_stage', 50)->nullable();
                }
            });
        }

        if (Schema::hasTable('submissions')) {
            Schema::table('submissions', function (Blueprint $table) {
                if (!Schema::hasColumn('submissions', 'attendance_status')) {
                    $table->string('attendance_status', 20)->nullable();
                }
                if (!Schema::hasColumn('submissions', 'grade')) {
                    $table->decimal('grade', 6, 2)->nullable();
                }
                if (!Schema::hasColumn('submissions', 'submitted_at')) {
                    $table->timestamp('submitted_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('users', 'parent_id')) {
                    $cols[] = 'parent_id';
                }
                if (Schema::hasColumn('users', 'national_id')) {
                    $table->dropUnique(['national_id']);
                    $cols[] = 'national_id';
                }
                if (Schema::hasColumn('users', 'educational_stage')) {
                    $cols[] = 'educational_stage';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                if (Schema::hasColumn('lessons', 'educational_stage')) {
                    $table->dropColumn('educational_stage');
                }
            });
        }

        if (Schema::hasTable('submissions')) {
            Schema::table('submissions', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('submissions', 'submitted_at')) {
                    $cols[] = 'submitted_at';
                }
                if (Schema::hasColumn('submissions', 'attendance_status')) {
                    $cols[] = 'attendance_status';
                }
                if (Schema::hasColumn('submissions', 'grade')) {
                    $cols[] = 'grade';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};