@php
    $tabs = [
        'training' => ['dumbbell', __('Latihan')],
        'custom' => ['pencil', __('Custom')],
        'exercises' => ['list', __('Gerakan')],
        'report' => ['chart', __('Laporan')],
        'me' => ['user', __('Saya')],
    ];
@endphp
<nav class="vt-nav fixed inset-x-0 bottom-0 z-40 mx-auto max-w-[480px] px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]" aria-label="{{ __('Navigasi utama') }}">
    <ul class="glass grid grid-cols-5 rounded-[26px] p-1.5">
        @foreach ($tabs as $route => [$icon, $label])
            @php($active = request()->routeIs($route, $route.'.*'))
            <li>
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                   class="group flex flex-col items-center gap-0.5 rounded-[20px] py-1.5 text-[10.5px] font-semibold transition duration-200 active:scale-95 {{ $active ? 'text-primary' : 'text-muted hover:text-ink' }}">
                    <span @class(['flex h-8 w-12 items-center justify-center rounded-2xl transition duration-300', 'grad text-white shadow-[var(--app-glow)]' => $active])>
                        <x-icon :name="$icon" class="size-[21px]" />
                    </span>
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
