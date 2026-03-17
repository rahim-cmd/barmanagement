<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - @yield('title', config('app.name'))</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding-top: 56px; }
        .sidebar { height: 100vh; position: fixed; top: 56px; left: 0; padding-top: 1rem; }
        .content { margin-left: 250px; }
    </style>
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">{{ config('app.name') }} Admin</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                @auth
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            Logout
                        </a>
                    </li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<div class="d-flex">
    <nav class="sidebar bg-light" style="width:250px;">
        <ul class="nav flex-column">
            @auth
                <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>

                @if(auth()->user()->isSuperAdmin())
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.bars.index') }}">Bars</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.bars.create') }}">Register New Bar</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('admin.reports.index') }}">Reports</a></li>
                    @if(Route::has('admin.tickets.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.tickets.index') }}">Support Desk</a></li>
                    @endif
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('orders.index') }}">Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('bills.index') }}">Bills</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('menu.index') }}">Menu</a></li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center gap-2" href="{{ route('notifications.index') }}">
                            <span>Notifications</span>
                            <span id="live-unread-badge" class="badge bg-danger" style="display:none;">0</span>
                        </a>
                    </li>
                    @if(auth()->user()->isBarAdmin() && Route::has('staff.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('staff.index') }}">Staff</a></li>
                        @if(Route::has('staff.performance'))
                            <li class="nav-item"><a class="nav-link" href="{{ route('staff.performance') }}">Waiter Performance</a></li>
                        @endif
                    @endif
                    @if(auth()->user()->isBarAdmin() && Route::has('support.tickets.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('support.tickets.index') }}">Support Tickets</a></li>
                    @endif
                    @if(auth()->user()->isBarAdmin())
                        @if(Route::has('inventory.index'))
                            <li class="nav-item"><a class="nav-link" href="{{ route('inventory.index') }}">Liquor Inventory</a></li>
                        @endif
                        @if(Route::has('inventory.reports'))
                            <li class="nav-item"><a class="nav-link" href="{{ route('inventory.reports') }}">Liquor Sales Report</a></li>
                        @endif
                    @endif
                    @if(auth()->user()->bar)
                        <li class="nav-item"><a class="nav-link" href="{{ route('subscription.show', ['bar' => auth()->user()->bar->id]) }}">Subscription</a></li>
                    @endif
                @endif
            @endauth
        </ul>
    </nav>
    <main class="content p-4 w-100">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const badge = document.getElementById('live-unread-badge');
    const endpoint = @json(route('live.snapshot'));

    function updateBadge(unreadCount) {
        if (!badge) return;
        const count = Number(unreadCount || 0);
        badge.textContent = count;
        badge.style.display = count > 0 ? 'inline-block' : 'none';
    }

    async function fetchSnapshot() {
        try {
            const response = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) return;

            const data = await response.json();
            updateBadge(data.unread_count);
            window.dispatchEvent(new CustomEvent('live:snapshot', { detail: data }));
        } catch (error) {
        }
    }

    fetchSnapshot();
    setInterval(fetchSnapshot, 15000);
})();
</script>
@stack('scripts')
</body>
</html>
