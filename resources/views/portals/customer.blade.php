<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Customer Portal — Vehicles, Bookings & Service Log
        </h2>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('status'))
            <div class="p-4 bg-green-100 text-green-800 rounded-md">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-red-100 text-red-800 rounded-md">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Register Vehicle --}}
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="text-lg font-medium mb-4">Register Vehicle</h3>
                <form method="POST" action="{{ route('customer.vehicles.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium">Registration Number</label>
                        <input type="text" name="registration_number" value="{{ old('registration_number') }}" placeholder="e.g. VGH 4521" required class="mt-1 block w-full rounded border-gray-300">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium">Brand</label>
                            <input type="text" name="brand" value="{{ old('brand') }}" placeholder="e.g. Toyota" required class="mt-1 block w-full rounded border-gray-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Model</label>
                            <input type="text" name="model" value="{{ old('model') }}" placeholder="e.g. Vios" required class="mt-1 block w-full rounded border-gray-300">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium">Year</label>
                            <input type="number" name="year" value="{{ old('year', 2022) }}" required class="mt-1 block w-full rounded border-gray-300">
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Current Mileage (km)</label>
                            <input type="number" name="current_mileage" value="{{ old('current_mileage', 0) }}" required class="mt-1 block w-full rounded border-gray-300">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">VIN / Chassis (Optional)</label>
                        <input type="text" name="vin" value="{{ old('vin') }}" class="mt-1 block w-full rounded border-gray-300">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm">Save Vehicle</button>
                </form>
            </div>

            {{-- Book Service Slot --}}
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="text-lg font-medium mb-4">Book Service Appointment</h3>
                <form method="POST" action="{{ route('customer.appointments.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium">Select Vehicle</label>
                        <select name="vehicle_id" required class="mt-1 block w-full rounded border-gray-300">
                            <option value="">-- Choose your vehicle --</option>
                            @foreach ($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}" @selected(old('vehicle_id') == $vehicle->id)>
                                    {{ $vehicle->registration_number }} — {{ $vehicle->brand }} {{ $vehicle->model }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Preferred Service Bay</label>
                        <select name="service_bay_id" required class="mt-1 block w-full rounded border-gray-300">
                            <option value="">-- Choose a bay --</option>
                            @foreach ($bays as $bay)
                                <option value="{{ $bay->id }}" @selected(old('service_bay_id') == $bay->id)>
                                    {{ $bay->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Date & Time</label>
                        <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" required class="mt-1 block w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Service Type</label>
                        <input type="text" name="service_type" value="{{ old('service_type') }}" placeholder="e.g. Periodic Oil & Filter Service" required class="mt-1 block w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Notes (Optional)</label>
                        <textarea name="notes" rows="2" class="mt-1 block w-full rounded border-gray-300">{{ old('notes') }}</textarea>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm">Book Appointment</button>
                </form>
            </div>
        </div>

        {{-- Appointments List --}}
        <div class="bg-white p-6 shadow sm:rounded-lg">
            <h3 class="text-lg font-medium mb-4">My Appointments</h3>
            @if ($appointments->isEmpty())
                <p class="text-sm text-gray-500">No appointments booked yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 pr-4">Date & Time</th>
                                <th class="py-2 pr-4">Vehicle</th>
                                <th class="py-2 pr-4">Bay</th>
                                <th class="py-2 pr-4">Service</th>
                                <th class="py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($appointments as $appt)
                                <tr class="border-b">
                                    <td class="py-2 pr-4">{{ $appt->scheduled_at->format('d M Y, h:i A') }}</td>
                                    <td class="py-2 pr-4">{{ $appt->vehicle->registration_number }}</td>
                                    <td class="py-2 pr-4">{{ $appt->serviceBay?->name ?? 'Unassigned' }}</td>
                                    <td class="py-2 pr-4">{{ $appt->service_type }}</td>
                                    <td class="py-2 uppercase font-semibold">{{ $appt->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>