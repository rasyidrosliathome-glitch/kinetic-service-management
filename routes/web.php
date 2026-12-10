<?php

use App\Http\Controllers\Admin\WorkshopAdminController;
use App\Http\Controllers\Admin\WorkshopReportController;
use App\Http\Controllers\Customer\AppointmentController;
use App\Http\Controllers\Customer\ExportServiceHistoryController;
use App\Http\Controllers\Customer\PaymentController;
use App\Http\Controllers\Customer\VehicleController;
use App\Http\Controllers\Inventory\PartController;
use App\Http\Controllers\Inventory\PurchaseOrderController;
use App\Http\Controllers\Inventory\RequisitionController;
use App\Http\Controllers\Inventory\SupplierController;
use App\Http\Controllers\Inventory\SupplierPartQuoteController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffApplicationController;
use App\Http\Controllers\WorkspaceActivityController;
use App\Http\Controllers\Workshop\JobCardController;
use App\Http\Controllers\Workshop\PartRequisitionController;
use App\Models\Appointment;
use App\Models\JobCard;
use App\Models\Part;
use App\Models\PartRequisition;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\ServiceBay;
use App\Models\StaffApplication;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\JobCardInvoiceCalculator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/work-with-us', [StaffApplicationController::class, 'create'])
    ->name('staff-applications.create');
Route::post('/work-with-us', [StaffApplicationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('staff-applications.store');

Route::get('/dashboard', function () {
    /** @var \App\Models\User $user */
    $user = Auth::user();

    return match (true) {
        $user->hasRole('admin') => redirect()->route('admin.dashboard'),
        $user->hasRole('inventory_manager') => redirect()->route('inventory.dashboard'),
        $user->hasRole('mechanic') => redirect()->route('mechanic.dashboard'),
        default => redirect()->route('customer.dashboard'),
    };
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/workspace-activity', [WorkspaceActivityController::class, 'index'])
        ->name('workspace-activity.index');
    Route::post('/workspace-notifications/{notification}/open', [WorkspaceActivityController::class, 'open'])
        ->whereUuid('notification')
        ->name('workspace-notifications.open');
    Route::post('/workspace-notifications/read-all', [WorkspaceActivityController::class, 'markAllRead'])
        ->name('workspace-notifications.read-all');

    Route::get('/vehicles/{vehicle}/photo', [VehicleController::class, 'photo'])
        ->name('vehicles.photo');

    Route::middleware('role:customer')->group(function () {
        Route::get('/customer/service-history/export', ExportServiceHistoryController::class)
            ->name('customer.service-history.export');

        Route::get('/customer/dashboard', function (JobCardInvoiceCalculator $calculator) {
            $userId = Auth::id();
            $completedJobs = JobCard::with([
                'appointment',
                'vehicle',
                'mechanic',
                'payment.items',
                'requisitions.part',
            ])
                ->where('status', 'completed')
                ->whereHas('appointment', fn ($query) => $query->where('user_id', $userId))
                ->latest('completed_at')
                ->get();
            $invoiceLines = $completedJobs->mapWithKeys(function ($job) use ($calculator) {
                $paymentItems = $job->payment?->items;
                $lines = $paymentItems?->isNotEmpty()
                    ? $paymentItems->map(fn ($item) => [
                        'type' => $item->type,
                        'description' => $item->description,
                        'quantity' => (float) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'line_total' => (float) $item->line_total,
                    ])->all()
                    : $calculator->linesFor($job);

                return [$job->id => $lines];
            });

            return view('portals.customer', [
                'vehicles' => Vehicle::where('user_id', $userId)->with('serviceLogs.jobCard')->latest()->get(),
                'bays' => ServiceBay::where('status', '!=', 'maintenance')->orderBy('name')->get(),
                'appointments' => Appointment::where('user_id', $userId)
                    ->with(['vehicle', 'serviceBay', 'jobCard'])
                    ->latest('scheduled_at')
                    ->get(),
                'completedJobs' => $completedJobs,
                'invoiceLines' => $invoiceLines,
            ]);
        })->name('customer.dashboard');

        Route::post('/customer/job-cards/{jobCard}/payments', [PaymentController::class, 'store'])
            ->name('customer.payments.store');

        Route::get('/customer/payments/{payment}/receipt', [PaymentController::class, 'receipt'])
            ->name('customer.payments.receipt');

        Route::post('/customer/vehicles', [VehicleController::class, 'store'])
            ->name('customer.vehicles.store');

        Route::patch('/customer/vehicles/{vehicle}/mileage', [VehicleController::class, 'updateMileage'])
            ->name('customer.vehicles.mileage.update');

        Route::post('/customer/vehicles/{vehicle}/photo', [VehicleController::class, 'updatePhoto'])
            ->name('customer.vehicles.photo.update');

        Route::post('/customer/appointments', [AppointmentController::class, 'store'])
            ->name('customer.appointments.store');

        Route::patch('/customer/appointments/{appointment}', [AppointmentController::class, 'update'])
            ->name('customer.appointments.update');

        Route::post('/customer/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
            ->name('customer.appointments.cancel');
    });

    Route::get('/mechanic/dashboard', function () {
        $mechanicId = Auth::id();

        return view('portals.mechanic', [
            'jobCards' => JobCard::where('mechanic_id', $mechanicId)
                ->with(['vehicle', 'appointment', 'requisitions.part'])
                ->latest()
                ->get(),
            'parts' => Part::orderBy('name')->get(),
        ]);
    })->middleware('role:mechanic')->name('mechanic.dashboard');

    Route::patch('/admin/bays/{bay}', [WorkshopAdminController::class, 'updateBay'])
        ->middleware('role:admin')
        ->name('admin.bays.update');

    Route::patch('/admin/users/{user}/role', [WorkshopAdminController::class, 'updateUserRole'])
        ->middleware('role:admin')
        ->name('admin.users.role');

    Route::post('/admin/staff-applications/{staffApplication}/approve', [StaffApplicationController::class, 'approve'])
        ->middleware('role:admin')
        ->name('admin.staff-applications.approve');

    Route::post('/admin/staff-applications/{staffApplication}/reject', [StaffApplicationController::class, 'reject'])
        ->middleware('role:admin')
        ->name('admin.staff-applications.reject');

    Route::get('/admin/staff-applications/{staffApplication}/documents/{document}', [StaffApplicationController::class, 'document'])
        ->middleware('role:admin')
        ->whereNumber('document')
        ->name('admin.staff-applications.document');

    Route::delete('/admin/users/{user}', [WorkshopAdminController::class, 'deleteUser'])
        ->middleware('role:admin')
        ->name('admin.users.destroy');

    Route::patch('/admin/payments/{payment}/confirm-cash', [PaymentController::class, 'confirmCash'])
        ->middleware('role:admin')
        ->name('admin.payments.confirm-cash');

    Route::get('/admin/dashboard', function () {
        $parts = Part::all();

        return view('portals.admin', [
            'appointments' => Appointment::with(['customer', 'vehicle', 'serviceBay', 'jobCard'])
                ->latest('scheduled_at')
                ->get(),
            'mechanics' => User::role('mechanic')->orderBy('name')->get(),
            'users' => User::with('roles')->orderBy('name')->get(),
            'staffApplications' => StaffApplication::where('status', 'pending')->latest()->get(),
            'jobCards' => JobCard::with(['vehicle', 'mechanic'])->latest()->get(),
            'bays' => ServiceBay::orderBy('name')->get(),
            'pendingPurchaseOrders' => PurchaseOrder::with(['supplier', 'part'])
                ->where('status', 'pending_approval')
                ->latest()
                ->get(),
            'pendingCashPayments' => Payment::with(['customer', 'jobCard.vehicle', 'jobCard.appointment'])
                ->where('method', 'cash')
                ->where('status', 'awaiting_cash_confirmation')
                ->latest()
                ->get(),
            'recentPayments' => Payment::with(['customer', 'jobCard.vehicle'])
                ->where('status', 'paid')
                ->latest('paid_at')
                ->limit(10)
                ->get(),
            'metrics' => [
                'total_appointments' => Appointment::count(),
                'active_job_cards' => JobCard::whereIn('status', ['pending', 'in_progress', 'quality_check'])->count(),
                'completed_job_cards' => JobCard::where('status', 'completed')->count(),
                'inventory_valuation' => $parts->sum(fn ($part) => $part->stock_quantity * $part->unit_price),
                'low_stock_count' => $parts->filter(fn ($part) => $part->stock_quantity <= $part->reorder_threshold)->count(),
                'pending_pos' => PurchaseOrder::where('status', 'pending_approval')->count(),
            ],
        ]);
    })->middleware('role:admin')->name('admin.dashboard');

    Route::get('/admin/reports', [WorkshopReportController::class, 'index'])
        ->middleware('role:admin')
        ->name('admin.reports');
    Route::get('/admin/reports/export', [WorkshopReportController::class, 'export'])
        ->middleware('role:admin')
        ->name('admin.reports.export');

    Route::post('/workshop/job-cards', [JobCardController::class, 'store'])
        ->middleware('role:admin')
        ->name('workshop.job-cards.store');

    Route::patch('/workshop/job-cards/{jobCard}', [JobCardController::class, 'update'])
        ->middleware('role:mechanic|admin')
        ->name('workshop.job-cards.update');

    Route::post('/workshop/requisitions', [PartRequisitionController::class, 'store'])
        ->middleware('role:mechanic|admin')
        ->name('workshop.requisitions.store');

    Route::get('/inventory/dashboard', function () {
        $parts = Part::with([
            'supplier',
            'supplierQuotes' => fn ($query) => $query
                ->whereHas('supplier', fn ($supplierQuery) => $supplierQuery->where('is_active', true))
                ->with('supplier'),
        ])->orderBy('name')->get();

        return view('portals.inventory', [
            'parts' => $parts,
            'lowStockParts' => $parts->filter(fn ($part) => $part->stock_quantity <= $part->reorder_threshold),
            'requisitions' => PartRequisition::with(['part', 'jobCard', 'requester'])->latest()->get(),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'purchaseOrders' => PurchaseOrder::with(['supplier', 'part'])->latest()->get(),
        ]);

    })->middleware('role:inventory_manager')->name('inventory.dashboard');

    Route::get('/inventory/parts/{part}/photo', [PartController::class, 'photo'])
        ->middleware('role:mechanic|inventory_manager|admin')
        ->name('inventory.parts.photo');

    Route::post('/inventory/parts/{part}/photo', [PartController::class, 'updatePhoto'])
        ->middleware('role:inventory_manager|admin')
        ->name('inventory.parts.photo.update');

    Route::patch('/inventory/parts/{part}/preferred-supplier', [PartController::class, 'updatePreferredSupplier'])
        ->middleware('role:inventory_manager')
        ->name('inventory.parts.preferred-supplier.update');

    Route::post('/inventory/suppliers', [SupplierController::class, 'store'])
        ->middleware('role:inventory_manager')
        ->name('inventory.suppliers.store');

    Route::post('/inventory/supplier-quotes', [SupplierPartQuoteController::class, 'store'])
        ->middleware('role:inventory_manager')
        ->name('inventory.supplier-quotes.store');

    Route::patch('/inventory/requisitions/{requisition}', [RequisitionController::class, 'update'])
        ->middleware('role:inventory_manager')
        ->name('inventory.requisitions.update');

    Route::post('/inventory/purchase-orders', [PurchaseOrderController::class, 'store'])
        ->middleware('role:inventory_manager|admin')
        ->name('inventory.purchase-orders.store');

    Route::patch('/admin/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])
        ->middleware('role:admin')
        ->name('admin.purchase-orders.approve');

    Route::post('/inventory/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])
        ->middleware('role:inventory_manager')
        ->name('inventory.purchase-orders.receive');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';