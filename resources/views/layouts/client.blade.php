<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    @stack('styles')
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-light">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ url('/') }}">{{ config('app.name') }}</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                @guest
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('register.bar') }}">Register Bar</a></li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                    @if(Route::has('orders.index'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('orders.index') }}">Orders</a></li>
                    @endif
                    @if(auth()->user()->isWaiter() && Route::has('orders.create'))
                        <li class="nav-item"><a class="nav-link" href="{{ route('orders.create') }}">New Order</a></li>
                    @endif
                    @if(Route::has('notifications.index'))
                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center gap-2" href="{{ route('notifications.index') }}">
                                <span>Notifications</span>
                                <span id="live-unread-badge" class="badge bg-danger" style="display:none;">0</span>
                            </a>
                        </li>
                    @endif
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a>
                    </li>
                    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
                @endguest
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @yield('content')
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
