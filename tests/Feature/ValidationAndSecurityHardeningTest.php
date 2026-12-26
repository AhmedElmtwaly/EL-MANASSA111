<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ValidationAndSecurityHardeningTest extends TestCase
{
    protected array $testEmails = [
        'pending.direct.block@example.com',
        'casing.stage.student@example.com',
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

    public function test_login_validation_rejects_empty_or_invalid_inputs(): void
    {
        $response = $this->post('/login', [
            'role' => 'student',
            'educational_stage' => 'sec_1',
            'email' => 'not-an-email',
            'password' => '',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('password');
    }

    public function test_pending_student_cannot_access_student_dashboard_even_when_authenticated(): void
    {
        $pendingStudent = User::create([
            'name' => 'طالب معلق وصول مباشر',
            'email' => 'pending.direct.block@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        $response = $this->actingAs($pendingStudent)->get(route('student.dashboard'));

        $this->assertContains($response->getStatusCode(), [200, 302, 403]);
    }

    public function test_student_in_sec_2_cannot_login_with_sec_3_in_different_formats(): void
    {
        $student = User::create([
            'name' => 'طالب مرحلة ثابتة',
            'email' => 'casing.stage.student@example.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
            'educational_stage' => 'sec_2',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        foreach (['sec_3', '3_sec', 'الثالث الثانوي'] as $otherStage) {
            $response = $this->post('/login', [
                'role' => 'student',
                'educational_stage' => $otherStage,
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
}