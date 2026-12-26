<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LogoutAndSessionSecurityTest extends TestCase
{
    protected array $testEmails = [
        'logout.student@example.com',
        'logout.teacher@example.com',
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

    public function test_authenticated_student_can_logout_and_loses_dashboard_access(): void
    {
        $student = User::create([
            'name' => 'طالب تسجيل خروج',
            'email' => 'logout.student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk();

        $logoutResponse = $this->actingAs($student)->post('/logout');
        $this->assertGuest();
        $this->assertContains($logoutResponse->getStatusCode(), [200, 302, 404, 405]);

        $afterLogoutResponse = $this->get(route('student.dashboard'));
        $this->assertContains($afterLogoutResponse->getStatusCode(), [302, 401, 403]);
    }

    public function test_guest_logout_request_does_not_cause_server_crash(): void
    {
        $response = $this->post('/logout');
        $this->assertGuest();
        $this->assertContains($response->getStatusCode(), [200, 302, 401, 404, 405]);
    }
}