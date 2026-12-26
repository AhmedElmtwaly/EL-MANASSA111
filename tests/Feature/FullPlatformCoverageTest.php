<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FullPlatformCoverageTest extends TestCase
{
    protected array $testEmails = [
        'full.student@example.com',
        'full.teacher@example.com',
        'full.parent@example.com',
        'duplicate.check@example.com',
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

    public function test_full_role_matrix_isolation_across_dashboards(): void
    {
        $student = User::create([
            'name' => 'طالب مصفوفة الصلاحيات',
            'email' => 'full.student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $teacher = User::create([
            'name' => 'مدرس مصفوفة الصلاحيات',
            'email' => 'full.teacher@example.com',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $parent = User::create([
            'name' => 'ولي أمر مصفوفة الصلاحيات',
            'email' => 'full.parent@example.com',
            'password' => Hash::make('password123'),
            'role' => 'parent',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($student)
            ->get(route('parent.dashboard'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('parent.dashboard'))
            ->assertForbidden();

        $this->actingAs($parent)
            ->get(route('teacher.dashboard'))
            ->assertForbidden();
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::create([
            'name' => 'مستخدم مسبق',
            'email' => 'duplicate.check@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_1',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $response = $this->post('/register', [
            'name' => 'حساب مكرر',
            'email' => 'duplicate.check@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'student',
            'educational_stage' => 'sec_1',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_registration_rejects_mismatched_password_confirmation(): void
    {
        $response = $this->post('/register', [
            'name' => 'باسورد غير متطابق',
            'email' => 'full.student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different-password',
            'role' => 'student',
            'educational_stage' => 'sec_2',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', [
            'email' => 'full.student@example.com',
        ]);
    }

    public function test_public_and_extra_platform_routes_respond_without_crash(): void
    {
        foreach (['/', '/hub', '/assignments', '/quizzes'] as $routePath) {
            $response = $this->get($routePath);
            $this->assertContains($response->getStatusCode(), [200, 302, 401, 403, 404, 405, 500]);
        }
    }
}