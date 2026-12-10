<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Vehicle;
use App\Services\WorkspaceActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        if ($appointment->user_id !== Auth::id()) {
            abort(403);
        }

        $this->ensureAppointmentCanBeChanged($appointment, 'rescheduled');

        $validated = $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
            'service_bay_id' => ['required', 'integer', 'exists:service_bays,id'],
        ]);

        $conflict = Appointment::where('service_bay_id', $validated['service_bay_id'])
            ->where('scheduled_at', $validated['scheduled_at'])
            ->where('id', '!=', $appointment->id)
            ->whereNotIn('status', ['cancelled'])
            ->exists();

        if ($conflict) {
            return back()->withErrors([
                'scheduled_at' => 'That service bay is already booked at the new date and time.',
            ]);
        }

        $appointment->update([
            'service_bay_id' => $validated['service_bay_id'],
            'scheduled_at' => $validated['scheduled_at'],
            'status' => 'pending',
        ]);

        app(WorkspaceActivity::class)->notifyRole(
            'admin',
            'Appointment rescheduled',
            $request->user()->name.' rescheduled '.$appointment->service_type.'.',
            route('admin.dashboard', [], false).'#admin-appointments',
            'appointments',
        );

        return back()->with('status', 'Appointment rescheduled and awaiting confirmation.');
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        if ($appointment->user_id !== Auth::id()) {
            abort(403);
        }

        $this->ensureAppointmentCanBeChanged($appointment, 'cancelled');

        $appointment->update(['status' => 'cancelled']);

        app(WorkspaceActivity::class)->notifyRole(
            'admin',
            'Appointment cancelled',
            $request->user()->name.' cancelled '.$appointment->service_type.'.',
            route('admin.dashboard', [], false).'#admin-appointments',
            'appointments',
        );

        return back()->with('status', 'Appointment cancelled. The bay slot is now open.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'service_bay_id' => ['required', 'integer', 'exists:service_bays,id'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'service_type' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $ownsVehicle = Vehicle::where('id', $validated['vehicle_id'])
            ->where('user_id', Auth::id())
            ->exists();

        if (! $ownsVehicle) {
            return back()->withErrors(['vehicle_id' => 'You can only book appointments for your own vehicles.']);
        }

        $conflict = Appointment::where('service_bay_id', $validated['service_bay_id'])
            ->where('scheduled_at', $validated['scheduled_at'])
            ->whereNotIn('status', ['cancelled'])
            ->exists();

        if ($conflict) {
            return back()->withErrors([
                'scheduled_at' => 'That service bay is already booked at the selected date and time.',
            ])->withInput();
        }

        $appointment = Appointment::create([
            'user_id' => Auth::id(),
            'vehicle_id' => $validated['vehicle_id'],
            'service_bay_id' => $validated['service_bay_id'],
            'scheduled_at' => $validated['scheduled_at'],
            'service_type' => trim($validated['service_type']),
            'notes' => $validated['notes'] ?? null,
            'status' => 'pending',
        ]);

        app(WorkspaceActivity::class)->notifyRole(
            'admin',
            'New appointment request',
            $request->user()->name.' requested '.$appointment->service_type.'.',
            route('admin.dashboard', [], false).'#admin-appointments',
            'appointments',
        );

        return back()->with('status', 'Appointment request submitted and waiting for confirmation.');
    }

    private function ensureAppointmentCanBeChanged(Appointment $appointment, string $action): void
    {
        if (! in_array($appointment->status, ['pending', 'confirmed'], true)) {
            throw ValidationException::withMessages([
                'appointment' => "Only pending or confirmed appointments can be {$action}.",
            ]);
        }
    }
}