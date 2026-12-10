<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\PartRequisition;
use App\Models\User;
use App\Services\WorkspaceActivity;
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
            $requisition->loadMissing(['part', 'jobCard']);
            $requisition->update([
                'status' => 'rejected',
                'processed_by' => Auth::id(),
                'remarks' => $validated['remarks'] ?? $requisition->remarks,
            ]);
            $this->notifyRequester($requisition, 'rejected');

            return back()->with('status', 'Part requisition rejected.');
        }

        if ($validated['action'] === 'approve') {
            $requisition->loadMissing(['part', 'jobCard']);
            $requisition->update([
                'status' => 'approved',
                'processed_by' => Auth::id(),
                'remarks' => $validated['remarks'] ?? $requisition->remarks,
            ]);
            $this->notifyRequester($requisition, 'approved');

            return back()->with('status', 'Part requisition approved.');
        }

        try {
            $fulfillment = DB::transaction(function () use ($requisition, $validated): ?array {
                $lockedReq = PartRequisition::with('part')
                    ->lockForUpdate()
                    ->findOrFail($requisition->id);

                if ($lockedReq->status === 'fulfilled') {
                    return null;
                }

                $part = $lockedReq->part()->lockForUpdate()->firstOrFail();

                if ($part->stock_quantity < $lockedReq->quantity_requested) {
                    throw new \RuntimeException("Insufficient stock for {$part->name} (Available: {$part->stock_quantity}).");
                }

                $wasAboveReorderPoint = $part->stock_quantity > $part->reorder_threshold;
                $part->decrement('stock_quantity', $lockedReq->quantity_requested);
                $part->refresh();

                $lockedReq->update([
                    'status' => 'fulfilled',
                    'processed_by' => Auth::id(),
                    'unit_price' => $lockedReq->unit_price ?? $part->unit_price,
                    'remarks' => $validated['remarks'] ?? $lockedReq->remarks,
                ]);

                return [
                    'part_name' => $part->name,
                    'stock_quantity' => $part->stock_quantity,
                    'reorder_threshold' => $part->reorder_threshold,
                    'crossed_reorder_point' => $wasAboveReorderPoint && $part->stock_quantity <= $part->reorder_threshold,
                ];
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors(['requisition' => $e->getMessage()]);
        }

        if ($fulfillment === null) {
            return back()->with('status', 'This part requisition was already fulfilled; inventory was not deducted again.');
        }

        $requisition->loadMissing(['part', 'jobCard']);
        $this->notifyRequester($requisition, 'fulfilled');

        if ($fulfillment['crossed_reorder_point']) {
            $message = "{$fulfillment['part_name']} has {$fulfillment['stock_quantity']} in stock, at or below its reorder point of {$fulfillment['reorder_threshold']}.";
            $activity = app(WorkspaceActivity::class);
            $activity->notifyRole(
                'inventory_manager',
                'Part stock is low',
                $message,
                route('inventory.dashboard', [], false).'#inventory-parts',
                'inventory',
            );
            $activity->notifyRole(
                'admin',
                'Part stock is low',
                $message,
                route('admin.dashboard', [], false).'#admin-overview',
                'inventory',
            );
        }

        return back()->with('status', 'Part requisition fulfilled and inventory stock updated.');
    }

    private function notifyRequester(PartRequisition $requisition, string $status): void
    {
        $requester = User::findOrFail($requisition->requested_by);
        $partName = $requisition->part?->name ?? 'Part';
        $jobNumber = $requisition->jobCard?->job_number ?? 'work order';

        app(WorkspaceActivity::class)->notifyUser(
            $requester,
            'Part request '.ucfirst($status),
            "{$partName} request for {$jobNumber} was {$status}.",
            route('mechanic.dashboard', [], false).'#mechanic-jobs',
            'inventory',
        );
    }
}