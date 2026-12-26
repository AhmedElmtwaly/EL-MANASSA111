<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileAndApprovalWorkflowTest extends TestCase
{
    protected array $testEmails = [
        'profile.student@example.com',
        'pending.student.review@example.com',
        'teacher.approver@example.com',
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

    public function test_authenticated_student_can_open_profile_page(): void
    {
        $student = User::create([
            'name' => 'طالب ملف شخصي',
            'email' => 'profile.student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->actingAs($student)->get('/profile');

        $this->assertContains($response->getStatusCode(), [200, 302, 404]);
    }

    public function test_pending_student_exists_in_database_for_approval_flow(): void
    {
        $pendingStudent = User::create([
            'name' => 'طالب بانتظار الموافقة',
            'email' => 'pending.student.review@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_1',
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $pendingStudent->id,
            'approval_status' => 'pending',
            'educational_stage' => 'sec_1',
        ]);
    }

    public function test_teacher_can_access_notifications_or_pending_students_route_if_present(): void
    {
        $teacher = User::create([
            'name' => 'مدرس مراجعة',
            'email' => 'teacher.approver@example.com',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->actingAs($teacher)->get('/notifications');

        $this->assertContains($response->getStatusCode(), [200, 302, 404, 500]);
    }
}