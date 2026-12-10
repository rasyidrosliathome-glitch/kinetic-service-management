<div class="flex h-full min-h-0 flex-col">
    <div class="workspace-sidebar-heading">
        <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-slate-400">Your workspace</p>
        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $roleLabel }}</p>
    </div>

    <nav x-data="{ activeHash: window.location.hash || '#{{ $defaultNavigationId }}' }"
         x-on:hashchange.window="activeHash = window.location.hash || '#{{ $defaultNavigationId }}'"
         aria-label="Workspace navigation" class="workspace-sidebar-menu min-h-0 flex-1 overflow-y-auto">
        <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">Navigate</p>
        @foreach ($navigation as $item)
            <a href="{{ $item['href'] ?? ($dashboardUrl.'#'.$item['id']) }}"
               x-on:click="activeHash = '#{{ $item['id'] }}'; sidebarOpen = false"
               x-bind:class="activeHash === '#{{ $item['id'] }}' ? 'workspace-sidebar-link--active' : ''"
               x-bind:aria-current="activeHash === '#{{ $item['id'] }}' ? 'location' : null"
               class="workspace-sidebar-link">
                <span class="workspace-sidebar-indicator" aria-hidden="true"></span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="workspace-sidebar-account">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-sm font-bold text-orange-800">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-900">{{ $user->name }}</span>
                <span class="block truncate text-xs text-slate-500">{{ $user->email }}</span>
            </span>
        </div>
        <a href="{{ route('profile.edit') }}" x-on:click="sidebarOpen = false" class="workspace-sidebar-account-link lg:hidden">
            Account settings
        </a>
        <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
            @csrf
            <button type="submit" class="workspace-sidebar-account-link workspace-sidebar-signout">
                Sign out
            </button>
        </form>
    </div>
</div>
