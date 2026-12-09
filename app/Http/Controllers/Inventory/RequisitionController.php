<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\PartRequisition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RequisitionController extends Controller
{
    public function update(Request $request, PartRequisition $requisition): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,fulfill,reject'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['action'] === 'reject') {
            $requisition->update([
                'status' => 'rejected',
                'processed_by' => Auth::id(),
                'remarks' => $validated['remarks'] ?? $requisition->remarks,
            ]);

            return back()->with('status', 'Part requisition rejected.');
        }

        if ($validated['action'] === 'approve') {
            $requisition->update([
                'status' => 'approved',
                'processed_by' => Auth::id(),
                'remarks' => $validated['remarks'] ?? $requisition->remarks,
            ]);

            return back()->with('status', 'Part requisition approved.');
        }

        // Fulfill: deduct from parts.stock_quantity safely
        try {
            DB::transaction(function () use ($requisition, $validated) {
                $lockedReq = PartRequisition::with('part')
                    ->lockForUpdate()
                    ->findOrFail($requisition->id);

                if ($lockedReq->status === 'fulfilled') {
                    return;
                }

                $part = $lockedReq->part()->lockForUpdate()->firstOrFail();

                if ($part->stock_quantity < $lockedReq->quantity_requested) {
                    throw new \RuntimeException("Insufficient stock for {$part->name} (Available: {$part->stock_quantity}).");
                }

                $part->decrement('stock_quantity', $lockedReq->quantity_requested);

                $lockedReq->update([
                    'status' => 'fulfilled',
                    'processed_by' => Auth::id(),
                    'unit_price' => $lockedReq->unit_price ?? $part->unit_price,
                    'remarks' => $validated['remarks'] ?? $lockedReq->remarks,
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['requisition' => $e->getMessage()]);
        }

        return back()->with('status', 'Part requisition fulfilled and inventory stock updated.');
    }
}