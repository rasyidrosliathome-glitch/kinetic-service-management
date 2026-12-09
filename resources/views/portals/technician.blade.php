<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Workshop Workbench — Job Cards, Repair Progress & Parts
            </h2>
            <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">
                Mechanic / Technician
            </span>
        </div>
    </x-slot>

    <div class="portal-page technician-page py-8 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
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

        @php
            $inProgressJobs = $jobCards->where('status', 'in_progress')->count();
            $activeJobs = $jobCards->whereIn('status', ['pending', 'in_progress', 'quality_check'])->count();
            $openRequisitions = $jobCards->sum(fn ($job) => $job->requisitions->whereIn('status', ['pending', 'approved'])->count());
        @endphp

        <section class="technician-overview">
            <div class="technician-overview-copy">
                <span class="technician-overview-kicker">Today's workshop overview</span>
                <h3>Your next job, at a glance.</h3>
                <p>Hi {{ auth()->user()->name }}, here is what is moving across your workbench.</p>
            </div>
            <div class="technician-overview-stats">
                <div>
                    <span>Active jobs</span>
                    <strong>{{ $activeJobs }}</strong>
                </div>
                <div>
                    <span>In progress</span>
                    <strong>{{ $inProgressJobs }}</strong>
                </div>
                <div>
                    <span>Open part requests</span>
                    <strong>{{ $openRequisitions }}</strong>
                </div>
            </div>
            <span class="technician-overview-mark" aria-hidden="true">K</span>
        </section>

        @php
            $partsWithPhotos = $parts->whereNotNull('photo_path');
        @endphp
        @if ($partsWithPhotos->isNotEmpty())
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4">
                    <h3 class="text-sm font-semibold text-slate-900">Part photo reference</h3>
                    <p class="mt-1 text-xs text-slate-500">A quick visual guide to the parts available for requisition.</p>
                </div>
                <div class="flex gap-3 overflow-x-auto pb-2">
                    @foreach ($partsWithPhotos as $part)
                        <article class="w-36 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                            <x-image-lightbox :src="route('inventory.parts.photo', $part)" :alt="$part->name" :caption="$part->name">
                                <img src="{{ route('inventory.parts.photo', $part) }}" alt=""
                                     class="h-24 w-full object-cover">
                            </x-image-lightbox>
                            <p class="truncate px-3 py-2 text-xs font-medium text-slate-700">{{ $part->name }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($jobCards->isEmpty())
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100 text-sm text-gray-500">
                No job cards assigned to you yet. Once an administrator assigns a booking, it will appear here.
            </div>
        @else
            <div x-data="{ jobSearch: '', jobStatus: 'all' }">
            <div class="mb-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_12rem]">
                <input type="search" x-model="jobSearch" placeholder="Search job, vehicle or service"
                       aria-label="Search assigned job cards">
                <select x-model="jobStatus" aria-label="Filter job cards by status">
                    <option value="all">All job statuses</option>
                    @foreach (['pending', 'in_progress', 'quality_check', 'completed'] as $status)
                        <option value="{{ $status }}">{{ ucwords(str_replace('_', ' ', $status)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-6">
                @foreach ($jobCards as $job)
                    @php
                        $jobBadge = match($job->status) {
                            'in_progress' => 'bg-amber-100 text-amber-800',
                            'quality_check' => 'bg-indigo-100 text-indigo-800',
                            'completed' => 'bg-emerald-100 text-emerald-800',
                            default => 'bg-gray-100 text-gray-800',
                        };
                        $availableStatuses = match($job->status) {
                            'pending' => ['pending', 'in_progress'],
                            'in_progress' => ['in_progress', 'quality_check'],
                            'quality_check' => ['quality_check', 'completed'],
                            default => ['completed'],
                        };
                    @endphp

                    <div x-show="@js(strtolower($job->job_number.' '.$job->vehicle->registration_number.' '.$job->vehicle->brand.' '.$job->vehicle->model.' '.($job->appointment?->service_type ?? ''))).includes(jobSearch.trim().toLowerCase()) && (jobStatus === 'all' || jobStatus === @js($job->status))"
                         class="technician-job-card bg-white p-6 rounded-lg shadow-sm border border-gray-100 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-gray-900">{{ $job->job_number }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase {{ $jobBadge }}">
                                        {{ str_replace('_', ' ', $job->status) }}
                                    </span>
                                </div>
                                <div class="mt-2 flex items-center gap-3">
                                    @if ($job->vehicle->photo_path)
                                        <img src="{{ route('vehicles.photo', $job->vehicle) }}" alt="Photo of {{ $job->vehicle->brand }} {{ $job->vehicle->model }}"
                                             class="h-14 w-20 rounded-lg bg-slate-100 object-cover">
                                    @endif
                                    <p class="text-sm text-gray-600">
                                        Vehicle: <strong>{{ $job->vehicle->registration_number }}</strong> ({{ $job->vehicle->brand }} {{ $job->vehicle->model }})
                                        · Service: <strong>{{ $job->appointment?->service_type ?? 'General Service' }}</strong>
                                    </p>
                                </div>
                            </div>
                            <div class="text-xs text-gray-500">
                                Mileage: {{ number_format($job->vehicle->current_mileage) }} km
                            </div>
                        </div>

                        @if ($job->diagnosis_notes)
                            <p class="text-xs bg-gray-50 p-3 rounded border border-gray-200 text-gray-700">
                                <strong>Initial Diagnosis:</strong> {{ $job->diagnosis_notes }}
                            </p>
                        @endif

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            {{-- Update Progress & Labor --}}
                            <form method="POST" action="{{ route('workshop.job-cards.update', $job) }}" class="space-y-3">
                                @csrf
                                @method('PATCH')
                                <h4 class="text-sm font-semibold text-gray-800">Update Job Progress & Labor</h4>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Status</label>
                                        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                            @foreach ($availableStatuses as $st)
                                                <option value="{{ $st }}" @selected($job->status === $st)>
                                                    {{ ucwords(str_replace('_', ' ', $st)) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Labor Hours</label>
                                        <input type="number" step="0.5" min="0" name="labor_hours" value="{{ old('labor_hours', $job->labor_hours) }}" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-medium text-gray-700">Labor / Inspection Notes</label>
                                    <textarea name="labor_notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 text-sm">{{ old('labor_notes', $job->labor_notes) }}</textarea>
                                </div>

                                <button type="submit" class="px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-md text-xs font-medium">
                                    Save Job Card Update
                                </button>
                            </form>

                            {{-- Request Spare Part --}}
                            <div class="space-y-3">
                                <form method="POST" action="{{ route('workshop.requisitions.store') }}" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="job_card_id" value="{{ $job->id }}">
                                    <h4 class="text-sm font-semibold text-gray-800">Request Spare Part</h4>

                                    <div class="grid grid-cols-3 gap-3">
                                        <div class="col-span-2">
                                            <label class="block text-xs font-medium text-gray-700">Spare Part</label>
                                            <select name="part_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                                @foreach ($parts as $part)
                                                    <option value="{{ $part->id }}">
                                                        {{ $part->name }} ({{ $part->stock_quantity }} in stock)
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700">Qty</label>
                                            <input type="number" min="1" name="quantity_requested" value="1" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-medium text-gray-700">Remarks (Optional)</label>
                                        <input type="text" name="remarks" placeholder="Reason for part request" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    </div>

                                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-xs font-medium">
                                        Submit Part Requisition
                                    </button>
                                </form>

                                @if ($job->requisitions->isNotEmpty())
                                    <div class="pt-2 border-t border-gray-100">
                                        <p class="text-xs font-semibold text-gray-600 mb-1.5">Requisitions for {{ $job->job_number }}:</p>
                                        <ul class="space-y-1 text-xs">
                                            @foreach ($job->requisitions as $req)
                                                <li class="flex items-center justify-between bg-gray-50 px-2.5 py-1.5 rounded">
                                                    <span>{{ $req->part?->name }} × {{ $req->quantity_requested }}</span>
                                                    <span class="font-semibold uppercase text-gray-700">{{ $req->status }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            </div>
        @endif
    </div>
</x-app-layout>