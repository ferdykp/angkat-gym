<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="bg-surface font-sans text-ink antialiased">
    <div class="nav-bar" aria-hidden="true"></div>
    <div class="mx-auto flex min-h-dvh max-w-[480px] flex-col">
        @include('partials.status-bar')
        <main class="flex-1 px-4 pt-[max(1rem,env(safe-area-inset-top))] pb-[calc(5.5rem+env(safe-area-inset-bottom))]">
            @yield('content')
        </main>
        @include('partials.bottom-nav')
    </div>
    @include('partials.toast')
    @stack('overlays')
</body>
</html>
