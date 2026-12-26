<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentStageLoginTest extends TestCase
{
    protected array $testEmails = [
        'ebriham.test@example.com',
        'ebriham.valid@example.com',
        'ebriham.arabic@example.com',
        'ebriham.pending@example.com',
        'ebriham.wrongrole@example.com',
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

    public function test_student_cannot_login_with_different_stage(): void
    {
        $student = User::create([
            'name' => 'ابراهيم احمد',
            'email' => 'ebriham.test@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->post('/login', [
            'role' => 'student',
            'educational_stage' => 'sec_1',
            'email' => $student->email,
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('educational_stage');
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'educational_stage' => 'sec_2',
        ]);
    }

    public function test_student_cannot_login_with_different_stage_label_formats(): void
    {
        $student = User::create([
            'name' => 'ابراهيم احمد',
            'email' => 'ebriham.arabic@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        foreach (['1_sec', 'الأول الثانوي'] as $wrongStageFormat) {
            $response = $this->post('/login', [
                'role' => 'student',
                'educational_stage' => $wrongStageFormat,
                'email' => $student->email,
                'password' => 'password123',
            ]);

            $this->assertGuest();
            $response->assertSessionHasErrors('educational_stage');
        }

        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'educational_stage' => 'sec_2',
        ]);
    }

    public function test_student_can_login_with_matching_stage(): void
    {
        $student = User::create([
            'name' => 'ابراهيم احمد',
            'email' => 'ebriham.valid@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->post('/login', [
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'email' => $student->email,
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($student);
        $response->assertRedirect(route('student.dashboard'));
        $this->assertDatabaseHas('users', [
            'id' => $student->id,
            'educational_stage' => 'sec_2',
        ]);
    }

    public function test_pending_student_cannot_login(): void
    {
        $student = User::create([
            'name' => 'طالب معلق',
            'email' => 'ebriham.pending@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        $response = $this->post('/login', [
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'email' => $student->email,
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_student_cannot_login_with_mismatched_role(): void
    {
        $student = User::create([
            'name' => 'ابراهيم احمد',
            'email' => 'ebriham.wrongrole@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->post('/login', [
            'role' => 'teacher',
            'educational_stage' => 'sec_2',
            'email' => $student->email,
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }
}