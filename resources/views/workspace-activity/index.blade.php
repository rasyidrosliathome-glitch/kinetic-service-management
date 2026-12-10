<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-orange-600">Workshop workspace</p>
                <h2 class="mt-1 text-xl font-semibold leading-tight text-slate-900">Activity center</h2>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('workspace-notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Mark all as read
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-6 lg:px-8">
        <section class="portal-hero portal-hero--activity">
            <div class="portal-hero-copy">
                <span class="portal-hero-kicker">Updates that need your attention</span>
                <h3>Stay in sync with your workshop.</h3>
                <p>Assignments, customer updates, inventory requests, and payment activity are collected here. Open an update to jump to the relevant workspace section.</p>
            </div>
            <div class="portal-hero-note">
                <span>Unread updates</span>
                <strong>{{ $unreadCount }}</strong>
            </div>
            <span class="portal-hero-mark" aria-hidden="true">K</span>
        </section>

        @if ($activities->isEmpty())
            <section class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
                <h3 class="font-semibold text-slate-900">No activity yet</h3>
                <p class="mt-2 text-sm text-slate-500">Updates relevant to your role will appear here as work moves through the system.</p>
            </section>
        @else
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="divide-y divide-slate-100">
                    @foreach ($activities as $activity)
                        <form method="POST" action="{{ route('workspace-notifications.open', $activity->id) }}">
                            @csrf
                            <button type="submit" class="flex w-full items-start gap-4 px-5 py-4 text-left transition hover:bg-slate-50 sm:px-6">
                                <span class="mt-1.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $activity->read_at ? 'bg-slate-100 text-slate-500' : 'bg-orange-100 text-orange-700' }}">
                                    <span class="h-2 w-2 rounded-full {{ $activity->read_at ? 'bg-slate-300' : 'bg-orange-500' }}" aria-hidden="true"></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $activity->data['title'] ?? 'Workshop update' }}</span>
                                        @if (! $activity->read_at)
                                            <span class="rounded-full bg-orange-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-orange-800">New</span>
                                        @endif
                                        @if (! empty($activity->data['category']))
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500">{{ str_replace('_', ' ', $activity->data['category']) }}</span>
                                        @endif
                                    </span>
                                    <span class="mt-1 block text-sm leading-6 text-slate-600">{{ $activity->data['message'] ?? '' }}</span>
                                    <span class="mt-2 block text-xs text-slate-400">{{ $activity->created_at->format('d M Y, h:i A') }} · {{ $activity->created_at->diffForHumans() }}</span>
                                </span>
                                <span class="hidden text-xs font-semibold text-orange-700 sm:block">Open update →</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>

            <div>{{ $activities->links() }}</div>
        @endif
    </div>
</x-app-layout>
