<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Workshop Overview — Appointments, Repairs & Team
            </h2>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-gray-900 text-white">
                Administrator
            </span>
        </div>
    </x-slot>

    <div id="admin-overview" class="portal-page admin-page workspace-anchor py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <section class="portal-hero portal-hero--admin">
            <div class="portal-hero-copy">
                <span class="portal-hero-kicker">Workshop command centre</span>
                <h3>Everything moving, at a glance.</h3>
                <p>Review today’s operations, keep the bays flowing, and give your team what they need to do their best work.</p>
            </div>
            <div class="portal-hero-note">
                <span>Operations overview</span>
                <strong>{{ $metrics['active_job_cards'] }} jobs in motion</strong>
            </div>
            <span class="portal-hero-mark" aria-hidden="true">K</span>
        </section>

        <section id="admin-applications" class="workspace-anchor rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Staff applications</h3>
                    <p class="mt-1 text-xs text-gray-500">Review the applicant details and resume before creating an account.</p>
                </div>
                <span class="rounded-full bg-orange-50 px-3 py-1.5 text-sm font-bold tabular-nums text-orange-800">
                    {{ $staffApplications->count() }} pending
                </span>
            </div>

            @if ($staffApplications->isEmpty())
                <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">
                    No staff applications are waiting for review.
                </p>
            @else
                <div class="space-y-4">
                    @foreach ($staffApplications as $application)
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h4 class="font-semibold text-slate-900">{{ $application->name }}</h4>
                                    <p class="mt-1 text-sm text-slate-600">{{ $application->email }} · {{ $application->phone }}</p>
                                </div>
                                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">
                                    {{ $application->applied_role === 'mechanic' ? 'Mechanic' : 'Inventory Assistant' }}
                                </span>
                            </div>
                            <p class="mt-3 text-sm font-medium text-slate-700">
                                Date of birth: {{ $application->date_of_birth->format('d M Y') }}
                                <span class="mx-1 text-slate-300">·</span>
                                {{ $application->date_of_birth->age }} years old
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($application->documents as $index => $document)
                                    <a href="{{ route('admin.staff-applications.document', [$application, $index]) }}"
                                       class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                        Download {{ $document['name'] }}
                                    </a>
                                @endforeach
                            </div>
                            <div class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
                                <input form="approve-application-{{ $application->id }}" name="decision_notes" maxlength="1000"
                                       placeholder="Optional decision note" aria-label="Optional decision note for {{ $application->name }}"
                                       class="w-full rounded-lg border-slate-200 text-sm">
                                <form id="approve-application-{{ $application->id }}" method="POST" action="{{ route('admin.staff-applications.approve', $application) }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                        Approve &amp; create account
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.staff-applications.reject', $application) }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Executive Metrics --}}
        <div class="dashboard-metrics-grid grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
            <div class="portal-stat portal-stat--blue bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Appointments</p>
                <p class="portal-stat-value text-blue-700">{{ $metrics['total_appointments'] }}</p>
                <p class="portal-stat-hint">All customer bookings</p>
            </div>
            <div class="portal-stat portal-stat--orange bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Active Jobs</p>
                <p class="portal-stat-value text-amber-700">{{ $metrics['active_job_cards'] }}</p>
                <p class="portal-stat-hint">Open repair work</p>
            </div>
            <div class="portal-stat portal-stat--teal bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Completed Jobs</p>
                <p class="portal-stat-value text-emerald-700">{{ $metrics['completed_job_cards'] }}</p>
                <p class="portal-stat-hint">Finished service jobs</p>
            </div>
            <div class="portal-stat portal-stat--blue bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Stock Value</p>
                <p class="portal-stat-value text-slate-900">RM {{ number_format($metrics['inventory_valuation'], 0) }}</p>
                <p class="portal-stat-hint">On-hand parts valuation</p>
            </div>
            <div class="portal-stat portal-stat--rose bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Low Stock</p>
                <p class="portal-stat-value text-rose-700">{{ $metrics['low_stock_count'] }}</p>
                <p class="portal-stat-hint">Items at reorder point</p>
            </div>
            <div class="portal-stat portal-stat--purple bg-white rounded-lg shadow-sm border border-gray-100">
                <p class="portal-stat-label">Pending POs</p>
                <p class="portal-stat-value text-purple-700">{{ $metrics['pending_pos'] }}</p>
                <p class="portal-stat-hint">Awaiting admin approval</p>
            </div>
        </div>

        <section id="admin-purchase-approvals" class="workspace-anchor rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Purchase Order Approvals</h3>
                    <p class="mt-1 text-xs text-gray-500">Review supplier quotes and costs before authorizing an order.</p>
                </div>
                <span class="rounded-full bg-purple-50 px-3 py-1.5 text-sm font-bold tabular-nums text-purple-800">
                    {{ $pendingPurchaseOrders->count() }} pending
                </span>
            </div>

            @if ($pendingPurchaseOrders->isEmpty())
                <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">
                    No purchase orders are waiting for approval.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5">Order</th>
                                <th class="px-3 py-2.5">Supplier</th>
                                <th class="px-3 py-2.5">Part &amp; Quantity</th>
                                <th class="px-3 py-2.5">Quoted Price</th>
                                <th class="px-3 py-2.5">Expected Delivery</th>
                                <th class="px-3 py-2.5">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($pendingPurchaseOrders as $purchaseOrder)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-xs font-semibold">{{ $purchaseOrder->po_number }}</td>
                                    <td class="px-3 py-3">{{ $purchaseOrder->supplier?->name ?? 'Unknown supplier' }}</td>
                                    <td class="px-3 py-3">
                                        {{ $purchaseOrder->part?->name ?? 'Unknown part' }}
                                        <span class="text-xs text-slate-500">×{{ $purchaseOrder->quantity_ordered }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3">
                                        RM {{ number_format($purchaseOrder->quoted_unit_price ?? 0, 2) }}/unit
                                        <span class="block text-xs text-slate-500">RM {{ number_format($purchaseOrder->total_cost, 2) }} total</span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-xs">
                                        {{ $purchaseOrder->expected_delivery_at?->format('d M Y') ?? 'Not specified' }}
                                    </td>
                                    <td class="px-3 py-3">
                                        <form method="POST" action="{{ route('admin.purchase-orders.approve', $purchaseOrder) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                                Approve order
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section id="admin-cash-confirmations" class="workspace-anchor rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Cash payment confirmations</h3>
                    <p class="mt-1 text-xs text-gray-500">Confirm cash received at the workshop before issuing a customer receipt.</p>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1.5 text-sm font-bold tabular-nums text-amber-800">
                    {{ $pendingCashPayments->count() }} awaiting confirmation
                </span>
            </div>

            @if ($pendingCashPayments->isEmpty())
                <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">
                    No cash payments are waiting for confirmation.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5">Receipt</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Vehicle / Service</th>
                                <th class="px-3 py-2.5">Amount</th>
                                <th class="px-3 py-2.5">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($pendingCashPayments as $payment)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-xs font-semibold">{{ $payment->receipt_number }}</td>
                                    <td class="px-3 py-3">{{ $payment->customer->name }}</td>
                                    <td class="px-3 py-3">
                                        {{ $payment->jobCard->vehicle->registration_number }}
                                        <span class="block text-xs text-slate-500">{{ $payment->jobCard->appointment?->service_type }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 font-semibold">RM {{ number_format((float) $payment->amount, 2) }}</td>
                                    <td class="px-3 py-3">
                                        <form method="POST" action="{{ route('admin.payments.confirm-cash', $payment) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                                Confirm cash received
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section id="admin-recent-payments" class="workspace-anchor rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4">
                <h3 class="text-base font-semibold text-gray-900">Recent payments</h3>
                <p class="mt-1 text-xs text-gray-500">See confirmed payment methods, channels, amounts, and receipt references.</p>
            </div>
            @if ($recentPayments->isEmpty())
                <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">
                    No completed payments yet.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5">Receipt</th>
                                <th class="px-3 py-2.5">Customer</th>
                                <th class="px-3 py-2.5">Vehicle</th>
                                <th class="px-3 py-2.5">Paid using</th>
                                <th class="px-3 py-2.5">Amount</th>
                                <th class="px-3 py-2.5">Paid at</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentPayments as $payment)
                                <tr>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-xs font-semibold">{{ $payment->receipt_number }}</td>
                                    <td class="px-3 py-3">{{ $payment->customer?->name ?? 'Unknown customer' }}</td>
                                    <td class="px-3 py-3">{{ $payment->jobCard?->vehicle?->registration_number ?? '—' }}</td>
                                    <td class="px-3 py-3">{{ $payment->method_label }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 font-semibold">RM {{ number_format((float) $payment->amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">{{ $payment->paid_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Assign Job Card from Appointment --}}
        <div id="admin-appointments" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Appointments & Job Card Assignment</h3>
            <div x-data="{ appointmentSearch: '', appointmentStatus: 'all' }">
            <div class="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                <input type="search" x-model="appointmentSearch" placeholder="Search customer, vehicle, job or service"
                       aria-label="Search appointments">
                <select x-model="appointmentStatus" aria-label="Filter appointments by status">
                    <option value="all">All statuses</option>
                    @foreach (['pending', 'confirmed', 'in_service', 'completed', 'cancelled'] as $status)
                        <option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
            </div>
            @if ($appointments->isEmpty())
                <p class="text-sm text-gray-500">No customer appointments yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left divide-y divide-gray-200">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="py-2.5 px-3">Customer</th>
                                <th class="py-2.5 px-3">Vehicle</th>
                                <th class="py-2.5 px-3">Scheduled</th>
                                <th class="py-2.5 px-3">Service</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Job Card / Assign</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($appointments as $appt)
                                <tr x-show="@js(strtolower(($appt->customer?->name ?? '').' '.($appt->vehicle?->registration_number ?? '').' '.$appt->service_type.' '.($appt->jobCard?->job_number ?? ''))).includes(appointmentSearch.trim().toLowerCase()) && (appointmentStatus === 'all' || appointmentStatus === @js($appt->status))">
                                    <td class="py-2.5 px-3">{{ $appt->customer?->name }}</td>
                                    <td class="py-2.5 px-3 font-medium">
                                        <div class="flex items-center gap-2">
                                            @if ($appt->vehicle?->photo_path)
                                                <img src="{{ route('vehicles.photo', $appt->vehicle) }}" alt="Photo of {{ $appt->vehicle->brand }} {{ $appt->vehicle->model }}"
                                                     class="h-10 w-14 rounded-md bg-slate-100 object-cover">
                                            @endif
                                            <span>{{ $appt->vehicle?->registration_number }}</span>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">{{ $appt->scheduled_at->format('d M Y, h:i A') }}</td>
                                    <td class="py-2.5 px-3">{{ $appt->service_type }}</td>
                                    <td class="py-2.5 px-3 uppercase text-xs font-semibold">{{ $appt->status }}</td>
                                    <td class="py-2.5 px-3">
                                        @if ($appt->jobCard)
                                            <span class="text-xs font-mono bg-gray-100 px-2 py-1 rounded">
                                                {{ $appt->jobCard->job_number }} ({{ $appt->jobCard->status }})
                                            </span>
                                        @elseif ($appt->status !== 'cancelled')
                                            <form method="POST" action="{{ route('workshop.job-cards.store') }}" class="flex items-center gap-1.5">
                                                @csrf
                                                <input type="hidden" name="appointment_id" value="{{ $appt->id }}">
                                                <select name="mechanic_id" required class="rounded border-gray-300 text-xs py-1">
                                                    <option value="">-- Mechanic --</option>
                                                    @foreach ($mechanics as $mechanic)
                                                        <option value="{{ $mechanic->id }}">{{ $mechanic->name }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="px-2.5 py-1 bg-blue-600 text-white rounded text-xs">
                                                    Assign
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-gray-400">Cancelled</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            </div>
        </div>

        {{-- Bays & User Roles --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div id="admin-service-bays" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-4">Service Bays</h3>
                <div class="space-y-2.5">
                    @foreach ($bays as $bay)
                        <form method="POST" action="{{ route('admin.bays.update', $bay) }}" class="flex items-center justify-between gap-2 p-3 rounded border border-gray-200 text-sm">
                            @csrf
                            @method('PATCH')
                            <div>
                                <p class="font-medium text-gray-900">{{ $bay->name }}</p>
                                <p class="text-xs text-gray-500 capitalize">{{ $bay->bay_type }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <select name="status" class="rounded border-gray-300 text-xs py-1">
                                    @foreach (['available', 'occupied', 'maintenance'] as $bStatus)
                                        <option value="{{ $bStatus }}" @selected($bay->status === $bStatus)>{{ ucfirst($bStatus) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-2.5 py-1 bg-gray-900 text-white rounded text-xs">Save</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </div>

            <div id="admin-user-accounts" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div x-data="{ userSearch: '', roleFilter: 'all' }">
                <h3 class="text-base font-semibold text-gray-900 mb-1">User Accounts &amp; Roles</h3>
                <p class="mb-4 text-xs text-gray-500">Search team and customer accounts, or narrow by role.</p>
                <div class="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                    <input type="search" x-model="userSearch" placeholder="Search name or email" aria-label="Search users">
                    <select x-model="roleFilter" aria-label="Filter users by role">
                        <option value="all">All roles</option>
                        @foreach (['customer', 'mechanic', 'inventory_manager', 'admin'] as $roleOption)
                            <option value="{{ $roleOption }}">{{ $roleOption === 'inventory_manager' ? 'Inventory Assistant' : ucfirst($roleOption) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-2.5">
                    @foreach ($users as $u)
                        @php $currentRole = $u->hasRole('customer') ? 'customer' : ($u->roles->first()?->name ?? 'customer'); @endphp
                        <div x-data x-show="@js(strtolower($u->name.' '.$u->email)).includes(userSearch.trim().toLowerCase()) && (roleFilter === 'all' || roleFilter === @js($currentRole))">
                            <div class="account-row flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 text-sm">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900 truncate">{{ $u->name }}</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $u->email }}</p>
                                </div>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    @if ($currentRole === 'customer')
                                        <span class="rounded-full bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800">Customer role is fixed</span>
                                    @else
                                        <form method="POST" action="{{ route('admin.users.role', $u) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="role" aria-label="Role for {{ $u->name }}" class="rounded border-gray-300 text-xs py-1">
                                                @foreach (['mechanic', 'inventory_manager', 'admin'] as $r)
                                                    <option value="{{ $r }}" @selected($currentRole === $r)>{{ $r === 'inventory_manager' ? 'Inventory Assistant' : ucfirst($r) }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2.5 py-1 bg-gray-900 text-white rounded text-xs">Update</button>
                                        </form>
                                    @endif

                                    @if ($u->id === auth()->id())
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wide text-slate-500">You</span>
                                    @else
                                        <button type="button"
                                                x-on:click="$dispatch('open-modal', 'delete-user-{{ $u->id }}')"
                                                aria-label="Delete account for {{ $u->name }}"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:border-rose-300 hover:bg-rose-100">
                                            Delete
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($u->id !== auth()->id())
                                <x-modal :name="'delete-user-'.$u->id" maxWidth="md" focusable>
                                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}">
                                        @csrf
                                        @method('DELETE')

                                        <div class="p-6">
                                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-rose-100 text-rose-700">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M4 7h16m-10 4v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                                </svg>
                                            </span>
                                            <h2 class="mt-4 text-lg font-semibold text-slate-900">Delete {{ $u->name }}'s account?</h2>
                                            <p class="mt-2 text-sm leading-6 text-slate-600">
                                                This permanently deletes the account. Related records such as customer vehicles and appointments, or purchase orders created by this user, may also be removed. This cannot be undone.
                                            </p>
                                        </div>

                                        <div class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
                                            <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                                            <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-rose-600/20 transition hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                                                Delete account
                                            </button>
                                        </div>
                                    </form>
                                </x-modal>
                            @endif
                        </div>
                    @endforeach
                </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>