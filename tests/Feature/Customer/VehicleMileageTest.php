<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VehicleMileageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_update_the_mileage_of_their_vehicle(): void
    {
        $customer = $this->userWithRole('customer');
        $vehicle = $this->vehicleFor($customer);

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Update mileage to keep service reminders accurate');

        $this->actingAs($customer)
            ->patch(route('customer.vehicles.mileage.update', $vehicle), [
                'current_mileage' => 12500,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Vehicle mileage updated.');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'current_mileage' => 12500,
        ]);
    }

    public function test_customer_cannot_reduce_the_recorded_vehicle_mileage(): void
    {
        $customer = $this->userWithRole('customer');
        $vehicle = $this->vehicleFor($customer);

        $this->actingAs($customer)
            ->from(route('customer.dashboard'))
            ->patch(route('customer.vehicles.mileage.update', $vehicle), [
                'current_mileage' => 9900,
            ])
            ->assertRedirect(route('customer.dashboard'))
            ->assertSessionHasErrors('current_mileage');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'current_mileage' => 10000,
        ]);
    }

    public function test_customer_cannot_update_another_customers_vehicle_mileage(): void
    {
        $owner = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $vehicle = $this->vehicleFor($owner);

        $this->actingAs($otherCustomer)
            ->patch(route('customer.vehicles.mileage.update', $vehicle), [
                'current_mileage' => 12500,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'current_mileage' => 10000,
        ]);
    }

    private function vehicleFor(User $owner): Vehicle
    {
        return Vehicle::create([
            'user_id' => $owner->id,
            'registration_number' => 'TEST-' . $owner->id,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => now()->year,
            'current_mileage' => 10000,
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
