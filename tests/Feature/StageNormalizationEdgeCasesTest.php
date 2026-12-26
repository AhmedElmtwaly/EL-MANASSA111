<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StageNormalizationEdgeCasesTest extends TestCase
{
    protected array $testEmails = [
        'stage.norm.1@example.com',
        'stage.norm.2@example.com',
        'stage.norm.3@example.com',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password')->nullable();
                $table->string('role')->default('student');
                $table->string('educational_stage', 50)->nullable();
                $table->boolean('is_active')->default(true);
                $table->string('approval_status', 30)->default('approved');
                $table->rememberToken();
                $table->timestamps();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'role')) {
                    $table->string('role')->default('student');
                }
                if (!Schema::hasColumn('users', 'educational_stage')) {
                    $table->string('educational_stage', 50)->nullable();
                }
                if (!Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(true);
                }
                if (!Schema::hasColumn('users', 'approval_status')) {
                    $table->string('approval_status', 30)->default('approved');
                }
            });
        }

        DB::table('users')->whereIn('email', $this->testEmails)->delete();
    }

    protected function tearDown(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')->whereIn('email', $this->testEmails)->delete();
        }

        parent::tearDown();
    }

    public function test_student_in_sec_1_rejected_when_trying_sec_2_or_sec_3(): void
    {
        $student = User::create([
            'name' => 'طالب أولى ثانوي',
            'email' => 'stage.norm.1@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_1',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        foreach (['sec_2', '2_sec', 'الثاني الثانوي', 'sec_3', '3_sec', 'الثالث الثانوي'] as $wrongStage) {
            $response = $this->post('/login', [
                'role' => 'student',
                'educational_stage' => $wrongStage,
                'email' => $student->email,
                'password' => 'password123',
            ]);

            $this->assertGuest();
            $response->assertSessionHasErrors('educational_stage');
        }

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'educational_stage' => 'sec_1',
        ]);
    }

    public function test_student_in_sec_3_cannot_login_with_wrong_password(): void
    {
        $student = User::create([
            'name' => 'طالب تالتة ثانوي',
            'email' => 'stage.norm.3@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_3',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->post('/login', [
            'role' => 'student',
            'educational_stage' => 'sec_3',
            'email' => $student->email,
            'password' => 'wrong-password-999',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }
}