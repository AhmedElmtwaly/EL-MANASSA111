<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_views', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->after('id');
            $table->unsignedBigInteger('lesson_id')->after('student_id');
            $table->timestamp('watched_at')->nullable()->after('lesson_id');

            $table->unique(['student_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::table('lesson_views', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'lesson_id']);
            $table->dropColumn(['student_id', 'lesson_id', 'watched_at']);
        });
    }
};