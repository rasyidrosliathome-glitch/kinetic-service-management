<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\SupplierPartQuote;
use App\Services\WorkspaceActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->where('is_active', true),
            ],
            'part_id' => ['required', 'integer', 'exists:parts,id'],
            'quantity_ordered' => ['required', 'integer', 'min:1'],
            'expected_delivery_at' => ['nullable', 'date'],
        ]);

        $quote = SupplierPartQuote::query()
            ->where('supplier_id', $validated['supplier_id'])
            ->where('part_id', $validated['part_id'])
            ->first();

        if (! $quote) {
            return back()
                ->withErrors(['supplier_id' => 'Save a quote for this supplier and part before creating the purchase order.'])
                ->withInput();
        }

        $totalCost = round((float) $quote->unit_price * $validated['quantity_ordered'], 2);

        $purchaseOrder = PurchaseOrder::create([
            'po_number' => 'PO-' . strtoupper(Str::random(6)),
            'supplier_id' => $quote->supplier_id,
            'part_id' => $quote->part_id,
            'created_by' => Auth::id(),
            'quantity_ordered' => $validated['quantity_ordered'],
            'total_cost' => $totalCost,
            'quoted_unit_price' => $quote->unit_price,
            'status' => 'pending_approval',
            'expected_delivery_at' => $validated['expected_delivery_at'] ?? null,
        ]);

        app(WorkspaceActivity::class)->notifyRole(
            'admin',
            'Purchase order awaiting approval',
            $purchaseOrder->po_number.' is ready for review.',
            route('admin.dashboard', [], false).'#admin-purchase-approvals',
            'inventory',
            Auth::id(),
        );

        return back()->with('status', 'Purchase order created.');
    }

    public function receive(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        DB::transaction(function () use ($purchaseOrder) {
            $lockedPo = PurchaseOrder::with('part')
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($lockedPo->status === 'received') {
                return;
            }

            if ($lockedPo->status !== 'approved') {
                throw ValidationException::withMessages([
                    'purchase_order' => 'Only approved purchase orders can be marked as received.',
                ]);
            }

            $lockedPo->part->increment('stock_quantity', $lockedPo->quantity_ordered);
            $lockedPo->update(['status' => 'received']);
        });

        return back()->with('status', "Purchase order {$purchaseOrder->po_number} received; stock increased.");
    }

    public function approve(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        DB::transaction(function () use ($purchaseOrder): void {
            $lockedPo = PurchaseOrder::lockForUpdate()->findOrFail($purchaseOrder->id);

            if ($lockedPo->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'purchase_order' => 'Only pending purchase orders can be approved.',
                ]);
            }

            $lockedPo->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
            ]);
        });

        app(WorkspaceActivity::class)->notifyRole(
            'inventory_manager',
            'Purchase order approved',
            $purchaseOrder->po_number.' was approved and can be received when it arrives.',
            route('inventory.dashboard', [], false).'#inventory-purchase-orders',
            'inventory',
            Auth::id(),
        );

        return back()->with('status', "Purchase order {$purchaseOrder->po_number} approved.");
    }
}