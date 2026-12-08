<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = Auth::user();

    return match (true) {
        $user->hasRole('admin') => redirect()->route('admin.dashboard'),
        $user->hasRole('inventory_manager') => redirect()->route('inventory.dashboard'),
        $user->hasRole('technician') => redirect()->route('technician.dashboard'),
        default => redirect()->route('customer.dashboard'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/customer/dashboard', fn () => view('portals.customer'))
        ->middleware('role:customer')
        ->name('customer.dashboard');

    Route::get('/technician/dashboard', fn () => view('portals.technician'))
        ->middleware('role:technician')
        ->name('technician.dashboard');

    Route::get('/inventory/dashboard', fn () => view('portals.inventory'))
        ->middleware('role:inventory_manager')
        ->name('inventory.dashboard');

    Route::get('/admin/dashboard', fn () => view('portals.admin'))
        ->middleware('role:admin')
        ->name('admin.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';