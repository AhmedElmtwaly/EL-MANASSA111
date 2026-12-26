
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (!Schema::hasColumn('lessons', 'educational_stage')) {
                $table->string('educational_stage', 50)->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (Schema::hasColumn('lessons', 'educational_stage')) {
                $table->dropIndex(['educational_stage']);
                $table->dropColumn('educational_stage');
            }
        });
    }
};
