$assignFile = "database\migrations\2026_12_25_115119_create_assignments_table_fix.php"
$assignContent = @'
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
                $table->unsignedBigInteger('course_id')->nullable()->index();
                $table->unsignedBigInteger('teacher_id')->nullable()->index();
                $table->string('educational_stage')->nullable()->index();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('file_path')->nullable();
                $table->timestamp('due_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
'@
[System.IO.File]::WriteAllText((Join-Path (Get-Location) $assignFile), $assignContent, [System.Text.UTF8Encoding]::new($false))
php -l $assignFile

$pmFile = Get-ChildItem database\migrations\*_make_parent_national_id_nullable_in_parent_messages_table.php | Select-Object -Last 1
if ($pmFile) {
    $pmContent = @'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('parent_messages') && Schema::hasColumn('parent_messages', 'parent_national_id')) {
            Schema::table('parent_messages', function (Blueprint $table) {
                $table->string('parent_national_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
    }
};
'@
    [System.IO.File]::WriteAllText($pmFile.FullName, $pmContent, [System.Text.UTF8Encoding]::new($false))
    php -l $pmFile.FullName
}