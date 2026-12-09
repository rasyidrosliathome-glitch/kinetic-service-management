<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_user_accounts_roles_and_appointments(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'technician', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $customer = User::factory()->create([
            'name' => 'Dashboard Customer',
            'email' => 'dashboard-customer@example.test',
        ]);
        $customer->assignRole('customer');
        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'registration_number' => 'DASH 1001',
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2022,
            'current_mileage' => 25000,
        ]);
        Appointment::create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'scheduled_at' => now(),
            'service_type' => 'Dashboard brake service',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('dashboard-customer@example.test')
            ->assertSee('Dashboard brake service')
            ->assertSee('Delete account');
    }

    public function test_admin_can_delete_accounts_and_customer_records(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = $this->userWithRole('customer');
        $technician = $this->userWithRole('technician');
        $inventoryManager = $this->userWithRole('inventory_manager');
        $otherAdmin = $this->userWithRole('admin');

        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'registration_number' => 'DELETE-123',
            'brand' => 'Honda',
            'model' => 'Civic',
            'year' => 2022,
            'current_mileage' => 12000,
        ]);
        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'scheduled_at' => now()->addDay(),
            'service_type' => 'Routine service',
            'status' => 'pending',
        ]);

        $this->actingAs($admin);

        foreach ([$customer, $technician, $inventoryManager, $otherAdmin] as $user) {
            $this->delete(route('admin.users.destroy', $user))
                ->assertRedirect(route('admin.dashboard'))
                ->assertSessionHas('status');

            $this->assertDatabaseMissing('users', ['id' => $user->id]);
        }

        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
        $this->assertDatabaseMissing('appointments', ['id' => $appointment->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_the_current_account_and_non_admins_cannot_delete_accounts(): void
    {
        $admin = $this->userWithRole('admin');
        $customer = $this->userWithRole('customer');
        $technician = $this->userWithRole('technician');

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('user');

        $this->actingAs($customer)
            ->delete(route('admin.users.destroy', $technician))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $technician->id]);
    }

    private function userWithRole(string $role): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
