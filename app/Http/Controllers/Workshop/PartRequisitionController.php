<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\JobCard;
use App\Models\PartRequisition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        if (Auth::user()->role === 'technician' && $jobCard->technician_id !== Auth::id()) {
            return back()->withErrors(['job_card_id' => 'You can only request parts for your own assigned job cards.']);
        }

        PartRequisition::create([
            'job_card_id' => $jobCard->id,
            'part_id' => $validated['part_id'],
            'requested_by' => Auth::id(),
            'quantity_requested' => $validated['quantity_requested'],
            'status' => 'pending',
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return back()->with('status', 'Spare part requisition submitted to Inventory.');
    }
}