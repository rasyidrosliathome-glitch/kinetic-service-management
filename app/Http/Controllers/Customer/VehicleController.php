<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('vehicle-photos', 'local');

            if ($photoPath === false) {
                throw new RuntimeException('The vehicle photo could not be saved.');
            }
        }

        try {
            Vehicle::create([
                'user_id' => Auth::id(),
                'registration_number' => strtoupper(trim($validated['registration_number'])),
                'brand' => trim($validated['brand']),
                'model' => trim($validated['model']),
                'year' => $validated['year'],
                'vin' => ! empty($validated['vin']) ? strtoupper(trim($validated['vin'])) : null,
                'current_mileage' => $validated['current_mileage'],
                'photo_path' => $photoPath,
            ]);
        } catch (QueryException $exception) {
            if ($photoPath && ! Storage::disk('local')->delete($photoPath)) {
                Log::warning('Unable to remove a vehicle photo after registration failed.', [
                    'photo_path' => $photoPath,
                ]);
            }

            throw $exception;
        }

        return back()->with('status', 'Vehicle registered successfully.');
    }

    public function updateMileage(Request $request, Vehicle $vehicle): RedirectResponse
    {
        abort_unless((int) $vehicle->user_id === (int) Auth::id(), 403);

        $validated = $request->validate([
            'current_mileage' => [
                'required',
                'integer',
                'min:' . $vehicle->current_mileage,
            ],
        ], [
            'current_mileage.min' => 'Mileage cannot be lower than the current recorded reading.',
        ]);

        $vehicle->update([
            'current_mileage' => $validated['current_mileage'],
        ]);

        return back()->with('status', 'Vehicle mileage updated.');
    }

    public function updatePhoto(Request $request, Vehicle $vehicle): RedirectResponse
    {
        abort_unless((int) $vehicle->user_id === (int) Auth::id(), 403);

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $photoPath = $validated['photo']->store("vehicle-photos/{$vehicle->id}", 'local');

        if ($photoPath === false) {
            throw new RuntimeException('The vehicle photo could not be saved.');
        }

        $previousPhotoPath = $vehicle->photo_path;
        $vehicle->photo_path = $photoPath;
        try {
            $vehicle->save();
        } catch (QueryException $exception) {
            if (! Storage::disk('local')->delete($photoPath)) {
                Log::warning('Unable to remove a vehicle photo after its update failed.', [
                    'vehicle_id' => $vehicle->id,
                    'photo_path' => $photoPath,
                ]);
            }

            throw $exception;
        }

        if ($previousPhotoPath && ! Storage::disk('local')->delete($previousPhotoPath)) {
            Log::warning('Unable to remove the previous vehicle photo.', [
                'vehicle_id' => $vehicle->id,
                'photo_path' => $previousPhotoPath,
            ]);
        }

        return back()->with('status', 'Vehicle photo updated.');
    }

    public function photo(Vehicle $vehicle): StreamedResponse
    {
        $user = Auth::user();
        abort_unless($user, 401);

        $canView = (int) $vehicle->user_id === (int) $user->getAuthIdentifier()
            || $user->hasRole('admin')
            || ($user->hasRole('technician')
                && $vehicle->jobCards()->where('technician_id', $user->getAuthIdentifier())->exists());

        abort_unless($canView, 403);
        abort_unless($vehicle->photo_path && Storage::disk('local')->exists($vehicle->photo_path), 404);

        return Storage::disk('local')->response($vehicle->photo_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}