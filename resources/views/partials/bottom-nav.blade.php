@php
    $tabs = [
        'training' => ['dumbbell', __('Latihan')],
        'custom' => ['pencil', __('Custom')],
        'exercises' => ['list', __('Gerakan')],
        'report' => ['chart', __('Laporan')],
        'me' => ['user', __('Saya')],
    ];
@endphp
<nav class="fixed inset-x-0 bottom-0 z-40 mx-auto max-w-[480px] border-t border-line bg-card/90 pb-[env(safe-area-inset-bottom)] backdrop-blur-xl"
     aria-label="{{ __('Navigasi utama') }}">
    <ul class="grid grid-cols-5">
        @foreach ($tabs as $route => [$icon, $label])
            @php($active = request()->routeIs($route, $route.'.*'))
            <li>
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                   class="flex flex-col items-center gap-0.5 pt-2 pb-1.5 text-[11px] font-medium transition {{ $active ? 'text-primary' : 'text-muted' }}">
                    <span class="flex h-7 w-12 items-center justify-center rounded-full transition {{ $active ? 'bg-primary-soft' : '' }}">
                        <x-icon :name="$icon" class="size-[22px]" />
                    </span>
                    {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
