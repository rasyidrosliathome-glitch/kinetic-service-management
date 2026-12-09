@php
    $user = auth()->user();
    $role = $user->getRoleNames()->first();
@endphp

<nav x-data="{ open: false, profileOpen: false }" class="workspace-nav sticky top-0 z-40 border-b border-white/10 bg-slate-950 text-white shadow-lg shadow-slate-950/10">
    <div class="mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('dashboard') }}" class="group flex items-center gap-3">
            <x-application-logo class="h-10 w-10 text-orange-400 transition group-hover:text-orange-300" />
            <span class="leading-tight">
                <span class="block text-sm font-extrabold tracking-[0.18em]">KINETIC</span>
                <span class="block text-[10px] font-medium tracking-[0.16em] text-slate-400">SERVICE WORKSPACE</span>
            </span>
        </a>

        <div class="hidden items-center gap-2 md:flex">
            <a href="{{ route('dashboard') }}"
               @class([
                   'rounded-xl px-4 py-2 text-sm font-semibold transition',
                   'bg-white/10 text-white' => request()->routeIs('dashboard', 'customer.dashboard', 'technician.dashboard', 'inventory.dashboard', 'admin.dashboard'),
                   'text-slate-300 hover:bg-white/5 hover:text-white' => ! request()->routeIs('dashboard', 'customer.dashboard', 'technician.dashboard', 'inventory.dashboard', 'admin.dashboard'),
               ])>
                Workspace
            </a>
            <span class="mx-2 h-7 w-px bg-white/10"></span>

            <div class="relative" @click.outside="profileOpen = false">
                <button type="button" @click="profileOpen = ! profileOpen" :aria-expanded="profileOpen"
                        class="flex items-center gap-3 rounded-xl px-2 py-1.5 text-left transition hover:bg-white/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-400">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-orange-400/15 text-sm font-bold text-orange-300 ring-1 ring-orange-300/20">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                    <span class="max-w-40">
                        <span class="block truncate text-sm font-semibold">{{ $user->name }}</span>
                        <span class="block text-[11px] capitalize text-slate-400">{{ str_replace('_', ' ', $role ?? 'workshop member') }}</span>
                    </span>
                    <svg class="h-4 w-4 text-slate-400 transition" :class="{ 'rotate-180': profileOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <div x-cloak x-show="profileOpen" x-transition.origin.top.right
                     class="absolute right-0 mt-3 w-56 overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 text-slate-800 shadow-xl shadow-slate-950/15">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition hover:bg-slate-50">
                        <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 2a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM3.5 16a6.5 6.5 0 1 1 13 0v.5a.5.5 0 0 1-.5.5H4a.5.5 0 0 1-.5-.5V16Z" clip-rule="evenodd" />
                        </svg>
                        Account settings
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 4.75A1.75 1.75 0 0 1 4.75 3h5.5A1.75 1.75 0 0 1 12 4.75V6a.75.75 0 0 1-1.5 0V4.75a.25.25 0 0 0-.25-.25h-5.5a.25.25 0 0 0-.25.25v10.5c0 .14.11.25.25.25h5.5a.25.25 0 0 0 .25-.25V14a.75.75 0 0 1 1.5 0v1.25A1.75 1.75 0 0 1 10.25 17h-5.5A1.75 1.75 0 0 1 3 15.25V4.75Zm10.22 1.72a.75.75 0 0 1 1.06 0l3 3a.75.75 0 0 1 0 1.06l-3 3a.75.75 0 1 1-1.06-1.06l1.72-1.72H8a.75.75 0 0 1 0-1.5h6.94l-1.72-1.72a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                            Sign out
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <button type="button" @click="open = ! open" :aria-expanded="open" aria-label="Toggle navigation"
                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-200 transition hover:bg-white/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-400 md:hidden">
            <svg x-show="!open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-width="1.8" d="M4 7h16M4 12h16M4 17h16" />
            </svg>
            <svg x-cloak x-show="open" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-width="1.8" d="m6 6 12 12M18 6 6 18" />
            </svg>
        </button>
    </div>

    <div x-cloak x-show="open" x-transition class="border-t border-white/10 bg-slate-950 px-4 py-4 md:hidden">
        <a href="{{ route('dashboard') }}" class="block rounded-xl px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">Workspace</a>
        <a href="{{ route('profile.edit') }}" class="mt-1 block rounded-xl px-3 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-white/10 hover:text-white">Account settings</a>
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit" class="w-full rounded-xl px-3 py-2.5 text-left text-sm font-medium text-rose-300 transition hover:bg-white/10">Sign out</button>
        </form>
    </div>
</nav>
