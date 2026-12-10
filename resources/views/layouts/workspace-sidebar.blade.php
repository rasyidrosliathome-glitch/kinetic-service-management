@php
    $user = auth()->user();
    $role = match (true) {
        $user->hasRole('admin') => 'admin',
        $user->hasRole('inventory_manager') => 'inventory_manager',
        $user->hasRole('mechanic') => 'mechanic',
        $user->hasRole('customer') => 'customer',
        default => null,
    };
    $roleLabel = match ($role) {
        'admin' => 'Administrator',
        'inventory_manager' => 'Inventory Assistant',
        'mechanic' => 'Mechanic',
        'customer' => 'Customer',
        default => 'Workshop member',
    };
    [$dashboardUrl, $navigation] = match ($role) {
        'admin' => [route('admin.dashboard'), [
            ['id' => 'admin-overview', 'label' => 'Overview'],
            ['id' => 'workspace-activity', 'label' => 'Activity center', 'href' => route('workspace-activity.index')],
            ['id' => 'admin-reports', 'label' => 'Workshop reports', 'href' => route('admin.reports')],
            ['id' => 'admin-applications', 'label' => 'Staff applications'],
            ['id' => 'admin-purchase-approvals', 'label' => 'Purchase approvals'],
            ['id' => 'admin-cash-confirmations', 'label' => 'Cash confirmations'],
            ['id' => 'admin-recent-payments', 'label' => 'Recent payments'],
            ['id' => 'admin-appointments', 'label' => 'Appointments'],
            ['id' => 'admin-service-bays', 'label' => 'Service bays'],
            ['id' => 'admin-user-accounts', 'label' => 'User accounts'],
        ]],
        'inventory_manager' => [route('inventory.dashboard'), [
            ['id' => 'inventory-overview', 'label' => 'Overview'],
            ['id' => 'workspace-activity', 'label' => 'Activity center', 'href' => route('workspace-activity.index')],
            ['id' => 'inventory-parts', 'label' => 'Parts catalog'],
            ['id' => 'inventory-requisitions', 'label' => 'Part requests'],
            ['id' => 'inventory-vendors', 'label' => 'Vendor management'],
            ['id' => 'inventory-quotes', 'label' => 'Supplier quotes'],
            ['id' => 'inventory-purchase-orders', 'label' => 'Purchase orders'],
        ]],
        'mechanic' => [route('mechanic.dashboard'), [
            ['id' => 'mechanic-overview', 'label' => 'Overview'],
            ['id' => 'workspace-activity', 'label' => 'Activity center', 'href' => route('workspace-activity.index')],
            ['id' => 'mechanic-jobs', 'label' => 'Assigned jobs'],
        ]],
        'customer' => [route('customer.dashboard'), [
            ['id' => 'customer-overview', 'label' => 'Overview'],
            ['id' => 'workspace-activity', 'label' => 'Activity center', 'href' => route('workspace-activity.index')],
            ['id' => 'customer-vehicles', 'label' => 'My vehicles'],
            ['id' => 'customer-register-vehicle', 'label' => 'Register a vehicle'],
            ['id' => 'customer-book-service', 'label' => 'Book service'],
            ['id' => 'customer-repairs', 'label' => 'Repair progress'],
            ['id' => 'customer-payments', 'label' => 'Bills & receipts'],
            ['id' => 'customer-appointments', 'label' => 'Appointments'],
            ['id' => 'customer-service-history', 'label' => 'Service history'],
        ]],
        default => [route('dashboard'), [
            ['id' => 'workspace-dashboard', 'label' => 'Workspace'],
            ['id' => 'workspace-activity', 'label' => 'Activity center', 'href' => route('workspace-activity.index')],
        ]],
    };
    $defaultNavigationId = request()->routeIs('admin.reports') ? 'admin-reports' : $navigation[0]['id'];
    if (request()->routeIs('workspace-activity.index')) {
        $defaultNavigationId = 'workspace-activity';
    }
@endphp

<div x-cloak x-show="sidebarOpen" x-transition.opacity
     x-on:keydown.escape.window="sidebarOpen = false"
     id="workspace-sidebar-mobile" class="workspace-sidebar-overlay lg:hidden">
    <button type="button" class="workspace-sidebar-backdrop" x-on:click="sidebarOpen = false" aria-label="Close workspace menu"></button>
    <aside aria-label="Workspace navigation" class="workspace-sidebar workspace-sidebar-mobile-panel">
        @include('layouts.workspace-sidebar-content')
    </aside>
</div>

<aside class="workspace-sidebar workspace-sidebar-desktop hidden lg:flex">
    @include('layouts.workspace-sidebar-content')
</aside>
