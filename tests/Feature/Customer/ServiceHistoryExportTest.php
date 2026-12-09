<?php

namespace Tests\Feature\Customer;

use App\Models\ServiceLog;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ServiceHistoryExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_download_only_their_own_service_history(): void
    {
        $customer = $this->userWithRole('customer');
        $otherCustomer = $this->userWithRole('customer');
        $vehicle = $this->vehicleFor($customer, 'OWN123');
        $otherVehicle = $this->vehicleFor($otherCustomer, 'OTHER123');
        $this->serviceLogFor($vehicle, 'Oil and filter service');
        $this->serviceLogFor($otherVehicle, 'Private customer service');

        $response = $this->actingAs($customer)
            ->get(route('customer.service-history.export'));

        $response->assertOk()
            ->assertDownload('kinetic-service-history.csv')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('OWN123', $csv);
        $this->assertStringContainsString('Oil and filter service', $csv);
        $this->assertStringNotContainsString('OTHER123', $csv);
        $this->assertStringNotContainsString('Private customer service', $csv);
    }

    public function test_export_marks_formula_like_text_as_plain_text(): void
    {
        $customer = $this->userWithRole('customer');
        $vehicle = $this->vehicleFor($customer, 'SAFE123');
        $this->serviceLogFor($vehicle, '=1+1');

        $csv = $this->actingAs($customer)
            ->get(route('customer.service-history.export'))
            ->streamedContent();

        $this->assertStringContainsString(",'=1+1,", $csv);
    }

    private function vehicleFor(User $owner, string $registrationNumber): Vehicle
    {
        return Vehicle::create([
            'user_id' => $owner->id,
            'registration_number' => $registrationNumber,
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => now()->year,
            'current_mileage' => 10000,
        ]);
    }

    private function serviceLogFor(Vehicle $vehicle, string $summary): ServiceLog
    {
        return ServiceLog::create([
            'vehicle_id' => $vehicle->id,
            'service_mileage' => 9000,
            'service_summary' => $summary,
            'parts_used_summary' => 'Oil filter',
            'serviced_at' => now()->toDateString(),
            'next_service_due_mileage' => 15000,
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
