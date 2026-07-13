<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · UmkmKu</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;0,9..144,900;1,9..144,600&family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-body textured-bg">
    <header class="d-top">
        <div class="d-brand"><img src="{{ asset('images/logo-icon.png') }}" alt="" class="brand-icon"> UmkmKu</div>
        <nav class="d-nav">
            <a href="{{ route('dashboard.kitchen') }}" class="{{ request()->routeIs('dashboard.kitchen') ? 'active' : '' }}">Dapur</a>
            <a href="{{ route('dashboard.queue') }}" class="{{ request()->routeIs('dashboard.queue') ? 'active' : '' }}">Papan Antrean</a>
            <a href="{{ route('dashboard.kasir') }}" class="{{ request()->routeIs('dashboard.kasir') ? 'active' : '' }}">Kasir</a>
            <a href="{{ route('dashboard.menu') }}" class="{{ request()->routeIs('dashboard.menu') ? 'active' : '' }}">Menu</a>
        </nav>
        <div class="d-meta">
            @hasSection('controls') @yield('controls') @endif
            <span class="live" id="live-indicator"><span class="pulse"></span> <span id="live-text">Menyambung…</span></span>
            <span class="mono" id="clock"></span>
        </div>
    </header>

    @yield('body')

    <script>
        const _c = document.getElementById('clock');
        setInterval(() => { _c.textContent = new Date().toLocaleTimeString('id-ID'); }, 1000);

        // Indikator koneksi real-time yang sebenarnya (bukan cuma dekorasi).
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('live-indicator');
            const txt = document.getElementById('live-text');
            function setState(state) {
                const map = {
                    connected: ['ok', 'Live'],
                    connecting: ['warn', 'Menyambung…'],
                    unavailable: ['err', 'Terputus'],
                    failed: ['err', 'Gagal konek'],
                    disconnected: ['err', 'Terputus'],
                };
                const [cls, label] = map[state] || ['warn', state];
                el.className = 'live ' + cls;
                txt.textContent = label;
            }
            if (window.Echo) {
                const pusher = window.Echo.connector.pusher;
                setState(pusher.connection.state);
                pusher.connection.bind('state_change', (s) => setState(s.current));
            } else {
                setState('failed');
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
