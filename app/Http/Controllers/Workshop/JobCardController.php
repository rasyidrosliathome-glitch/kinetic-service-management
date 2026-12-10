<?php

namespace App\Http\Controllers\Workshop;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\ServiceLog;
use App\Models\User;
use App\Services\WorkspaceActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JobCardController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'mechanic_id' => ['required', 'integer', 'exists:users,id'],
            'diagnosis_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $appointment = Appointment::with('vehicle')->findOrFail($validated['appointment_id']);

        if ($appointment->jobCard) {
            return back()->withErrors(['appointment_id' => 'A job card already exists for this appointment.']);
        }

        $jobCard = DB::transaction(function () use ($appointment, $validated): JobCard {
            $jobCard = JobCard::create([
                'job_number' => 'JOB-' . strtoupper(Str::random(6)),
                'appointment_id' => $appointment->id,
                'vehicle_id' => $appointment->vehicle_id,
                'mechanic_id' => $validated['mechanic_id'],
                'status' => 'pending',
                'diagnosis_notes' => $validated['diagnosis_notes'] ?? null,
            ]);

            $appointment->update(['status' => 'confirmed']);

            return $jobCard;
        });

        app(WorkspaceActivity::class)->notifyUser(
            User::findOrFail($jobCard->mechanic_id),
            'Job assigned to you',
            'Job '.$jobCard->job_number.' is ready in your workbench.',
            route('mechanic.dashboard', [], false).'#mechanic-jobs',
            'jobs',
        );

        return back()->with('status', 'Job card created and assigned to mechanic.');
    }

    public function update(Request $request, JobCard $jobCard): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,quality_check,completed'],
            'labor_hours' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'labor_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        if ($user->hasRole('mechanic') && ! $user->hasRole('admin')) {
            abort_unless($jobCard->mechanic_id === $user->id, 403);

            $allowedStatuses = match ($jobCard->status) {
                'pending' => ['pending', 'in_progress'],
                'in_progress' => ['in_progress', 'quality_check'],
                'quality_check' => ['quality_check', 'completed'],
                'completed' => ['completed'],
                default => [],
            };

            if (! in_array($validated['status'], $allowedStatuses, true)) {
                return back()->withErrors([
                    'status' => 'Job progress must move through each stage in order.',
                ]);
            }
        }

        $previousStatus = $jobCard->status;

        DB::transaction(function () use ($jobCard, $validated) {
            $updates = [
                'status' => $validated['status'],
                'labor_hours' => $validated['labor_hours'] ?? $jobCard->labor_hours,
                'labor_notes' => $validated['labor_notes'] ?? $jobCard->labor_notes,
            ];

            if ($validated['status'] === 'in_progress' && ! $jobCard->started_at) {
                $updates['started_at'] = now();
            }

            if ($validated['status'] === 'completed' && ! $jobCard->completed_at) {
                $updates['completed_at'] = now();
            }

            $jobCard->update($updates);

            if ($validated['status'] === 'completed') {
                $jobCard->appointment?->update(['status' => 'completed']);

                $fulfilledParts = $jobCard->requisitions()
                    ->with('part')
                    ->where('status', 'fulfilled')
                    ->get()
                    ->map(fn ($req) => ($req->part?->name ?? 'Part') . ' (x' . $req->quantity_requested . ')')
                    ->implode(', ');

                $currentMileage = $jobCard->vehicle->current_mileage;

                ServiceLog::firstOrCreate(
                    ['job_card_id' => $jobCard->id],
                    [
                        'vehicle_id' => $jobCard->vehicle_id,
                        'service_mileage' => $currentMileage,
                        'service_summary' => $jobCard->appointment?->service_type ?? 'Workshop Service',
                        'parts_used_summary' => $fulfilledParts ?: 'Labor / inspection only',
                        'mechanic_remarks' => $jobCard->labor_notes,
                        'serviced_at' => now()->toDateString(),
                        'next_service_due_date' => now()->addMonths(6)->toDateString(),
                        'next_service_due_mileage' => $currentMileage + 10000,
                    ]
                );
            }
        });

        if ($previousStatus !== $jobCard->status) {
            $appointment = $jobCard->appointment()->firstOrFail();
            $customer = User::findOrFail($appointment->user_id);
            $statusLabel = str_replace('_', ' ', $jobCard->status);

            app(WorkspaceActivity::class)->notifyUser(
                $customer,
                'Repair progress updated',
                'Job '.$jobCard->job_number.' is now '.$statusLabel.'.',
                route('customer.dashboard', [], false).($jobCard->status === 'completed' ? '#customer-payments' : '#customer-repairs'),
                'jobs',
            );
        }

        return back()->with('status', "Job card {$jobCard->job_number} updated.");
    }
}