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

    <div class="portal-page admin-page py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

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

        {{-- Executive Metrics --}}
        <div class="portal-stat-grid grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="portal-stat portal-stat--blue bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Appointments</p>
                <p class="text-xl font-bold text-gray-900 mt-1">{{ $metrics['total_appointments'] }}</p>
            </div>
            <div class="portal-stat portal-stat--orange bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Active Jobs</p>
                <p class="text-xl font-bold text-amber-600 mt-1">{{ $metrics['active_job_cards'] }}</p>
            </div>
            <div class="portal-stat portal-stat--teal bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Completed Jobs</p>
                <p class="text-xl font-bold text-emerald-600 mt-1">{{ $metrics['completed_job_cards'] }}</p>
            </div>
            <div class="portal-stat portal-stat--blue bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Stock Value</p>
                <p class="text-xl font-bold text-gray-900 mt-1">RM {{ number_format($metrics['inventory_valuation'], 0) }}</p>
            </div>
            <div class="portal-stat portal-stat--rose bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Low Stock</p>
                <p class="text-xl font-bold text-rose-600 mt-1">{{ $metrics['low_stock_count'] }}</p>
            </div>
            <div class="portal-stat portal-stat--purple bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Pending POs</p>
                <p class="text-xl font-bold text-purple-600 mt-1">{{ $metrics['pending_pos'] }}</p>
            </div>
        </div>

        <section class="rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Purchase Order Approvals</h3>
                    <p class="mt-1 text-xs text-gray-500">Review supplier quotes and costs before authorizing an order.</p>
                </div>
                <span class="rounded-full bg-purple-50 px-3 py-1 text-xs font-semibold text-purple-800">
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

        <section class="rounded-lg border border-gray-100 bg-white p-6 shadow-sm">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Cash payment confirmations</h3>
                    <p class="mt-1 text-xs text-gray-500">Confirm cash received at the workshop before issuing a customer receipt.</p>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">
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

        {{-- Assign Job Card from Appointment --}}
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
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
                                                <select name="technician_id" required class="rounded border-gray-300 text-xs py-1">
                                                    <option value="">-- Technician --</option>
                                                    @foreach ($technicians as $tech)
                                                        <option value="{{ $tech->id }}">{{ $tech->name }}</option>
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
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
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

            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <div x-data="{ userSearch: '', roleFilter: 'all' }">
                <h3 class="text-base font-semibold text-gray-900 mb-1">User Accounts &amp; Roles</h3>
                <p class="mb-4 text-xs text-gray-500">Search team and customer accounts, or narrow by role.</p>
                <div class="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                    <input type="search" x-model="userSearch" placeholder="Search name or email" aria-label="Search users">
                    <select x-model="roleFilter" aria-label="Filter users by role">
                        <option value="all">All roles</option>
                        @foreach (['customer', 'technician', 'inventory_manager', 'admin'] as $roleOption)
                            <option value="{{ $roleOption }}">{{ ucwords(str_replace('_', ' ', $roleOption)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="space-y-2.5">
                    @foreach ($users as $u)
                        @php $currentRole = $u->roles->first()?->name ?? 'customer'; @endphp
                        <div x-data x-show="@js(strtolower($u->name.' '.$u->email)).includes(userSearch.trim().toLowerCase()) && (roleFilter === 'all' || roleFilter === @js($currentRole))">
                            <div class="account-row flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 p-3 text-sm">
                                <div class="min-w-0">
                                    <p class="font-medium text-gray-900 truncate">{{ $u->name }}</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $u->email }}</p>
                                </div>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <form method="POST" action="{{ route('admin.users.role', $u) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" aria-label="Role for {{ $u->name }}" class="rounded border-gray-300 text-xs py-1">
                                            @foreach (['customer', 'technician', 'inventory_manager', 'admin'] as $r)
                                                <option value="{{ $r }}" @selected($currentRole === $r)>{{ $r }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 bg-gray-900 text-white rounded text-xs">Update</button>
                                    </form>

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