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
            'role' => ['required', 'in:customer,technician,inventory_manager,admin'],
        ]);

        $user->syncRoles([$validated['role']]);

        return back()->with('status', "Updated {$user->name}'s role to {$validated['role']}.");
    }
}