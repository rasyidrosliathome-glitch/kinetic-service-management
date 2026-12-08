<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VehicleController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'registration_number' => ['required', 'string', 'max:30', 'unique:vehicles,registration_number'],
            'brand' => ['required', 'string', 'max:80'],
            'model' => ['required', 'string', 'max:80'],
            'year' => ['required', 'integer', 'min:1980', 'max:' . (now()->year + 1)],
            'vin' => ['nullable', 'string', 'max:50', 'unique:vehicles,vin'],
            'current_mileage' => ['required', 'integer', 'min:0'],
        ]);

        Vehicle::create([
            'user_id' => Auth::id(),
            'registration_number' => strtoupper(trim($validated['registration_number'])),
            'brand' => trim($validated['brand']),
            'model' => trim($validated['model']),
            'year' => $validated['year'],
            'vin' => $validated['vin'] ? strtoupper(trim($validated['vin'])) : null,
            'current_mileage' => $validated['current_mileage'],
        ]);

        return back()->with('status', 'Vehicle registered successfully.');
    }
}