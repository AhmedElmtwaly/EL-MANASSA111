<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccessControlAndHubTest extends TestCase
{
    protected array $testEmails = [
        'student.access@example.com',
        'teacher.access@example.com',
        'parent.access@example.com',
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

    public function test_guest_is_redirected_from_protected_routes(): void
    {
        $response = $this->get(route('student.dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_student_can_access_student_dashboard_and_not_teacher_dashboard(): void
    {
        $student = User::create([
            'name' => 'طالب اختبار',
            'email' => 'student.access@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($student)
            ->get(route('student.dashboard'))
            ->assertOk();

        $this->actingAs($student)
            ->get(route('teacher.dashboard'))
            ->assertForbidden();
    }

    public function test_teacher_can_access_teacher_dashboard_and_not_student_dashboard(): void
    {
        $teacher = User::create([
            'name' => 'مدرس اختبار',
            'email' => 'teacher.access@example.com',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($teacher)
            ->get(route('teacher.dashboard'))
            ->assertOk();

        $this->actingAs($teacher)
            ->get(route('student.dashboard'))
            ->assertForbidden();
    }

    public function test_parent_can_access_parent_dashboard_and_not_student_dashboard(): void
    {
        $parent = User::create([
            'name' => 'ولي أمر اختبار',
            'email' => 'parent.access@example.com',
            'password' => Hash::make('password123'),
            'role' => 'parent',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk();

        $this->actingAs($parent)
            ->get(route('student.dashboard'))
            ->assertForbidden();
    }
}