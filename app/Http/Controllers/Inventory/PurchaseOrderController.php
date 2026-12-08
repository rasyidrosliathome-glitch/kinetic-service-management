<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Part;
use App\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PurchaseOrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'part_id' => ['required', 'integer', 'exists:parts,id'],
            'quantity_ordered' => ['required', 'integer', 'min:1'],
            'expected_delivery_at' => ['nullable', 'date'],
        ]);

        $part = Part::findOrFail($validated['part_id']);
        $totalCost = round($part->unit_price * $validated['quantity_ordered'], 2);

        PurchaseOrder::create([
            'po_number' => 'PO-' . strtoupper(Str::random(6)),
            'supplier_id' => $validated['supplier_id'],
            'part_id' => $part->id,
            'created_by' => Auth::id(),
            'quantity_ordered' => $validated['quantity_ordered'],
            'total_cost' => $totalCost,
            'status' => 'pending_approval',
            'expected_delivery_at' => $validated['expected_delivery_at'] ?? null,
        ]);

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

            $lockedPo->part->increment('stock_quantity', $lockedPo->quantity_ordered);
            $lockedPo->update(['status' => 'received']);
        });

        return back()->with('status', "Purchase order {$purchaseOrder->po_number} received; stock increased.");
    }
}