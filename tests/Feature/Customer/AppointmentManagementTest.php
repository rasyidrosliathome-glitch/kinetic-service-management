<?php

namespace Tests\Feature\Customer;

use App\Models\Appointment;
use App\Models\ServiceBay;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AppointmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_reschedule_a_pending_appointment(): void
    {
        $customer = $this->userWithRole('customer');
        $admin = $this->userWithRole('admin');
        $appointment = $this->appointmentFor($customer);
        $rescheduledAt = now()->addDays(3)->startOfHour();

        $this->actingAs($customer)
            ->patch(route('customer.appointments.update', $appointment), [
                'scheduled_at' => $rescheduledAt->toDateTimeString(),
                'service_bay_id' => $appointment->service_bay_id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Appointment rescheduled and awaiting confirmation.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'pending',
            'scheduled_at' => $rescheduledAt->toDateTimeString(),
        ]);
        $this->assertSame(
            'Appointment rescheduled',
            $admin->notifications()->firstOrFail()->data['title'],
        );
    }

    public function test_customer_cannot_reschedule_an_appointment_that_is_already_in_service(): void
    {
        $customer = $this->userWithRole('customer');
        $appointment = $this->appointmentFor($customer, 'in_service');

        $this->actingAs($customer)
            ->from(route('customer.dashboard'))
            ->patch(route('customer.appointments.update', $appointment), [
                'scheduled_at' => now()->addDays(3)->toDateTimeString(),
                'service_bay_id' => $appointment->service_bay_id,
            ])
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHasErrors('appointment');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'in_service',
        ]);
    }

    public function test_customer_can_cancel_a_confirmed_appointment(): void
    {
        $customer = $this->userWithRole('customer');
        $appointment = $this->appointmentFor($customer, 'confirmed');

        $this->actingAs($customer)
            ->post(route('customer.appointments.cancel', $appointment))
            ->assertRedirect()
            ->assertSessionHas('status', 'Appointment cancelled. The bay slot is now open.');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_customer_cannot_cancel_a_completed_appointment(): void
    {
        $customer = $this->userWithRole('customer');
        $appointment = $this->appointmentFor($customer, 'completed');

        $this->actingAs($customer)
            ->from(route('customer.dashboard'))
            ->post(route('customer.appointments.cancel', $appointment))
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHasErrors('appointment');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);
    }

    private function appointmentFor(User $customer, string $status = 'pending'): Appointment
    {
        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'registration_number' => 'TEST-' . $customer->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => now()->year,
            'current_mileage' => 10000,
        ]);
        $serviceBay = ServiceBay::create([
            'name' => 'Bay ' . $customer->id,
        ]);

        return Appointment::create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'service_bay_id' => $serviceBay->id,
            'scheduled_at' => now()->addDays(2)->startOfHour(),
            'service_type' => 'Routine service',
            'status' => $status,
        ]);
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
