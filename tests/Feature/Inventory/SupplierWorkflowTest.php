<?php

namespace Tests\Feature\Inventory;

use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Part;
use App\Models\PartRequisition;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPartQuote;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupplierWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_manager_can_add_an_approved_vendor(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');

        $this->actingAs($inventoryManager)
            ->post(route('inventory.suppliers.store'), [
                'name' => 'Reliable Motor Supplies',
                'contact_person' => 'Sam Lee',
                'email' => 'sales@example.test',
                'phone' => '0123456789',
                'address' => '12 Service Road',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Approved vendor added.');

        $this->assertDatabaseHas('suppliers', [
            'name' => 'Reliable Motor Supplies',
            'email' => 'sales@example.test',
            'is_active' => true,
        ]);
    }

    public function test_inventory_manager_can_update_a_part_quote_and_set_it_as_preferred(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $supplier = Supplier::create(['name' => 'Parts Direct']);
        $part = $this->part('OIL-001');

        $this->actingAs($inventoryManager)
            ->post(route('inventory.supplier-quotes.store'), [
                'supplier_id' => $supplier->id,
                'part_id' => $part->id,
                'unit_price' => 28.50,
                'lead_time_days' => 2,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Supplier quote saved.');

        $this->post(route('inventory.supplier-quotes.store'), [
            'supplier_id' => $supplier->id,
            'part_id' => $part->id,
            'unit_price' => 27.25,
            'lead_time_days' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('supplier_part_quotes', 1);
        $this->assertDatabaseHas('supplier_part_quotes', [
            'supplier_id' => $supplier->id,
            'part_id' => $part->id,
            'unit_price' => '27.25',
            'lead_time_days' => 1,
        ]);

        $this->patch(route('inventory.parts.preferred-supplier.update', $part), [
            'supplier_id' => $supplier->id,
        ])->assertSessionHas('status', 'Preferred supplier updated.');

        $this->assertDatabaseHas('parts', [
            'id' => $part->id,
            'preferred_supplier_id' => $supplier->id,
        ]);
    }

    public function test_purchase_order_uses_the_selected_supplier_quote(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $supplier = Supplier::create(['name' => 'Fast Auto Supply']);
        $part = $this->part('FLT-001');
        SupplierPartQuote::create([
            'supplier_id' => $supplier->id,
            'part_id' => $part->id,
            'unit_price' => 12.40,
            'lead_time_days' => 3,
        ]);

        $this->actingAs($inventoryManager)
            ->post(route('inventory.purchase-orders.store'), [
                'supplier_id' => $supplier->id,
                'part_id' => $part->id,
                'quantity_ordered' => 5,
                'expected_delivery_at' => now()->addDays(3)->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Purchase order created.');

        $purchaseOrder = PurchaseOrder::firstOrFail();
        $this->assertSame($supplier->id, $purchaseOrder->supplier_id);
        $this->assertSame($part->id, $purchaseOrder->part_id);
        $this->assertSame('12.40', $purchaseOrder->quoted_unit_price);
        $this->assertEquals(62.00, (float) $purchaseOrder->total_cost);
    }

    public function test_inventory_dashboard_shows_saved_quotes_and_preselects_the_preferred_vendor(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $preferredSupplier = Supplier::create(['name' => 'Preferred Supply']);
        $lowerCostSupplier = Supplier::create(['name' => 'Lower Cost Supply']);
        $part = $this->part('AIR-001');
        $part->preferred_supplier_id = $preferredSupplier->id;
        $part->save();

        SupplierPartQuote::create([
            'supplier_id' => $preferredSupplier->id,
            'part_id' => $part->id,
            'unit_price' => 20,
            'lead_time_days' => 2,
        ]);
        SupplierPartQuote::create([
            'supplier_id' => $lowerCostSupplier->id,
            'part_id' => $part->id,
            'unit_price' => 18,
            'lead_time_days' => 5,
        ]);

        $response = $this->actingAs($inventoryManager)
            ->get(route('inventory.dashboard'))
            ->assertOk()
            ->assertSee('Compare Quotes & Create Purchase Order')
            ->assertSee($preferredSupplier->name)
            ->assertSee($lowerCostSupplier->name)
            ->assertSee('Preferred');

        $this->assertStringContainsString(
            '<option value="'.$preferredSupplier->id.'" selected>',
            $response->getContent(),
        );
    }

    public function test_inventory_dashboard_renders_requisition_rows_with_search_filtering(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $technician = $this->userWithRole('technician');
        $customer = User::factory()->create();
        $vehicle = Vehicle::create([
            'user_id' => $customer->id,
            'registration_number' => 'TEST 1001',
            'brand' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2022,
            'current_mileage' => 25000,
        ]);
        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'scheduled_at' => now(),
            'service_type' => 'Brake inspection',
            'status' => 'confirmed',
        ]);
        $jobCard = JobCard::create([
            'job_number' => 'TEST-REQ-1001',
            'appointment_id' => $appointment->id,
            'vehicle_id' => $vehicle->id,
            'technician_id' => $technician->id,
            'status' => 'pending',
            'labor_hours' => 0,
        ]);
        $part = $this->part('BRK-REQ-001');
        PartRequisition::forceCreate([
            'job_card_id' => $jobCard->id,
            'part_id' => $part->id,
            'requested_by' => $technician->id,
            'quantity_requested' => 1,
            'status' => 'pending',
        ]);

        $this->actingAs($inventoryManager)
            ->get(route('inventory.dashboard'))
            ->assertOk()
            ->assertSee('TEST-REQ-1001')
            ->assertSee($part->name)
            ->assertSee($technician->name)
            ->assertSee('requisitionSearch');
    }

    public function test_purchase_order_requires_a_saved_quote_for_the_supplier_and_part(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $supplier = Supplier::create(['name' => 'No Quote Supplier']);
        $part = $this->part('BRK-001');

        $this->actingAs($inventoryManager)
            ->from(route('inventory.dashboard'))
            ->post(route('inventory.purchase-orders.store'), [
                'supplier_id' => $supplier->id,
                'part_id' => $part->id,
                'quantity_ordered' => 2,
            ])
            ->assertRedirect(route('inventory.dashboard'))
            ->assertSessionHasErrors('supplier_id');

        $this->assertDatabaseCount('purchase_orders', 0);
    }

    private function part(string $sku): Part
    {
        return Part::forceCreate([
            'sku' => $sku,
            'name' => 'Test part '.$sku,
            'category' => 'Test',
            'stock_quantity' => 2,
            'reorder_threshold' => 5,
            'unit_price' => 10,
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
