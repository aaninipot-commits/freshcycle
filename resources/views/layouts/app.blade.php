@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $groups = $isAdmin ? [
        'Overview' => [['admin.dashboard', 'bi-grid-1x2', 'Dashboard', 'admin.dashboard']],
        'Manage' => [
            ['admin.vendors.index', 'bi-people', 'Vendor Accounts', 'admin.vendors*'],
            ['admin.support', 'bi-chat-dots', 'Support Requests', 'admin.support*'],
            ['admin.catalog', 'bi-basket', 'Fruit Catalog', 'admin.catalog*'],
        ],
        'Insights' => [
            ['admin.reports', 'bi-graph-up', 'System Reports', 'admin.reports*'],
            ['admin.logs', 'bi-journal-text', 'Activity Logs', 'admin.logs*'],
        ],
    ] : [
        'Overview' => [['vendor.dashboard', 'bi-grid-1x2', 'Dashboard', 'vendor.dashboard']],
        'Stock' => [
            ['vendor.inventory', 'bi-box-seam', 'Fruit Inventory', 'vendor.inventory*'],
            ['vendor.alerts', 'bi-exclamation-triangle', 'Spoilage Alerts', 'vendor.alerts*'],
            ['vendor.priority', 'bi-cart-check', 'Priority Sales', 'vendor.priority*'],
        ],
        'Sales & Waste' => [
            ['vendor.sales', 'bi-receipt', 'Sales', 'vendor.sales*'],
            ['vendor.waste', 'bi-trash3', 'Waste Records', 'vendor.waste*'],
            ['vendor.purchasing', 'bi-bag-check', 'Purchasing Support', 'vendor.purchasing*'],
        ],
        'Insights' => [['vendor.reports', 'bi-bar-chart-line', 'Reports & Analytics', 'vendor.reports*']],
    ];
    $p = $isAdmin ? 'admin.' : 'vendor.';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FreshCycle') · FreshCycle</title>
    @include('partials.head')
</head>
<body data-open-modal="{{ old('_modal') ?: trim($__env->yieldContent('open_modal')) }}">
<header class="topbar">
    <button class="icon-btn" id="menuToggle" aria-label="Toggle menu"><i class="bi bi-list"></i></button>
    @include('partials.logo')
    <div class="topbar-right">
        <div class="bell-wrap" data-poll="{{ route('notifications.poll') }}">
            <button class="icon-btn" id="bellBtn" aria-label="Notifications"><i class="bi bi-bell-fill"></i><span class="badge" data-bell-badge @if (! $bellUnread) style="display:none" @endif>{{ $bellUnread > 9 ? '9+' : $bellUnread }}</span></button>
            <div class="dropdown" id="bellMenu">
                <div class="dd-head">
                    <b>Notifications</b>
                    <form method="POST" action="{{ route('notifications.readall') }}">@csrf<button class="link-btn" type="submit">Mark all as read</button></form>
                </div>
                <div data-bell-items>@include('partials.bell-items')</div>
                <a class="dd-foot" href="{{ route('notifications') }}">View all notifications</a>
            </div>
        </div>
        <a class="avatar-link" href="{{ route($p.'profile') }}" title="{{ $user->name }}">@include('partials.avatar', ['u' => $user])</a>
    </div>
</header>

<div class="shell">
    <aside class="sidebar">
        @foreach ($groups as $title => $items)
            <div class="nav-title">{{ $title }}</div>
            @foreach ($items as [$route, $icon, $label, $pattern])
                <a href="{{ route($route) }}" class="nav-item {{ request()->routeIs($pattern) ? 'active' : '' }}" title="{{ $label }}"><i class="bi {{ $icon }}"></i><span>{{ $label }}</span></a>
            @endforeach
        @endforeach
        <div class="nav-title">Account</div>
        <a href="{{ route($p.'profile') }}" class="nav-item {{ request()->routeIs($p.'profile*') ? 'active' : '' }}" title="Profile"><i class="bi bi-person"></i><span>Profile</span></a>
        <a href="{{ route($p.'settings') }}" class="nav-item {{ request()->routeIs(...($isAdmin ? ['admin.settings*'] : ['vendor.settings*', 'vendor.support*'])) ? 'active' : '' }}" title="Settings"><i class="bi bi-gear"></i><span>Settings</span></a>
        <button type="button" class="nav-item logout" data-open="logoutModal" title="Log Out"><i class="bi bi-box-arrow-right"></i><span>Log Out</span></button>
        <div class="side-user">
            @include('partials.avatar', ['u' => $user])
            <div class="su-text"><b>{{ $user->name }}</b><span>{{ $isAdmin ? 'Administrator' : ($user->stall_name ?: 'Vendor') }}</span></div>
        </div>
    </aside>

    <main class="content">
        @include('partials.flash')
        @yield('content')
    </main>
</div>

@yield('modals')

<div class="modal-overlay" id="logoutModal">
    <div class="modal confirm">
        <div class="big-ico"><i class="bi bi-box-arrow-right"></i></div>
        <h3>Log out of FreshCycle?</h3>
        <p>{{ $isAdmin ? "You'll need to sign in again to manage vendors and support requests." : "You'll need to sign back in to view your inventory and alerts." }}</p>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <div class="actions">
                <button type="button" class="btn btn-outline" data-close>Cancel</button>
                <button type="submit" class="btn btn-primary">Log Out</button>
            </div>
        </form>
    </div>
</div>

<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>
</html>
