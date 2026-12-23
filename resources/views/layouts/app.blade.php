<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="bg-surface font-sans text-ink antialiased">
    <div class="nav-bar" aria-hidden="true"></div>
    @include('partials.sidebar')
    <div class="flex min-h-dvh flex-col lg:pl-64">
        @include('partials.status-bar')
        <main class="rise page flex-1 pt-[max(1rem,env(safe-area-inset-top))] pb-[calc(7rem+env(safe-area-inset-bottom))] md:pt-8 lg:pt-10 lg:pb-16">
            @yield('content')
        </main>
    </div>
    @include('partials.bottom-nav')
    @include('partials.start-sheet')
    @include('partials.toast')
    @stack('overlays')
</body>
</html>
