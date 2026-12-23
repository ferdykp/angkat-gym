<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title ?? null])
</head>
<body class="bg-surface font-sans text-ink antialiased">
    <div class="nav-bar" aria-hidden="true"></div>
    <div class="mx-auto max-w-[480px]">@include('partials.status-bar')</div>
    <main class="mx-auto flex min-h-dvh max-w-[480px] flex-col {{ $padded ?? true ? 'px-5 py-6' : '' }}">
        @yield('content')
    </main>
    @include('partials.toast')
    @stack('overlays')
</body>
</html>
