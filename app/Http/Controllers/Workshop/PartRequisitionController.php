<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\JobCard;
use App\Models\PartRequisition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PartRequisitionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'job_card_id' => ['required', 'integer', 'exists:job_cards,id'],
            'part_id' => ['required', 'integer', 'exists:parts,id'],
            'quantity_requested' => ['required', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $jobCard = JobCard::findOrFail($validated['job_card_id']);
        $user = $request->user();

        if ($user->hasRole('technician') && ! $user->hasRole('admin')) {
            abort_unless($jobCard->technician_id === $user->id, 403);
        }

        PartRequisition::create([
            'job_card_id' => $jobCard->id,
            'part_id' => $validated['part_id'],
            'requested_by' => $user->id,
            'quantity_requested' => $validated['quantity_requested'],
            'status' => 'pending',
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return back()->with('status', 'Spare part requisition submitted to Inventory.');
    }
}