@php
    $tabs = [
        'training' => ['dumbbell', __('Latihan')],
        'custom' => ['pencil', __('Custom')],
        'exercises' => ['book', __('Gerakan')],
        'report' => ['chart', __('Laporan')],
        'me' => ['user', __('Saya')],
    ];
@endphp
<nav class="vt-nav fixed inset-x-0 bottom-0 z-40 mx-auto max-w-[480px] border-t border-line bg-card/95 pb-[env(safe-area-inset-bottom)] backdrop-blur" aria-label="{{ __('Navigasi utama') }}">
    <ul class="grid grid-cols-5">
        @foreach ($tabs as $route => [$icon, $label])
            @php($active = request()->routeIs($route, $route.'.*'))
            <li>
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                   @class(['flex h-14 flex-col items-center justify-center gap-0.5 text-[11px] font-medium transition-colors', 'text-primary-ink' => $active, 'text-muted active:text-ink' => ! $active])>
                    <x-icon :name="$icon" class="size-6" :duo="$active" :stroke="$active ? 2 : 1.7" />
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
