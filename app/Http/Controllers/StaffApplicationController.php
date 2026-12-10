<?php

namespace App\Http\Controllers;

use App\Models\StaffApplication;
use App\Models\User;
use App\Services\WorkspaceActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffApplicationController extends Controller
{
    public function create(): View
    {
        return view('staff-applications.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('staff_applications', 'email')->where(fn ($query) => $query->where('status', 'pending')),
            ],
            'phone' => ['required', 'string', 'max:40'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'applied_role' => ['required', Rule::in(['mechanic', 'inventory_manager'])],
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $directory = 'staff-applications/'.Str::uuid();
        $file = $validated['resume'];
        $path = $file->store($directory, 'local');

        if ($path === false) {
            throw new \RuntimeException('The resume could not be saved.');
        }

        $documents = [[
            'path' => $path,
            'name' => $file->getClientOriginalName(),
        ]];

        try {
            $application = StaffApplication::create([
                'name' => trim($validated['name']),
                'email' => $validated['email'],
                'phone' => trim($validated['phone']),
                'date_of_birth' => $validated['date_of_birth'],
                'applied_role' => $validated['applied_role'],
                'qualifications' => '',
                'documents' => $documents,
            ]);
        } catch (\Throwable $exception) {
            $this->deleteDocuments($documents);

            throw $exception;
        }

        app(WorkspaceActivity::class)->notifyRole(
            'admin',
            'New staff application',
            $application->name.' applied for the '.str_replace('_', ' ', $application->applied_role).' role.',
            route('admin.dashboard', [], false).'#admin-applications',
            'applications',
        );

        return back()->with('status', 'Your application has been submitted for review.');
    }

    public function approve(Request $request, StaffApplication $staffApplication): RedirectResponse
    {
        $validated = $request->validate([
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = DB::transaction(function () use ($request, $staffApplication, $validated): User {
            $application = StaffApplication::query()->lockForUpdate()->findOrFail($staffApplication->id);

            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'This application has already been reviewed.',
                ]);
            }

            if (User::where('email', $application->email)->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'An account already uses this applicant email, so an account cannot be created.',
                ]);
            }

            $user = User::create([
                'name' => $application->name,
                'email' => $application->email,
                'password' => Hash::make(Str::random(64)),
            ]);
            $role = Role::firstOrCreate([
                'name' => $application->applied_role,
                'guard_name' => 'web',
            ]);
            $user->assignRole($role);

            $application->update([
                'status' => 'approved',
                'decision_notes' => $validated['decision_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'user_id' => $user->id,
            ]);

            return $user;
        });

        try {
            $resetStatus = Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $exception) {
            Log::error('Staff account was created but its password setup email could not be sent.', [
                'application_id' => $staffApplication->id,
            ]);

            return back()->withErrors([
                'application' => "Account created, but the password setup email could not be sent. Please arrange a password reset for {$user->email}.",
            ]);
        }

        if ($resetStatus !== Password::RESET_LINK_SENT) {
            return back()->withErrors([
                'application' => "Account created, but the password setup link could not be sent ({$resetStatus}). Please arrange a password reset for {$user->email}.",
            ]);
        }

        $roleLabel = $staffApplication->applied_role === 'mechanic' ? 'mechanic' : 'inventory assistant';

        return back()->with('status', "Application approved and {$user->name}'s {$roleLabel} account created. A password setup link was sent to the applicant.");
    }

    public function reject(Request $request, StaffApplication $staffApplication): RedirectResponse
    {
        $validated = $request->validate([
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $staffApplication, $validated): void {
            $application = StaffApplication::query()->lockForUpdate()->findOrFail($staffApplication->id);

            if ($application->status !== 'pending') {
                throw ValidationException::withMessages([
                    'application' => 'This application has already been reviewed.',
                ]);
            }

            $application->update([
                'status' => 'rejected',
                'decision_notes' => $validated['decision_notes'] ?? null,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('status', 'The staff application was rejected.');
    }

    public function document(StaffApplication $staffApplication, int $document): StreamedResponse
    {
        $file = $staffApplication->documents[$document] ?? abort(404);
        abort_unless(Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], basename($file['name']));
    }

    private function deleteDocuments(array $documents): void
    {
        foreach ($documents as $document) {
            if (! Storage::disk('local')->delete($document['path'])) {
                Log::warning('Unable to remove a staff application document after submission failed.', [
                    'path' => $document['path'],
                ]);
            }
        }
    }
}
