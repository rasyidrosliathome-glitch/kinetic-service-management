<?php

namespace Tests\Feature\Inventory;

use App\Models\Part;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseOrderApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_approve_a_pending_purchase_order(): void
    {
        $admin = $this->userWithRole('admin');
        $purchaseOrder = $this->purchaseOrder();

        $this->actingAs($admin)
            ->patch(route('admin.purchase-orders.approve', $purchaseOrder))
            ->assertRedirect()
            ->assertSessionHas('status', "Purchase order {$purchaseOrder->po_number} approved.");

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);
    }

    public function test_inventory_manager_cannot_approve_a_purchase_order(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $purchaseOrder = $this->purchaseOrder();

        $this->actingAs($inventoryManager)
            ->patch(route('admin.purchase-orders.approve', $purchaseOrder))
            ->assertForbidden();

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'pending_approval',
            'approved_by' => null,
        ]);
    }

    public function test_non_pending_purchase_orders_cannot_be_approved_again(): void
    {
        $admin = $this->userWithRole('admin');
        $purchaseOrder = $this->purchaseOrder('approved');

        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->patch(route('admin.purchase-orders.approve', $purchaseOrder))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('purchase_order');

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'approved',
        ]);
    }

    public function test_inventory_manager_cannot_receive_an_unapproved_order(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $purchaseOrder = $this->purchaseOrder();

        $this->actingAs($inventoryManager)
            ->from(route('inventory.dashboard'))
            ->post(route('inventory.purchase-orders.receive', $purchaseOrder))
            ->assertRedirect(route('inventory.dashboard'))
            ->assertSessionHasErrors('purchase_order');

        $this->assertSame(3, (int) $purchaseOrder->part->fresh()->stock_quantity);
        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'pending_approval',
        ]);
    }

    public function test_approved_orders_can_be_received_only_once(): void
    {
        $inventoryManager = $this->userWithRole('inventory_manager');
        $purchaseOrder = $this->purchaseOrder('approved');

        $this->actingAs($inventoryManager)
            ->post(route('inventory.purchase-orders.receive', $purchaseOrder))
            ->assertSessionHas('status', "Purchase order {$purchaseOrder->po_number} received; stock increased.");

        $this->post(route('inventory.purchase-orders.receive', $purchaseOrder))
            ->assertSessionHasNoErrors();

        $this->assertSame(8, (int) $purchaseOrder->part->fresh()->stock_quantity);
        $this->assertDatabaseHas('purchase_orders', [
            'id' => $purchaseOrder->id,
            'status' => 'received',
        ]);
    }

    public function test_admin_dashboard_lists_pending_purchase_orders_for_approval(): void
    {
        $admin = $this->userWithRole('admin');
        Role::firstOrCreate(['name' => 'technician', 'guard_name' => 'web']);
        $purchaseOrder = $this->purchaseOrder();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Purchase Order Approvals')
            ->assertSee($purchaseOrder->po_number)
            ->assertSee('Approve order');
    }

    private function purchaseOrder(string $status = 'pending_approval'): PurchaseOrder
    {
        $supplier = Supplier::create(['name' => 'Approval Test Supplier']);
        $part = Part::forceCreate([
            'sku' => 'APPROVAL-' . fake()->unique()->numerify('####'),
            'name' => 'Approval test part',
            'category' => 'Test',
            'stock_quantity' => 3,
            'reorder_threshold' => 5,
            'unit_price' => 12,
        ]);

        return PurchaseOrder::create([
            'po_number' => 'PO-APPROVAL-' . fake()->unique()->numerify('####'),
            'supplier_id' => $supplier->id,
            'part_id' => $part->id,
            'created_by' => User::factory()->create()->id,
            'quantity_ordered' => 5,
            'total_cost' => 60,
            'quoted_unit_price' => 12,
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
