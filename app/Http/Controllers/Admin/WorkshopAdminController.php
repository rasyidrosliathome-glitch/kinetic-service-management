<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceBay;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkshopAdminController extends Controller
{
    public function updateBay(Request $request, ServiceBay $bay): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,occupied,maintenance'],
        ]);

        $bay->update(['status' => $validated['status']]);

        return back()->with('status', "{$bay->name} status updated to {$validated['status']}.");
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:customer,mechanic,inventory_manager,admin'],
        ]);

        if ($user->hasRole('customer') && $validated['role'] !== 'customer') {
            return back()->withErrors(['role' => 'Customer accounts keep the customer role and cannot be changed to a staff role.']);
        }

        $user->syncRoles([$validated['role']]);

        return back()->with('status', "Updated {$user->name}'s role to {$validated['role']}.");
    }

    public function deleteUser(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'You cannot delete the account you are currently using.']);
        }

        if ($user->hasRole('admin') && User::role('admin')->count() <= 1) {
            return back()->withErrors(['user' => 'The last administrator account cannot be deleted.']);
        }

        $name = $user->name;

        if (! $user->delete()) {
            return back()->withErrors(['user' => 'The account could not be deleted. Please try again.']);
        }

        return redirect()->route('admin.dashboard')->with('status', "Deleted {$name}'s account.");
    }
}