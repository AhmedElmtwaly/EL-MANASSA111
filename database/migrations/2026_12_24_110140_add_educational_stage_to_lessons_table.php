<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('lessons', 'educational_stage')) {
            Schema::table('lessons', function (Blueprint $table) {
                $table->string('educational_stage', 50)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep existing data safe.
    }
};