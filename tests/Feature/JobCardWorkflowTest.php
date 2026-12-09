<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JobCardWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_can_only_update_assigned_job_cards(): void
    {
        $technician = $this->userWithRole('technician');
        $otherTechnician = $this->userWithRole('technician');
        $jobCard = $this->jobCardAssignedTo($otherTechnician);

        $this->actingAs($technician)
            ->patch(route('workshop.job-cards.update', $jobCard), [
                'status' => 'in_progress',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('job_cards', [
            'id' => $jobCard->id,
            'status' => 'pending',
        ]);
    }

    public function test_technician_must_advance_job_cards_in_workflow_order(): void
    {
        $technician = $this->userWithRole('technician');
        $jobCard = $this->jobCardAssignedTo($technician);

        $this->actingAs($technician)
            ->from(route('technician.dashboard'))
            ->patch(route('workshop.job-cards.update', $jobCard), [
                'status' => 'completed',
            ])
            ->assertRedirect(route('technician.dashboard'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('job_cards', [
            'id' => $jobCard->id,
            'status' => 'pending',
        ]);
    }

    public function test_technician_can_progress_an_assigned_job_through_each_stage(): void
    {
        $technician = $this->userWithRole('technician');
        $jobCard = $this->jobCardAssignedTo($technician);

        foreach (['in_progress', 'quality_check', 'completed'] as $status) {
            $this->actingAs($technician)
                ->patch(route('workshop.job-cards.update', $jobCard), [
                    'status' => $status,
                    'labor_hours' => 1.5,
                    'labor_notes' => 'Work stage: ' . $status,
                ])
                ->assertRedirect();

            $jobCard->refresh();
            $this->assertSame($status, $jobCard->status);
        }

        $this->assertNotNull($jobCard->started_at);
        $this->assertNotNull($jobCard->completed_at);
        $this->assertDatabaseHas('appointments', [
            'id' => $jobCard->appointment_id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseHas('service_logs', [
            'job_card_id' => $jobCard->id,
        ]);
    }

    public function test_customers_can_follow_only_their_own_repair_progress(): void
    {
        $technician = $this->userWithRole('technician');
        $customerJob = $this->jobCardAssignedTo($technician);
        $customerJob->update(['status' => 'in_progress']);
        $otherCustomerJob = $this->jobCardAssignedTo($technician);

        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        $customer = User::findOrFail($customerJob->appointment->user_id);
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee($customerJob->job_number)
            ->assertSee('Repair in progress')
            ->assertSee('aria-valuenow="1"', false)
            ->assertDontSee($otherCustomerJob->job_number);
    }

    public function test_admin_can_override_a_job_card_status(): void
    {
        $admin = $this->userWithRole('admin');
        $technician = $this->userWithRole('technician');
        $jobCard = $this->jobCardAssignedTo($technician);

        $this->actingAs($admin)
            ->patch(route('workshop.job-cards.update', $jobCard), [
                'status' => 'completed',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('job_cards', [
            'id' => $jobCard->id,
            'status' => 'completed',
        ]);
    }

    public function test_technician_can_only_request_parts_for_assigned_job_cards(): void
    {
        $technician = $this->userWithRole('technician');
        $otherTechnician = $this->userWithRole('technician');
        $jobCard = $this->jobCardAssignedTo($otherTechnician);
        $partId = DB::table('parts')->insertGetId([
            'sku' => 'TEST-PART-1',
            'name' => 'Test brake pad',
            'category' => 'Brakes',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($technician)
            ->post(route('workshop.requisitions.store'), [
                'job_card_id' => $jobCard->id,
                'part_id' => $partId,
                'quantity_requested' => 1,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('part_requisitions', 0);
    }

    private function jobCardAssignedTo(User $technician): JobCard
    {
        $customer = User::factory()->create(['email_verified_at' => now()]);
        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'registration_number' => 'TEST-' . $customer->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2022,
            'current_mileage' => 25000,
        ]);
        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'scheduled_at' => now()->addDay(),
            'service_type' => 'Routine service',
            'status' => 'confirmed',
        ]);

        return JobCard::create([
            'job_number' => 'TEST-JOB-' . $customer->id,
            'appointment_id' => $appointment->id,
            'vehicle_id' => $vehicle->id,
            'technician_id' => $technician->id,
            'status' => 'pending',
        ]);
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole($role);

        return $user;
    }
}
