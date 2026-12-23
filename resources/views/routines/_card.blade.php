{{-- Routine card for the Program tab. Plan days show their number as an outlined scoreboard digit. --}}
@php
    $items = $routine->items;
    $plan = $routine->day_index !== null;
    $muscles = $items->flatMap(fn ($i) => $i->exercise->muscles->where('pivot.role', 'primary'))->unique('id')->take(3)->map->label()->join(' · ');
@endphp
<article x-data @class(['card relative flex gap-3 p-4 min-[360px]:gap-4', 'ring-2 ring-ember' => $next ?? false])>
    <a href="{{ route('routines.show', $routine) }}" class="flex min-w-0 flex-1 gap-3 min-[360px]:gap-4">
        <span class="hidden w-14 shrink-0 flex-col items-center justify-center rounded-2xl bg-field py-3 min-[360px]:flex">
            @if ($plan)
                <span class="kicker text-[10px]">{{ __('Day') }}</span>
                <span class="display text-[34px]">{{ $routine->day_index + 1 }}</span>
            @else
                <x-icon name="pencil" class="size-6" :duo="true" />
            @endif
        </span>
        <span class="min-w-0 flex-1 py-0.5">
            <span class="kicker block text-[11px] min-[360px]:hidden">{{ $plan ? __('Day :n', ['n' => $routine->day_index + 1]) : __('Custom') }}</span>
            @if ($next ?? false)<span class="kicker block text-[11px] text-accent">{{ __('Up next') }}</span>@endif
            <span class="block display text-[26px] break-words">{{ $plan ? \Illuminate\Support\Str::after($routine->name, '· ') : $routine->name }}</span>
            <span class="block mt-1 text-[13px] text-muted break-words">{{ $muscles ?: __('No exercises yet') }}</span>
            <span class="mt-2 flex gap-3 text-[13px] text-muted">
                <span class="flex items-center gap-1"><x-icon name="dumbbell" class="size-4" /><span class="num text-[15px] text-ink">{{ $items->count() }}</span></span>
                <span class="flex items-center gap-1"><x-icon name="layers" class="size-4" /><span class="num text-[15px] text-ink">{{ $items->sum('target_sets') }}</span></span>
                <span class="flex items-center gap-1"><x-icon name="clock" class="size-4" /><span class="num text-[15px] text-ink">{{ $routine->estimatedMinutes() }}'</span></span>
            </span>
        </span>
    </a>
    <button type="button" class="flex size-12 shrink-0 items-center justify-center self-center rounded-full bg-ember text-on-ember active:scale-90" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($items->isEmpty())
            aria-label="{{ __('Start :name', ['name' => $routine->name]) }}"><x-icon name="play" class="size-5" :duo="true" :stroke="2.2" /></button>
</article>
