<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Administrator & Workshop Manager — Operations, Bays & Roles
            </h2>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-gray-900 text-white">
                Layer 4: Administrator
            </span>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

        {{-- Executive Metrics --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Appointments</p>
                <p class="text-xl font-bold text-gray-900 mt-1">{{ $metrics['total_appointments'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Active Jobs</p>
                <p class="text-xl font-bold text-amber-600 mt-1">{{ $metrics['active_job_cards'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Completed Jobs</p>
                <p class="text-xl font-bold text-emerald-600 mt-1">{{ $metrics['completed_job_cards'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Stock Value</p>
                <p class="text-xl font-bold text-gray-900 mt-1">RM {{ number_format($metrics['inventory_valuation'], 0) }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Low Stock</p>
                <p class="text-xl font-bold text-rose-600 mt-1">{{ $metrics['low_stock_count'] }}</p>
            </div>
            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                <p class="text-[11px] uppercase text-gray-500">Pending POs</p>
                <p class="text-xl font-bold text-purple-600 mt-1">{{ $metrics['pending_pos'] }}</p>
            </div>
        </div>

        {{-- Assign Job Card from Appointment --}}
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Appointments & Job Card Assignment</h3>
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
                                <tr>
                                    <td class="py-2.5 px-3">{{ $appt->customer?->name }}</td>
                                    <td class="py-2.5 px-3 font-medium">{{ $appt->vehicle?->registration_number }}</td>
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
                <h3 class="text-base font-semibold text-gray-900 mb-4">User Accounts & Roles</h3>
                <div class="space-y-2.5">
                    @foreach ($users as $u)
                        @php $currentRole = $u->roles->first()?->name ?? 'customer'; @endphp
                        <form method="POST" action="{{ route('admin.users.role', $u) }}" class="flex items-center justify-between gap-2 p-3 rounded border border-gray-200 text-sm">
                            @csrf
                            @method('PATCH')
                            <div class="min-w-0">
                                <p class="font-medium text-gray-900 truncate">{{ $u->name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $u->email }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <select name="role" class="rounded border-gray-300 text-xs py-1">
                                    @foreach (['customer', 'technician', 'inventory_manager', 'admin'] as $r)
                                        <option value="{{ $r }}" @selected($currentRole === $r)>{{ $r }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-2.5 py-1 bg-gray-900 text-white rounded text-xs">Update</button>
                            </div>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>