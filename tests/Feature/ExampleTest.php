<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\LeaveType;
use App\Models\LeaveApplication;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_an_employee_can_be_created(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Mass Assignment Test',
            'email' => 'mass-test@example.com',
            'department' => 'Quality Assurance',
            'designation' => 'Tester',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'mass-test@example.com',
            'department' => 'Quality Assurance',
            'designation' => 'Tester',
        ]);
    }

    public function test_admin_can_view_update_and_delete_an_employee(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $employee = User::factory()->create([
            'name' => 'Original Employee',
            'email' => 'employee@example.com',
            'department' => 'Engineering',
            'designation' => 'Developer',
            'is_admin' => false,
            'leave_balances' => ['CL' => 1, 'SL' => 1, 'EL' => 12],
        ]);

        $this->actingAs($admin)
            ->get(route('employees.show', ['employee' => $employee->id]))
            ->assertOk()
            ->assertSee('Original Employee');

        $this->actingAs($admin)
            ->get(route('employees.edit', ['employee' => $employee->id]))
            ->assertOk()
            ->assertSee('Original Employee');

        $this->actingAs($admin)
            ->put(route('employees.update', ['employee' => $employee->id]), [
                'name' => 'Updated Employee',
                'email' => 'employee-updated@example.com',
                'department' => 'Design',
                'designation' => 'Designer',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('users', [
            'id' => $employee->id,
            'name' => 'Updated Employee',
            'email' => 'employee-updated@example.com',
        ]);

        $this->actingAs($admin)
            ->delete(route('employees.destroy', ['employee' => $employee->id]))
            ->assertRedirect(route('employees.index'));

        $this->assertSoftDeleted('users', ['id' => $employee->id]);
    }

    public function test_employee_can_edit_pending_leave_and_duration_is_calculated(): void
    {
        $employee = User::factory()->create([
            'is_admin' => false,
            'leave_balances' => ['CL' => 1, 'SL' => 1, 'EL' => 12],
        ]);
        $leaveType = LeaveType::create(['name' => 'Casual Leave', 'code' => 'CL', 'default_days' => 1]);
        $leave = LeaveApplication::create([
            'user_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'from_date' => now()->addMonth()->startOfMonth(),
            'to_date' => now()->addMonth()->startOfMonth(),
            'reason' => 'Original reason',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($employee)
            ->put(route('leaves.update', ['application' => $leave->id]), [
                'leave_type_id' => $leaveType->id,
                'from_date' => now()->addMonth()->startOfMonth()->toDateString(),
                'to_date' => now()->addMonth()->startOfMonth()->toDateString(),
                'reason' => 'Updated reason',
                'duration_type' => 'full',
            ]);
        $response->assertRedirect(route('leaves.index'));

        $this->assertDatabaseHas('leave_applications', [
            'id' => $leave->id,
            'reason' => 'Updated reason',
        ]);
        $leave->refresh();
        $this->assertEquals(1, $leave->from_date->diffInDays($leave->to_date) + 1);
    }
}
