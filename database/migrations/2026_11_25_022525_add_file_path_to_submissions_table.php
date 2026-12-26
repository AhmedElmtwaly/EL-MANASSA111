<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('submissions')) {
            return;
        }

        Schema::table('submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('submissions', 'file_path')) {
                $table->string('file_path')->nullable();
            }
            if (!Schema::hasColumn('submissions', 'notes')) {
                $table->text('notes')->nullable();
            }
            if (!Schema::hasColumn('submissions', 'status')) {
                $table->string('status')->default('submitted');
            }
            if (!Schema::hasColumn('submissions', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('submissions')) {
            return;
        }

        Schema::table('submissions', function (Blueprint $table) {
            foreach (['submitted_at', 'status', 'notes', 'file_path'] as $col) {
                if (Schema::hasColumn('submissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};