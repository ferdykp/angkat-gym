<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="bg-surface font-sans text-ink antialiased">
    <div class="nav-bar" aria-hidden="true"></div>
    @include('partials.status-bar')
    {{-- $wide: the page manages its own width (auth split screen). --}}
    <main @class(['flex min-h-dvh flex-col', 'focus-col' => ! ($wide ?? false), 'px-5 py-6' => $padded ?? true])>
        @yield('content')
    </main>
    @include('partials.toast')
    @stack('overlays')
</body>
</html>
