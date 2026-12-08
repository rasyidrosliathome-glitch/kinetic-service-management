<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Customer Portal — Vehicles, Appointments & Service Logbook
            </h2>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-blue-100 text-blue-800">
                Layer 1: Vehicle Owner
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
                <p class="font-semibold mb-1">Please fix the following issues:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $upcomingCount = $appointments->whereNotIn('status', ['cancelled', 'completed'])->count();
            $logCount = $vehicles->sum(fn ($v) => $v->serviceLogs->count());
        @endphp

        {{-- Summary Strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                <p class="text-xs uppercase tracking-wider text-gray-500">Registered Vehicles</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $vehicles->count() }}</p>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                <p class="text-xs uppercase tracking-wider text-gray-500">Active Appointments</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ $upcomingCount }}</p>
            </div>
            <div class="bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                <p class="text-xs uppercase tracking-wider text-gray-500">Service Log Entries</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $logCount }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Register Vehicle --}}
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-1">Register a Vehicle</h3>
                <p class="text-xs text-gray-500 mb-4">Add your vehicle details before scheduling a service bay slot.</p>

                <form method="POST" action="{{ route('customer.vehicles.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Registration Number</label>
                        <input type="text" name="registration_number" value="{{ old('registration_number') }}" placeholder="e.g. VGH 4521" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Brand</label>
                            <input type="text" name="brand" value="{{ old('brand') }}" placeholder="e.g. Toyota" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Model</label>
                            <input type="text" name="model" value="{{ old('model') }}" placeholder="e.g. Vios" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Year</label>
                            <input type="number" name="year" value="{{ old('year', 2022) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Current Mileage (km)</label>
                            <input type="number" name="current_mileage" value="{{ old('current_mileage', 0) }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">VIN / Chassis (Optional)</label>
                        <input type="text" name="vin" value="{{ old('vin') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>

                    <button type="submit" class="px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-md text-sm font-medium">
                        Save Vehicle
                    </button>
                </form>
            </div>

            {{-- Book Appointment --}}
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-1">Book Service Appointment</h3>
                <p class="text-xs text-gray-500 mb-4">Double-bookings on the same bay and slot are automatically blocked.</p>

                <form method="POST" action="{{ route('customer.appointments.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Vehicle</label>
                        <select name="vehicle_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">-- Select a vehicle --</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}" @selected(old('vehicle_id') == $vehicle->id)>
                                    {{ $vehicle->registration_number }} — {{ $vehicle->brand }} {{ $vehicle->model }} ({{ number_format($vehicle->current_mileage) }} km)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Service Bay</label>
                        <select name="service_bay_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">-- Select a bay --</option>
                            @foreach ($bays as $bay)
                                <option value="{{ $bay->id }}" @selected(old('service_bay_id') == $bay->id)>
                                    {{ $bay->name }} ({{ ucfirst($bay->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Date & Time</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Service Type</label>
                        <input type="text" name="service_type" value="{{ old('service_type') }}" placeholder="e.g. Periodic Oil & Filter Service" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes (Optional)</label>
                        <textarea name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">{{ old('notes') }}</textarea>
                    </div>

                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-sm font-medium">
                        Book Appointment
                    </button>
                </form>
            </div>
        </div>

        {{-- Appointments Table --}}
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <h3 class="text-base font-semibold text-gray-900 mb-4">My Appointments</h3>

            @if ($appointments->isEmpty())
                <p class="text-sm text-gray-500">No appointments booked yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left divide-y divide-gray-200">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                            <tr>
                                <th class="py-2.5 px-3">Date & Time</th>
                                <th class="py-2.5 px-3">Vehicle</th>
                                <th class="py-2.5 px-3">Bay</th>
                                <th class="py-2.5 px-3">Service</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Manage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($appointments as $appt)
                                @php
                                    $badge = match($appt->status) {
                                        'confirmed' => 'bg-blue-100 text-blue-800',
                                        'completed' => 'bg-emerald-100 text-emerald-800',
                                        'cancelled' => 'bg-rose-100 text-rose-800',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-3 px-3 whitespace-nowrap">{{ $appt->scheduled_at->format('d M Y, h:i A') }}</td>
                                    <td class="py-3 px-3 font-medium">{{ $appt->vehicle->registration_number }}</td>
                                    <td class="py-3 px-3">{{ $appt->serviceBay?->name ?? 'Unassigned' }}</td>
                                    <td class="py-3 px-3">{{ $appt->service_type }}</td>
                                    <td class="py-3 px-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase {{ $badge }}">
                                            {{ str_replace('_', ' ', $appt->status) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">
                                        @if (in_array($appt->status, ['pending', 'confirmed']))
                                            <div class="flex flex-wrap items-center gap-2">
                                                <form method="POST" action="{{ route('customer.appointments.update', $appt) }}" class="flex items-center gap-1">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="service_bay_id" class="rounded border-gray-300 text-xs py-1">
                                                        @foreach ($bays as $bay)
                                                            <option value="{{ $bay->id }}" @selected($bay->id === $appt->service_bay_id)>{{ $bay->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <input type="datetime-local" name="scheduled_at" value="{{ $appt->scheduled_at->format('Y-m-d\TH:i') }}" required class="rounded border-gray-300 text-xs py-1">
                                                    <button type="submit" class="px-2.5 py-1 bg-gray-800 text-white rounded text-xs">Reschedule</button>
                                                </form>

                                                <form method="POST" action="{{ route('customer.appointments.cancel', $appt) }}">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded text-xs">
                                                        Cancel
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">No actions</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Digital Service History Logbook --}}
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Digital Service History Logbook & Reminders</h3>

            @php $allLogs = $vehicles->flatMap(fn ($v) => $v->serviceLogs->map(fn ($l) => [$v, $l])); @endphp

            @if ($allLogs->isEmpty())
                <p class="text-sm text-gray-500">Completed services will appear here automatically once a job card is finished.</p>
            @else
                <div class="space-y-3">
                    @foreach ($allLogs as [$veh, $log])
                        @php
                            $dueSoon = ($log->next_service_due_mileage && ($log->next_service_due_mileage - $veh->current_mileage) <= 1000)
                                || ($log->next_service_due_date && now()->diffInDays(\Carbon\Carbon::parse($log->next_service_due_date), false) <= 30);
                        @endphp
                        <div class="p-4 rounded-lg border {{ $dueSoon ? 'border-amber-300 bg-amber-50/50' : 'border-gray-200 bg-gray-50/40' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="font-semibold text-gray-900">
                                    {{ $veh->registration_number }} — {{ $log->service_summary }}
                                </div>
                                <div class="text-xs text-gray-600">
                                    Serviced: {{ \Carbon\Carbon::parse($log->serviced_at)->format('d M Y') }} at {{ number_format($log->service_mileage) }} km
                                </div>
                            </div>
                            <p class="text-xs text-gray-700 mt-1.5">
                                <strong>Parts Used:</strong> {{ $log->parts_used_summary }}
                            </p>
                            @if ($log->technician_remarks)
                                <p class="text-xs text-gray-600 mt-1">
                                    <strong>Technician Remarks:</strong> {{ $log->technician_remarks }}
                                </p>
                            @endif
                            <p class="text-xs mt-2 {{ $dueSoon ? 'text-amber-800 font-semibold' : 'text-gray-600' }}">
                                Next Service Due:
                                {{ $log->next_service_due_date ? \Carbon\Carbon::parse($log->next_service_due_date)->format('d M Y') : 'N/A' }}
                                @if ($log->next_service_due_mileage)
                                    or {{ number_format($log->next_service_due_mileage) }} km
                                @endif
                                @if ($dueSoon)
                                    — Reminder: Upcoming or due soon!
                                @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>