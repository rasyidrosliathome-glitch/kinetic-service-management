<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-orange-600">Administrator workspace</p>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-slate-900">Workshop reports</h2>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Back to dashboard
            </a>
        </div>
    </x-slot>

    <div class="portal-page admin-page mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <section class="portal-hero portal-hero--admin">
            <div class="portal-hero-copy">
                <span class="portal-hero-kicker">Operations &amp; revenue</span>
                <h3>Understand how the workshop is performing.</h3>
                <p>Review completed work, bookings, and confirmed payments for a selected period. Export the filtered payment register for your presentation or records.</p>
            </div>
            <div class="portal-hero-note">
                <span>Report period</span>
                <strong>{{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</strong>
            </div>
            <span class="portal-hero-mark" aria-hidden="true">K</span>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-4">
                <h3 class="text-base font-semibold text-slate-900">Choose a reporting period</h3>
                <p class="mt-1 text-sm text-slate-500">The default range is month-to-date. Only confirmed payments are counted as revenue.</p>
            </div>
            <form method="GET" action="{{ route('admin.reports') }}" class="grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="report-from" class="mb-1 block text-sm font-medium text-slate-700">From</label>
                    <input id="report-from" type="date" name="from" value="{{ $from->toDateString() }}" required class="w-full">
                </div>
                <div>
                    <label for="report-to" class="mb-1 block text-sm font-medium text-slate-700">To</label>
                    <input id="report-to" type="date" name="to" value="{{ $to->toDateString() }}" required class="w-full">
                </div>
                <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                    Apply dates
                </button>
            </form>
            @error('from')
                <p class="mt-2 text-sm font-medium text-rose-700">{{ $message }}</p>
            @enderror
            @error('to')
                <p class="mt-2 text-sm font-medium text-rose-700">{{ $message }}</p>
            @enderror
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <article class="portal-stat portal-stat--teal bg-white">
                <p class="portal-stat-label">Confirmed revenue</p>
                <p class="portal-stat-value text-emerald-700">RM {{ number_format($metrics['revenue'], 2) }}</p>
                <p class="portal-stat-hint">Payments marked paid in this period</p>
            </article>
            <article class="portal-stat portal-stat--blue bg-white">
                <p class="portal-stat-label">Paid invoices</p>
                <p class="portal-stat-value text-blue-700">{{ number_format($metrics['paid_count']) }}</p>
                <p class="portal-stat-hint">Confirmed customer payments</p>
            </article>
            <article class="portal-stat portal-stat--orange bg-white">
                <p class="portal-stat-label">Average invoice</p>
                <p class="portal-stat-value text-orange-700">RM {{ number_format($metrics['average_payment'], 2) }}</p>
                <p class="portal-stat-hint">Revenue divided by paid invoices</p>
            </article>
            <article class="portal-stat portal-stat--purple bg-white">
                <p class="portal-stat-label">Completed jobs</p>
                <p class="portal-stat-value text-purple-700">{{ number_format($metrics['completed_jobs']) }}</p>
                <p class="portal-stat-hint">Jobs completed in this period</p>
            </article>
            <article class="portal-stat portal-stat--rose bg-white">
                <p class="portal-stat-label">Appointments</p>
                <p class="portal-stat-value text-rose-700">{{ number_format($metrics['appointments']) }}</p>
                <p class="portal-stat-hint">Bookings scheduled in this period</p>
            </article>
        </div>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-4">
                    <h3 class="text-base font-semibold text-slate-900">Payment methods</h3>
                    <p class="mt-1 text-sm text-slate-500">Confirmed transactions by payment channel.</p>
                </div>
                @if ($paymentMethods->isEmpty())
                    <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-5 text-sm text-slate-500">No confirmed payments in this date range.</p>
                @else
                    @php $largestMethodTotal = max(1, (float) $paymentMethods->max('total')); @endphp
                    <div class="space-y-4">
                        @foreach ($paymentMethods as $method)
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <span class="font-semibold text-slate-800">{{ $method['label'] }}</span>
                                    <span class="font-bold tabular-nums text-slate-900">RM {{ number_format($method['total'], 2) }}</span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-gradient-to-r from-orange-500 to-amber-400"
                                         style="width: {{ min(100, $method['total'] / $largestMethodTotal * 100) }}%"></div>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ $method['transactions'] }} {{ \Illuminate\Support\Str::plural('transaction', $method['transactions']) }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5 sm:p-6">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900">Payment register</h3>
                        <p class="mt-1 text-sm text-slate-500">Latest 25 confirmed payments in the selected period.</p>
                    </div>
                    <a href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                       class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">
                        Download CSV
                    </a>
                </div>
                @if ($payments->isEmpty())
                    <p class="p-6 text-sm text-slate-500">No confirmed payments in this date range.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Receipt / Paid at</th>
                                    <th class="px-4 py-3">Customer / Vehicle</th>
                                    <th class="px-4 py-3">Method</th>
                                    <th class="px-4 py-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($payments as $payment)
                                    <tr>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <span class="block font-mono text-xs font-semibold text-slate-800">{{ $payment->receipt_number }}</span>
                                            <span class="mt-1 block text-xs text-slate-500">{{ $payment->paid_at?->format('d M Y, h:i A') }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="block font-medium text-slate-800">{{ $payment->customer?->name ?? 'Unknown customer' }}</span>
                                            <span class="mt-1 block text-xs text-slate-500">{{ $payment->jobCard?->vehicle?->registration_number ?? '—' }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">{{ $payment->method_label }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums text-slate-900">RM {{ number_format((float) $payment->amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
