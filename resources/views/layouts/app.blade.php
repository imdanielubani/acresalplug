@use('App\Enums\Role')
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Acresal</title>
    <link rel="icon" href="{{ asset('images/fg_coat.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $currentUser = auth()->user();
    $unread = $currentUser->unreadNotifications()->count();

    // Applicants and the back-office have separate dashboards
    $home = $currentUser->isUser() ? route('dashboard') : route('admin.dashboard');
    $homeRoute = $currentUser->isUser() ? 'dashboard' : 'admin.dashboard';

    $icons = [
        'home' => 'M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M9 22V12h6v10',
        'file' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M16 13H8 M16 17H8 M10 9H8',
        'users' => 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M23 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',
        'tag' => 'M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z M7 7h.01',
        'upload' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4 M17 8l-5-5-5 5 M12 3v12',
        'activity' => 'M22 12h-4l-3 9L9 3l-3 9H2',
        'bell' => 'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9 M13.73 21a2 2 0 0 1-3.46 0',
        'user' => 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
        'logout' => 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 M16 17l5-5-5-5 M21 12H9',
        'menu' => 'M3 12h18 M3 6h18 M3 18h18',
        'close' => 'M18 6L6 18 M6 6l12 12',
    ];

    // Strictly indexed: [0 => label, 1 => icon, 2 => href, 3 => route name or patterns]
    $nav = match ($currentUser->role) {
        Role::SuperAdmin => [
            ['Dashboard', 'home', $home, $homeRoute],
            ['Applications', 'file', route('admin.applications.index'), ['admin.applications.*', 'applications.*']],
            ['Categories', 'tag', route('categories.index'), 'categories.*'],
            ['Document fields', 'upload', route('document-fields.index'), 'document-fields.*'],
            ['Activity log', 'activity', route('activity.index'), 'activity.*'],
            ['Notifications', 'bell', route('notifications.index'), 'notifications.*'],
            ['Users', 'users', route('users.index'), 'users.*'],
        ],
        Role::Admin => [
            ['Dashboard', 'home', $home, $homeRoute],
            ['Review queue', 'file', route('admin.applications.index'), ['admin.applications.*', 'applications.*']],
            ['Notifications', 'bell', route('notifications.index'), 'notifications.*'],
        ],
        default => [
            ['Dashboard', 'home', $home, $homeRoute],
            ['My applications', 'file', route('applications.index'), 'applications.*'],
            ['Profile', 'user', route('profile.edit'), 'profile.*'],
            ['Notifications', 'bell', route('notifications.index'), 'notifications.*'],
        ],
    };

    $flashes = [
        'status' => 'bg-brand-50 text-brand-800',
        'error' => 'bg-red-50 text-red-700',
    ];
@endphp

<div class="min-h-screen">
    <div class="mx-auto flex min-h-screen max-w-[1600px] bg-[#f6f8f7] lg:min-h-[calc(100vh-2rem)] lg:gap-4 lg:rounded-[2rem] lg:p-4 lg:shadow-xl lg:shadow-slate-900/5">

        <div id="overlay" class="invisible fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        <aside id="sidebar" class="max-lg:invisible fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] lg:static lg:z-auto lg:w-64 lg:max-w-none lg:shrink-0 xl:w-72">
            <div class="flex h-full flex-col bg-white p-4 shadow-2xl lg:sticky lg:top-8 lg:h-[calc(100vh-4rem)] lg:rounded-3xl lg:shadow-none">
                <div class="flex items-center justify-between">
                    <a href="{{ $home }}" class="flex items-center gap-3">
                        <img src="{{ asset('images/fg_coat.webp') }}" alt="Nigerian coat of arms" class="h-11 w-auto">
                        <span class="text-2xl font-extrabold tracking-tight text-slate-900">acresal<span class="text-gold-500">.</span></span>
                    </a>
                    <button id="menu-close" type="button" class="rounded-xl p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Close menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['close'] }}"/></svg>
                    </button>
                </div>

                <nav class="mt-6 flex-1 space-y-1 overflow-y-auto pb-10">
                    @foreach ($nav as $item)
                        @php
                            [$label, $icon, $href, $route] = array_values($item);
                            $active = ! empty($route) && request()->routeIs($route);
                        @endphp
                        <a href="{{ $href }}" class="flex items-center gap-3 rounded-2xl px-4 py-3 text-sm transition {{ $active ? 'bg-brand-50 font-semibold text-brand-700' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons[$icon] ?? $icons['file'] }}"/></svg>
                            {{ $label }}
                            @if ($label === 'Notifications' && $unread)
                                <span class="ml-auto rounded-full bg-gold-500 px-2 py-0.5 text-xs font-bold text-white">{{ $unread }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <div class="border-t border-slate-100 pt-4">
                    <div class="flex items-center gap-3">
                        <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-brand-600 font-bold text-white">{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}</div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $currentUser->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $currentUser->role->label() }}</p>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-xl p-2 text-slate-500 hover:bg-red-50 hover:text-red-600" aria-label="Log out">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['logout'] }}"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-2 lg:pt-2">
                <div class="flex items-center gap-3">
                    <button id="menu-open" type="button" class="grid h-11 w-11 place-items-center rounded-2xl bg-white text-slate-700 shadow-sm lg:hidden" aria-label="Open menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['menu'] }}"/></svg>
                    </button>
                    <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">@yield('heading', 'Overview')</h1>
                </div>
                <a href="{{ route('notifications.index') }}" class="relative grid h-11 w-11 place-items-center rounded-2xl bg-white text-slate-600 shadow-sm hover:text-brand-700" aria-label="Notifications">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icons['bell'] }}"/></svg>
                    @if ($unread)
                        <span class="absolute right-2.5 top-2.5 h-2.5 w-2.5 rounded-full bg-gold-500 ring-2 ring-white"></span>
                    @endif
                </a>
            </header>

            <main class="flex-1 px-4 pb-8 sm:px-6 lg:px-2">
                @foreach ($flashes as $key => $classes)
                    @if (session($key))
                        <div role="status" class="mb-4 rounded-2xl px-5 py-3.5 text-sm font-medium {{ $classes }}">{{ session($key) }}</div>
                    @endif
                @endforeach

                @yield('content')
            </main>
        </div>
    </div>
</div>
</body>
</html>