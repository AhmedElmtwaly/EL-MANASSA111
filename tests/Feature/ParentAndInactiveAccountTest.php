<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ParentAndInactiveAccountTest extends TestCase
{
    protected array $testEmails = [
        'parent.workflow@example.com',
        'inactive.student@example.com',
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

    public function test_parent_cannot_access_teacher_dashboard(): void
    {
        $parent = User::create([
            'name' => 'ولي أمر متابعة',
            'email' => 'parent.workflow@example.com',
            'password' => Hash::make('password123'),
            'role' => 'parent',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk();

        $this->actingAs($parent)
            ->get(route('teacher.dashboard'))
            ->assertForbidden();
    }

    public function test_inactive_student_cannot_login(): void
    {
        $student = User::create([
            'name' => 'طالب غير مفعل',
            'email' => 'inactive.student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_1',
            'is_active' => false,
            'approval_status' => 'approved',
        ]);

        $response = $this->post('/login', [
            'role' => 'student',
            'educational_stage' => 'sec_1',
            'email' => $student->email,
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }
}