<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TrackFlow') — Project Management</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    @auth
        @php($unreadCount = auth()->user()->unreadNotifications()->count())
        <header class="topbar">
            <div class="topbar-inner">
                <div class="flex items-center gap-4">
                    <a href="{{ route('dashboard') }}" class="brand">
                        <span class="brand-mark">TF</span>
                        <span>TrackFlow</span>
                    </a>
                    <nav class="nav-links">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                        <a href="{{ route('projects.index') }}" class="nav-link {{ request()->routeIs('projects.*') ? 'active' : '' }}">Projects</a>
                        <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                            Notifications
                            @if($unreadCount > 0)
                                <span class="badge badge-danger">{{ $unreadCount }}</span>
                            @endif
                        </a>
                    </nav>
                </div>

                <div class="user-menu">
                    <div class="flex items-center gap-2">
                        <span class="avatar">{{ auth()->user()->initials() }}</span>
                        <div>
                            <div class="font-semibold text-sm">{{ auth()->user()->name }}</div>
                            <div class="text-soft" style="font-size:11px;">{{ auth()->user()->role->label() }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Log out</button>
                    </form>
                </div>
            </div>
        </header>
    @endauth

    @hasSection('project_header')
        @yield('project_header')
    @endif

    <main class="container">
        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Please fix the following:</strong>
                <ul style="margin:6px 0 0; padding-left:18px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
