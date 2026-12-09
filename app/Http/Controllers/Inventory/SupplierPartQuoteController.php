<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\SupplierPartQuote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierPartQuoteController extends Controller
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
            'unit_price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        SupplierPartQuote::updateOrCreate(
            [
                'supplier_id' => $validated['supplier_id'],
                'part_id' => $validated['part_id'],
            ],
            [
                'unit_price' => round((float) $validated['unit_price'], 2),
                'lead_time_days' => $validated['lead_time_days'],
            ],
        );

        return back()->with('status', 'Supplier quote saved.');
    }
}
