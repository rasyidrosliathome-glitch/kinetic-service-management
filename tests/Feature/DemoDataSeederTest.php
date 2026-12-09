<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_seeder_populates_workshop_workflows_without_duplicates(): void
    {
        $this->seed();
        $this->seed();

        $this->assertDatabaseCount('users', 8);
        $this->assertDatabaseCount('vehicles', 5);
        $this->assertDatabaseCount('appointments', 5);
        $this->assertDatabaseCount('job_cards', 4);
        $this->assertDatabaseCount('service_logs', 1);
        $this->assertDatabaseCount('parts', 8);
        $this->assertDatabaseCount('part_requisitions', 2);
        $this->assertDatabaseCount('purchase_orders', 2);
        $this->assertDatabaseCount('suppliers', 3);
        $this->assertDatabaseCount('service_bays', 5);
    }

    public function test_seeded_technician_can_render_the_workbench(): void
    {
        $this->seed();
        $technician = User::where('email', 'technician@kinetic.test')->firstOrFail();

        $this->actingAs($technician)
            ->get(route('technician.dashboard'))
            ->assertOk()
            ->assertSee('DEMO-JOB-1001');
    }
}
