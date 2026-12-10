<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                My Vehicles, Bookings & Service Progress
            </h2>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-blue-100 text-blue-800">
                Customer Portal
            </span>
        </div>
    </x-slot>

    <div id="customer-overview" class="portal-page customer-page workspace-anchor py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @php
            $upcomingCount = $appointments->whereNotIn('status', ['cancelled', 'completed'])->count();
            $activeRepairs = $appointments->filter(fn ($appointment) => $appointment->jobCard
                && in_array($appointment->jobCard->status, ['pending', 'in_progress', 'quality_check'], true))->values();
            $activeRepairCount = $activeRepairs->count();
            $logCount = $vehicles->sum(fn ($v) => $v->serviceLogs->count());
        @endphp

        <section class="portal-hero portal-hero--customer">
            <div class="portal-hero-copy">
                <span class="portal-hero-kicker">Your workshop, made simple</span>
                <h3>Good to see you, {{ auth()->user()->name }}.</h3>
                <p>Keep your vehicles in top shape. Book a visit, follow a repair, or check your service history in one place.</p>
            </div>
            <div class="portal-hero-note">
                <span>Need a hand?</span>
                <strong>Your service team is ready.</strong>
            </div>
            <span class="portal-hero-mark" aria-hidden="true">K</span>
        </section>

        <div class="portal-stat-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="portal-stat portal-stat--orange bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                <p class="text-xs uppercase tracking-wider text-gray-500">Registered Vehicles</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $vehicles->count() }}</p>
            </div>
            <div class="portal-stat portal-stat--blue bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                <p class="text-xs uppercase tracking-wider text-gray-500">Active Appointments</p>
                <p class="text-2xl font-bold text-blue-600 mt-1">{{ $upcomingCount }}</p>
            </div>
            <div class="portal-stat portal-stat--orange bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                <p class="text-xs uppercase tracking-wider text-gray-500">Active Repairs</p>
                <p class="text-2xl font-bold text-orange-600 mt-1">{{ $activeRepairCount }}</p>
            </div>
            <div class="portal-stat portal-stat--teal bg-white p-5 rounded-lg shadow-sm border border-gray-100">
                <p class="text-xs uppercase tracking-wider text-gray-500">Service Log Entries</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $logCount }}</p>
            </div>
        </div>

        <section id="customer-vehicles" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <div class="flex flex-wrap items-end justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">My Vehicles</h3>
                    <p class="mt-1 text-xs text-gray-500">Keep your vehicle details current for your service team.</p>
                </div>
            </div>
            <div x-data="{ vehicleSearch: '' }">
            <input type="search" x-model="vehicleSearch" placeholder="Search registration, make or model"
                   aria-label="Search your vehicles" class="mb-4 w-full sm:max-w-md">

            @if ($vehicles->isEmpty())
                <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">
                    Your registered vehicles will appear here.
                </p>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($vehicles as $vehicle)
                        <article x-show="@js(strtolower($vehicle->registration_number.' '.$vehicle->brand.' '.$vehicle->model)).includes(vehicleSearch.trim().toLowerCase())"
                                 class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-orange-200 hover:shadow-md sm:grid-cols-[11rem_minmax(0,1fr)]">
                            @if ($vehicle->photo_path)
                                <x-image-lightbox :src="route('vehicles.photo', $vehicle)"
                                                  :alt="'Photo of '.$vehicle->brand.' '.$vehicle->model"
                                                  :caption="$vehicle->brand.' '.$vehicle->model.' · '.$vehicle->registration_number">
                                    <img src="{{ route('vehicles.photo', $vehicle) }}" alt=""
                                         class="h-40 w-full rounded-xl bg-slate-100 object-cover sm:h-full sm:min-h-40">
                                </x-image-lightbox>
                            @else
                                <div class="flex h-40 w-full items-center justify-center rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 text-slate-400 sm:min-h-40" aria-label="No vehicle photo uploaded">
                                    <svg class="h-10 w-10" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m3 13 1.5-4.5A2 2 0 0 1 6.4 7h11.2a2 2 0 0 1 1.9 1.5L21 13m-18 0h18m-18 0v4a1 1 0 0 0 1 1h2m15-5v4a1 1 0 0 1-1 1h-2M7 18h10m-9-7h8" />
                                        <circle cx="7" cy="15" r="1" fill="currentColor" />
                                        <circle cx="17" cy="15" r="1" fill="currentColor" />
                                    </svg>
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h4 class="text-lg font-bold tracking-tight text-slate-900">{{ $vehicle->brand }} {{ $vehicle->model }}</h4>
                                        <p class="mt-1 text-sm text-slate-500">{{ $vehicle->year }} model</p>
                                    </div>
                                    <span class="rounded-lg border border-orange-200 bg-orange-50 px-3 py-1.5 font-mono text-sm font-bold tracking-wide text-orange-900">
                                        {{ $vehicle->registration_number }}
                                    </span>
                                </div>
                                <p class="mt-3 inline-flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700">
                                    <svg class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 13h18l-2-5H5l-2 5Zm0 0v5h3m15-5v5h-3M6 18h12M7 16h.01M17 16h.01" /></svg>
                                    {{ number_format($vehicle->current_mileage) }} km
                                </p>
                                <form method="POST" action="{{ route('customer.vehicles.mileage.update', $vehicle) }}" class="mt-3">
                                    @csrf
                                    @method('PATCH')
                                    <label for="current-mileage-{{ $vehicle->id }}" class="mb-1 block text-xs font-medium text-slate-600">
                                        Update mileage to keep service reminders accurate
                                    </label>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input id="current-mileage-{{ $vehicle->id }}" type="number" name="current_mileage"
                                               min="{{ $vehicle->current_mileage }}" required
                                               aria-label="New mileage in kilometres for {{ $vehicle->registration_number }}"
                                               class="w-32 rounded-lg border-slate-200 px-3 py-2 text-sm"
                                               placeholder="New km reading">
                                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-700">
                                            Update mileage
                                        </button>
                                    </div>
                                </form>
                                <form method="POST" action="{{ route('customer.vehicles.photo.update', $vehicle) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                                           aria-label="Choose a photo for {{ $vehicle->registration_number }}"
                                           class="min-w-0 max-w-full text-xs text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-slate-100 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                                    <span class="text-[11px] text-slate-400">JPG, PNG, WebP · 5 MB max</span>
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-700">
                                        {{ $vehicle->photo_path ? 'Replace photo' : 'Upload photo' }}
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Register Vehicle --}}
            <div id="customer-register-vehicle" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-900 mb-1">Register a Vehicle</h3>
                <p class="text-xs text-gray-500 mb-4">Add your vehicle details before scheduling a service bay slot.</p>

                <form method="POST" action="{{ route('customer.vehicles.store') }}" enctype="multipart/form-data" class="space-y-4">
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

                    <div>
                        <label for="vehicle-photo" class="block text-sm font-medium text-gray-700">Vehicle photo (optional)</label>
                        <input id="vehicle-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-orange-700 hover:file:bg-orange-100">
                        <p class="mt-1 text-xs text-slate-500">JPG, PNG, or WebP. Maximum file size: 5 MB.</p>
                    </div>

                    <button type="submit" class="px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-md text-sm font-medium">
                        Save Vehicle
                    </button>
                </form>
            </div>

            {{-- Book Appointment --}}
            <div id="customer-book-service" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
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

        <section id="customer-repairs" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <div class="mb-4">
                <h3 class="text-base font-semibold text-gray-900">Repair Progress</h3>
                <p class="mt-1 text-xs text-gray-500">Follow each job card as your service team updates its progress.</p>
            </div>

            @if ($activeRepairs->isEmpty())
                <p class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">
                    No active repairs yet. Once the service team assigns a job card, its progress will appear here.
                </p>
            @else
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($activeRepairs as $repair)
                        @php
                            $repairStep = match ($repair->jobCard->status) {
                                'in_progress' => 1,
                                'quality_check' => 2,
                                default => 0,
                            };
                            $repairLabel = match ($repair->jobCard->status) {
                                'in_progress' => 'Repair in progress',
                                'quality_check' => 'Quality check',
                                default => 'Waiting to start',
                            };
                            $repairBadge = match ($repair->jobCard->status) {
                                'in_progress' => 'bg-amber-100 text-amber-800',
                                'quality_check' => 'bg-indigo-100 text-indigo-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <article class="customer-repair-card">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h4 class="truncate text-sm font-semibold text-slate-900">{{ $repair->vehicle->brand }} {{ $repair->vehicle->model }}</h4>
                                    <p class="mt-1 text-xs text-slate-500">{{ $repair->vehicle->registration_number }} · {{ $repair->service_type }}</p>
                                </div>
                                <span class="customer-repair-state {{ $repairBadge }}">{{ $repairLabel }}</span>
                            </div>
                            <div class="mt-5 flex items-center justify-between gap-3 text-xs">
                                <span class="font-mono font-semibold text-slate-600">{{ $repair->jobCard->job_number }}</span>
                                <span class="text-slate-500">{{ $repairStep }} of 3 stages complete</span>
                            </div>
                            <div class="customer-repair-meter" role="progressbar"
                                 aria-label="Repair progress for {{ $repair->vehicle->registration_number }}"
                                 aria-valuemin="0" aria-valuemax="3" aria-valuenow="{{ $repairStep }}"
                                 aria-valuetext="{{ $repairLabel }}">
                                <span style="width: {{ $repairStep / 3 * 100 }}%"></span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section id="customer-payments" class="workspace-anchor rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5">
                <h3 class="text-base font-semibold text-slate-900">Service bills &amp; receipts</h3>
                <p class="mt-1 text-xs leading-5 text-slate-500">
                    Completed services include labor at RM {{ number_format((float) config('workshop.labor_rate_per_hour', 80), 2) }}/hour and only parts recorded as used.
                    Card and online checkout are demo-only and will not charge you.
                </p>
            </div>

            @if ($completedJobs->isEmpty())
                <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">
                    A bill will appear here after your service is completed.
                </p>
            @else
                <div class="space-y-4">
                    @foreach ($completedJobs as $job)
                        @php
                            $payment = $job->payment;
                            $billLines = $invoiceLines[$job->id] ?? [];
                            $billTotal = collect($billLines)->sum('line_total');
                        @endphp
                        <article class="overflow-hidden rounded-xl border border-slate-200">
                            <div class="flex flex-wrap items-start justify-between gap-3 bg-slate-50 px-4 py-3">
                                <div>
                                    <h4 class="font-semibold text-slate-900">{{ $job->vehicle->brand }} {{ $job->vehicle->model }}</h4>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $job->vehicle->registration_number }} · {{ $job->appointment?->service_type ?? 'Workshop service' }}
                                        · Job {{ $job->job_number }}
                                    </p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $payment?->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($payment ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-700') }}">
                                    {{ $payment?->status === 'paid' ? 'Paid' : ($payment ? 'Cash awaiting confirmation' : 'Payment due') }}
                                </span>
                            </div>

                            @if ($billLines !== [])
                                <div class="overflow-x-auto px-4 pt-3">
                                    <table class="min-w-full text-left text-xs">
                                        <thead class="text-[10px] uppercase tracking-wider text-slate-500">
                                            <tr>
                                                <th class="py-2 pr-3">Service / item used</th>
                                                <th class="py-2 px-3 text-right">Qty / hrs</th>
                                                <th class="py-2 px-3 text-right">Unit price</th>
                                                <th class="py-2 pl-3 text-right">Amount</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($billLines as $line)
                                                <tr>
                                                    <td class="py-2 pr-3 font-medium text-slate-700">{{ $line['description'] }}</td>
                                                    <td class="py-2 px-3 text-right">{{ number_format((float) $line['quantity'], 2) }}</td>
                                                    <td class="py-2 px-3 text-right">RM {{ number_format((float) $line['unit_price'], 2) }}</td>
                                                    <td class="py-2 pl-3 text-right font-semibold">RM {{ number_format((float) $line['line_total'], 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td colspan="3" class="py-3 text-right font-semibold text-slate-800">Total</td>
                                                <td class="py-3 pl-3 text-right text-sm font-bold text-slate-900">RM {{ number_format($billTotal, 2) }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            @else
                                <p class="px-4 py-4 text-sm text-slate-500">This service has no billable labor or fulfilled parts.</p>
                            @endif

                            <div class="border-t border-slate-100 px-4 py-4">
                                @if ($payment?->status === 'paid')
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <p class="text-xs text-slate-500">Paid by {{ $payment->method_label }} · {{ $payment->paid_at?->format('d M Y, h:i A') }}</p>
                                        <a href="{{ route('customer.payments.receipt', $payment) }}"
                                           class="inline-flex items-center rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-700">
                                            Download receipt
                                        </a>
                                    </div>
                                @elseif ($billLines !== [])
                                    @if ($payment)
                                        <p class="mb-3 text-xs text-amber-800">
                                            Cash payment recorded. Staff confirmation is required before a receipt is issued. You may select another method below.
                                        </p>
                                    @endif

                                    <form method="POST" action="{{ route('customer.payments.store', $job) }}"
                                          x-data="{ method: @js(old('method', $payment?->method ?? 'card')), cardChannel: 'debit', bankChannel: 'maybank2u', review: false }"
                                          class="space-y-3">
                                        @csrf
                                        <div x-show="!review" class="space-y-3">
                                            <p class="text-xs font-semibold text-slate-700">Choose a payment method</p>
                                            <div class="grid gap-2 sm:grid-cols-3">
                                                @foreach (['cash' => 'Cash at workshop', 'card' => 'Debit / credit card', 'online' => 'Bank transfer'] as $methodValue => $methodLabel)
                                                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2.5 text-xs font-medium text-slate-700 transition hover:border-orange-300 hover:bg-orange-50/50">
                                                        <input type="radio" name="method" value="{{ $methodValue }}" x-model="method" required>
                                                        {{ $methodLabel }}
                                                    </label>
                                                @endforeach
                                            </div>

                                            <div x-show="method === 'card'" x-cloak>
                                                <label class="mb-1 block text-xs font-medium text-slate-600" for="card-channel-{{ $job->id }}">Card type</label>
                                                <select id="card-channel-{{ $job->id }}" name="channel" x-model="cardChannel"
                                                        x-bind:required="method === 'card'" x-bind:disabled="method !== 'card'"
                                                        class="w-full sm:max-w-xs">
                                                    <option value="debit">Debit card (demo)</option>
                                                    <option value="credit">Credit card (demo)</option>
                                                </select>
                                                <p class="mt-1 text-[11px] text-slate-500">No card number or security code is collected.</p>
                                            </div>

                                            <div x-show="method === 'online'" x-cloak>
                                                <label class="mb-1 block text-xs font-medium text-slate-600" for="bank-channel-{{ $job->id }}">Bank</label>
                                                <select id="bank-channel-{{ $job->id }}" name="channel" x-model="bankChannel"
                                                        x-bind:required="method === 'online'" x-bind:disabled="method !== 'online'"
                                                        class="w-full sm:max-w-xs">
                                                    <option value="maybank2u">Maybank2u</option>
                                                    <option value="rhb">RHB Now</option>
                                                    <option value="cimb_clicks">CIMB Clicks</option>
                                                    <option value="bank_islam">Bank Islam</option>
                                                    <option value="public_bank">Public Bank</option>
                                                    <option value="hong_leong">Hong Leong Connect</option>
                                                    <option value="ambank">AmOnline</option>
                                                    <option value="bank_rakyat">iRakyat</option>
                                                </select>
                                                <p class="mt-1 text-[11px] text-amber-700">Demo only: this does not connect to your bank or transfer money.</p>
                                            </div>

                                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                                <p class="text-xs text-slate-500">Cash stays pending until staff confirms it. Card and bank choices are simulated.</p>
                                                <button type="button" @click="review = true" class="rounded-lg bg-orange-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-orange-700">
                                                    Review payment
                                                </button>
                                            </div>
                                        </div>

                                        <div x-show="review" x-cloak class="rounded-xl border border-orange-200 bg-orange-50/70 p-4">
                                            <p class="text-xs font-bold uppercase tracking-wide text-orange-800">Review your payment</p>
                                            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                                                <div>
                                                    <p class="text-sm font-semibold text-slate-900" x-text="method === 'cash' ? 'Cash at workshop' : method === 'card' ? 'Simulated ' + cardChannel + ' card' : 'Simulated bank transfer via ' + bankChannel.split('_').join(' ')"></p>
                                                    <p class="mt-1 text-xs text-slate-600" x-text="method === 'cash' ? 'Staff confirmation is required before payment is marked paid.' : 'Demo checkout only. No real funds will be charged.'"></p>
                                                </div>
                                                <p class="text-lg font-bold text-slate-950">RM {{ number_format($billTotal, 2) }}</p>
                                            </div>
                                            <div class="mt-4 flex flex-wrap justify-end gap-2">
                                                <button type="button" @click="review = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                    Edit payment
                                                </button>
                                                <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-orange-700">
                                                    <span x-text="method === 'cash' ? 'Record cash payment' : 'Complete demo payment'"></span>
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Appointments Table --}}
        <div id="customer-appointments" class="workspace-anchor bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">My Appointments</h3>
                    <p class="mt-1 text-xs text-gray-500">Search or filter your bookings by status.</p>
                </div>
            </div>
            <div x-data="{ appointmentSearch: '', appointmentStatus: 'all' }">
            <div class="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                <input type="search" x-model="appointmentSearch" placeholder="Search vehicle, bay or service"
                       aria-label="Search your appointments">
                <select x-model="appointmentStatus" aria-label="Filter appointments by status">
                    <option value="all">All statuses</option>
                    @foreach (['pending', 'confirmed', 'in_service', 'completed', 'cancelled'] as $status)
                        <option value="{{ $status }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
            </div>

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
                                <tr x-show="@js(strtolower($appt->vehicle->registration_number.' '.($appt->serviceBay?->name ?? '').' '.$appt->service_type)).includes(appointmentSearch.trim().toLowerCase()) && (appointmentStatus === 'all' || appointmentStatus === @js($appt->status))">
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

                                                <form method="POST" action="{{ route('customer.appointments.cancel', $appt) }}"
                                                      onsubmit="return confirm('Cancel this appointment?');">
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
        </div>

        {{-- Digital Service History Logbook --}}
        <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h3 id="customer-service-history" class="workspace-anchor text-base font-semibold text-gray-900">Digital Service History Logbook & Reminders</h3>
                <a href="{{ route('customer.service-history.export') }}"
                   class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-orange-200 hover:bg-orange-50 hover:text-orange-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-400"
                   aria-label="Download your service history as a CSV file">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3" />
                    </svg>
                    Download history
                </a>
            </div>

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
                            @if ($log->mechanic_remarks)
                                <p class="text-xs text-gray-600 mt-1">
                                    <strong>Mechanic Remarks:</strong> {{ $log->mechanic_remarks }}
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