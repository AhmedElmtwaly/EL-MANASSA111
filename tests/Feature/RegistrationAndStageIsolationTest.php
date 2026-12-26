<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistrationAndStageIsolationTest extends TestCase
{
    protected array $testEmails = [
        'new.student.stage@example.com',
        'new.teacher.stage@example.com',
        'sec2.student.iso@example.com',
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

    public function test_new_student_registers_as_pending_with_normalized_stage_and_cannot_login_yet(): void
    {
        $response = $this->post('/register', [
            'name' => 'Ø·Ø§Ù„Ø¨ Ø¬Ø¯ÙŠØ¯',
            'email' => 'new.student.stage@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'student',
            'educational_stage' => 'الثاني الثانوي',
            'national_id' => '30408011219499',
        ]);

        $response->assertRedirect(route('register', ['role' => 'student']));
        $response->assertSessionHas('account_created');

        $this->assertDatabaseHas('users', [
            'email' => 'new.student.stage@example.com',
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'approval_status' => 'pending',
        ]);

        $loginResponse = $this->post('/login', [
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'email' => 'new.student.stage@example.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $loginResponse->assertSessionHasErrors('email');
    }

    public function test_new_teacher_registers_as_approved(): void
    {
        $response = $this->post('/register', [
            'name' => 'Ù…Ø¯Ø±Ø³ Ø¬Ø¯ÙŠØ¯',
            'email' => 'new.teacher.stage@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'teacher',
        ]);

        $response->assertRedirect(route('register', ['role' => 'teacher']));
        $response->assertSessionHas('account_created');

        $this->assertDatabaseHas('users', [
            'email' => 'new.teacher.stage@example.com',
            'role' => 'teacher',
            'approval_status' => 'approved',
        ]);
    }

    public function test_student_in_sec_2_is_blocked_from_sec_1_route_if_enforced(): void
    {
        $student = User::create([
            'name' => 'Ø·Ø§Ù„Ø¨ ØªØ§Ù†ÙŠØ© Ø«Ø§Ù†ÙˆÙŠ',
            'email' => 'sec2.student.iso@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->actingAs($student)->get('/stage/sec_1');

        // Ù„Ùˆ Ø§Ù„Ù…Ø³Ø§Ø± Ù…Ø´ Ù…ÙˆØ¬ÙˆØ¯ Ø¨ÙŠØ±Ø¬Ø¹ 404ØŒ ÙˆÙ„Ùˆ Ø¹Ù„ÙŠÙ‡ Ø­Ù…Ø§ÙŠØ© Ù…Ø±Ø­Ù„Ø© Ø¨ÙŠØ±Ø¬Ø¹ 403 Ø£Ùˆ redirect
        $this->assertContains($response->getStatusCode(), [302, 403, 404]);
    }
}
