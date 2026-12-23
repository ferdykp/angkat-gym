@php
    $tab = fn ($route, $icon, $label) => compact('route', 'icon', 'label');
    $left = [$tab('training', 'home', __('Home')), $tab('custom', 'layers', __('Plans'))];
    $right = [$tab('exercises', 'book', __('Library')), $tab('report', 'chart', __('Stats'))];
@endphp
{{-- Floating dark capsule; the ember button in the middle starts any workout from anywhere. --}}
<nav class="vt-nav fixed inset-x-0 bottom-0 z-40 mx-auto max-w-[480px] px-4 lg:hidden pb-[max(0.75rem,env(safe-area-inset-bottom))]" aria-label="{{ __('Main navigation') }}">
    <ul class="grid h-[68px] grid-cols-5 items-center rounded-full bg-night px-2 text-[#F5F2EC] shadow-[0_18px_40px_-18px_rgb(0_0_0/0.7)] ring-1 ring-white/10">
        @foreach ([...$left, null, ...$right] as $t)
            @if ($t === null)
                <li class="flex justify-center">
                    <button type="button" x-data @click="$dispatch('start-open')" aria-label="{{ __('Start workout') }}"
                            class="flex size-14 items-center justify-center rounded-full bg-ember text-night transition duration-200 active:scale-90">
                        <x-icon name="play" class="size-6" :duo="true" :stroke="2.2" />
                    </button>
                </li>
            @else
                @php $active = request()->routeIs($t['route'], $t['route'].'.*'); @endphp
                <li>
                    <a href="{{ route($t['route']) }}" @if ($active) aria-current="page" @endif
                       @class(['flex flex-col items-center gap-1 text-[11px] font-semibold tracking-wider uppercase transition-colors', 'text-ember' => $active, 'text-white/55 active:text-white' => ! $active])>
                        <x-icon :name="$t['icon']" class="size-6" :duo="$active" :stroke="$active ? 2 : 1.7" />
                        {{ $t['label'] }}
                    </a>
                </li>
            @endif
        @endforeach
    </ul>
</nav>
