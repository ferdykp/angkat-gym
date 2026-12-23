{{-- Desktop (≥1024px) navigation; phones and tablets use the floating tab bar. --}}
@php
    $items = [
        ['training', 'home', __('Home')],
        ['custom', 'layers', __('Plans')],
        ['exercises', 'book', __('Library')],
        ['report', 'chart', __('Stats')],
        ['me', 'user', __('Profile')],
    ];
@endphp
<aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-line bg-card px-5 py-7 lg:flex" aria-label="{{ __('Main navigation') }}">
    <a href="{{ route('training') }}" class="px-2"><x-logo /></a>
    <button type="button" x-data class="btn-ember mt-8 w-full" @click="$dispatch('start-open')">
        <x-icon name="play" class="size-5" :duo="true" :stroke="2.2" /> {{ __('Start workout') }}
    </button>
    <nav class="mt-8 space-y-1">
        @foreach ($items as [$route, $icon, $label])
            @php
                $active = request()->routeIs($route, $route.'.*');
            @endphp
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
               @class(['flex h-12 items-center gap-3 rounded-full px-4 font-display text-[17px] font-bold tracking-wide uppercase transition-colors', 'bg-ink text-surface' => $active, 'text-muted hover:bg-field hover:text-ink' => ! $active])>
                <x-icon :name="$icon" class="size-5" :duo="$active" :stroke="$active ? 2 : 1.8" /> {{ $label }}
            </a>
        @endforeach
    </nav>
    @auth
        <a href="{{ route('me') }}" class="mt-auto flex items-center gap-3 rounded-[22px] bg-field p-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ember font-display text-lg font-extrabold text-on-ember " aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="min-w-0"><span class="block font-semibold break-words">{{ auth()->user()->name }}</span><span class="block text-xs break-all text-muted">{{ auth()->user()->email }}</span></span>
        </a>
    @endauth
</aside>
