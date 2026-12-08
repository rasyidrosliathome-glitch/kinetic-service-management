<?php

use App\Http\Controllers\Customer\AppointmentController;
use App\Http\Controllers\Customer\VehicleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Workshop\JobCardController;
use App\Http\Controllers\Workshop\PartRequisitionController;
use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Part;
use App\Models\ServiceBay;
use App\Models\User;
use App\Models\Vehicle;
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
    Route::get('/customer/dashboard', function () {
        $userId = Auth::id();

        return view('portals.customer', [
            'vehicles' => Vehicle::where('user_id', $userId)->with('serviceLogs')->latest()->get(),
            'bays' => ServiceBay::where('status', '!=', 'maintenance')->orderBy('name')->get(),
            'appointments' => Appointment::where('user_id', $userId)
                ->with(['vehicle', 'serviceBay', 'jobCard'])
                ->latest('scheduled_at')
                ->get(),
        ]);
    })->middleware('role:customer')->name('customer.dashboard');

    Route::post('/customer/vehicles', [VehicleController::class, 'store'])
        ->middleware('role:customer')
        ->name('customer.vehicles.store');

    Route::post('/customer/appointments', [AppointmentController::class, 'store'])
        ->middleware('role:customer')
        ->name('customer.appointments.store');

    Route::get('/technician/dashboard', function () {
        $techId = Auth::id();

        return view('portals.technician', [
            'jobCards' => JobCard::where('technician_id', $techId)
                ->with(['vehicle', 'appointment', 'requisitions.part'])
                ->latest()
                ->get(),
            'parts' => Part::orderBy('name')->get(),
        ]);
    })->middleware('role:technician')->name('technician.dashboard');

    Route::get('/admin/dashboard', function () {
        return view('portals.admin', [
            'appointments' => Appointment::with(['customer', 'vehicle', 'serviceBay', 'jobCard'])
                ->latest('scheduled_at')
                ->get(),
            'technicians' => User::role('technician')->orderBy('name')->get(),
            'jobCards' => JobCard::with(['vehicle', 'technician'])->latest()->get(),
        ]);
    })->middleware('role:admin')->name('admin.dashboard');

    Route::post('/workshop/job-cards', [JobCardController::class, 'store'])
        ->middleware('role:admin')
        ->name('workshop.job-cards.store');

    Route::patch('/workshop/job-cards/{jobCard}', [JobCardController::class, 'update'])
        ->middleware('role:technician|admin')
        ->name('workshop.job-cards.update');

    Route::post('/workshop/requisitions', [PartRequisitionController::class, 'store'])
        ->middleware('role:technician|admin')
        ->name('workshop.requisitions.store');

    Route::get('/inventory/dashboard', fn () => view('portals.inventory'))
        ->middleware('role:inventory_manager')
        ->name('inventory.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';