@php
    $notificationErrors = $errors->all();
@endphp

@if (session('status') || $notificationErrors !== [])
    <div class="fixed right-4 top-20 z-[60] w-[min(24rem,calc(100vw-2rem))] space-y-3" aria-live="polite">
        @if (session('status'))
            <div x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 7000)" x-show="visible" x-transition
                 class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-white p-4 text-sm text-emerald-900 shadow-xl shadow-slate-900/10"
                 role="status">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-bold text-emerald-700" aria-hidden="true">✓</span>
                <p class="min-w-0 flex-1">{{ session('status') }}</p>
                <button type="button" @click="visible = false" class="rounded p-1 text-emerald-700 hover:bg-emerald-50" aria-label="Dismiss notification">×</button>
            </div>
        @endif

        @if ($notificationErrors !== [])
            <div x-data="{ visible: true }" x-show="visible" x-transition
                 class="flex items-start gap-3 rounded-xl border border-rose-200 bg-white p-4 text-sm text-rose-900 shadow-xl shadow-slate-900/10"
                 role="alert">
                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-100 font-bold text-rose-700" aria-hidden="true">!</span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">Action could not be completed</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        @foreach ($notificationErrors as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" @click="visible = false" class="rounded p-1 text-rose-700 hover:bg-rose-50" aria-label="Dismiss notification">×</button>
            </div>
        @endif
    </div>
@endif
