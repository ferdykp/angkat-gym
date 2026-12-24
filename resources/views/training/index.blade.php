@extends('layouts.app', ['title' => __('Home')])

@php
    use App\Support\Units;
    use Illuminate\Support\Str;

    $hour = \App\Support\Clock::now()->hour;
    $greeting = $hour < 11 ? __('Good morning') : ($hour < 18 ? __('Good afternoon') : __('Good evening'));
    $firstName = Str::of($user->name)->before(' ');
    $volumes = array_column($weekly, 'volume');
    $thisWeek = end($volumes) ?: 0;
    $lastWeek = $volumes[count($volumes) - 2] ?? 0;
    $delta = $lastWeek > 0 ? round(($thisWeek - $lastWeek) / $lastWeek * 100) : null;
    // Sparkline in a 100×32 box; flat line when there is no data yet.
    $max = max($volumes ?: [0]) ?: 1;
    $points = collect($volumes)->values()->map(fn ($v, $i) => round($i * 100 / max(1, count($volumes) - 1), 1).','.round(30 - $v / $max * 26, 1))->join(' ');
    $resume = fn ($label) => '<span class="kicker flex items-center gap-2 text-ember"><span class="live-dot size-2 rounded-full bg-ember"></span>'.e($label).'</span>';
@endphp

@section('content')
    <x-page-header :kicker="$greeting.' · '.\App\Support\Clock::now()->translatedFormat('l, j M')" :title="__('Hi, :name', ['name' => $firstName])" :avatar="true" />

    @include('partials.install-banner')

    <div class="lg:grid lg:grid-cols-12 lg:gap-8">
        <div class="lg:col-span-7">
            {{-- Hero: an open session wins; otherwise the suggested next workout. --}}
            <div class="mb-3" x-data="{ local: null, gone: false }"
                 x-init="local = (await openSessions())[0] ?? null; @if ($open) gone = await pendingDelete(@js($open->client_uuid)) @endif">
                @if ($open)
                    <a href="{{ route('workouts.session', ['id' => $open->client_uuid]) }}" x-show="!gone" class="card-night mb-3 flex items-center gap-4 p-5">
                        <span class="min-w-0 flex-1">{!! $resume($open->status->value === 'paused' ? __('Paused') : __('In progress')) !!}<span class="block display mt-2 text-[34px] break-words">{{ $open->name }}</span></span>
                        <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-ember text-night"><x-icon name="play" class="size-6" :duo="true" :stroke="2.2" /></span>
                    </a>
                @else
                    <template x-if="local">
                        <a :href="'/session?id=' + local.uuid" class="card-night mb-3 flex items-center gap-4 p-5">
                            <span class="min-w-0 flex-1">{!! $resume(__('Paused')) !!}<span class="block display mt-2 text-[34px] break-words" x-text="local.name"></span></span>
                            <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-ember text-night"><x-icon name="play" class="size-6" :duo="true" :stroke="2.2" /></span>
                        </a>
                    </template>
                @endif

                @if ($next)
                    @php $items = $next->items; @endphp
                    <section class="card-ember p-5 pb-4" @if ($open) x-show="gone" @else x-show="!local" @endif>
                        <span class="plate -top-20 -right-16 size-56 text-on-ember" aria-hidden="true"></span>
                        <a href="{{ route('routines.show', $next) }}" class="relative block">
                            <p class="kicker text-on-ember/60">{{ __('Next workout') }}@if ($next->day_index !== null) · {{ __('Day :n', ['n' => $next->day_index + 1]) }}@endif</p>
                            <h2 class="display mt-2 text-d1">{{ Str::after($next->name, '· ') }}</h2>
                            <div class="mt-4 flex gap-5">
                                @foreach ([[$items->count(), __('exercises')], [$items->sum('target_sets'), 'set'], ['±'.$next->estimatedMinutes(), __('minutes')]] as [$n, $l])
                                    <p><span class="num block text-[28px] leading-none">{{ $n }}</span><span class="text-[13px] font-medium text-on-ember/60">{{ $l }}</span></p>
                                @endforeach
                            </div>
                        </a>
                        @if ($items->isNotEmpty())
                            <div class="relative mt-5 flex items-center" aria-hidden="true">
                                @foreach ($items->take(5) as $item)
                                    <span class="-mr-3 size-11 overflow-hidden rounded-full bg-white ring-[3px] ring-ember">
                                        @if ($src = $item->exercise->thumbnailUrl())<img src="{{ $src }}" alt="" loading="lazy" class="size-full object-cover">@endif
                                    </span>
                                @endforeach
                                @if ($items->count() > 5)<span class="num flex size-11 items-center justify-center rounded-full bg-night text-sm text-ember ring-[3px] ring-ember">+{{ $items->count() - 5 }}</span>@endif
                            </div>
                        @endif
                        <button type="button" class="btn-ink relative mt-5 w-full" @click="startWorkout(@js($next->sessionTemplate()))" @disabled($items->isEmpty())>
                            {{ __('Start workout') }} <x-icon name="arrow-right" class="size-5" :stroke="2.4" />
                        </button>
                    </section>
                @endif
            </div>
            <button type="button" x-data class="mb-7 flex h-11 w-full items-center justify-center gap-1.5 font-display text-[15px] font-bold tracking-wide text-muted uppercase " @click="startWorkout(null)">
                <x-icon name="plus" class="size-4" :stroke="2.4" /> {{ __('Free workout') }}
            </button>
            {{-- Recovery: which routine fits the muscles that are rested (WorkoutStats::recovery) --}}
            @if ($recovery)
                @php $recovering = collect($recovery)->filter(fn ($v) => $v >= 0.5)->keys()->map(fn ($s) => $muscleLabels[$s] ?? $s); @endphp
                <a href="{{ route('report') }}#recovery" class="card mb-7 flex items-center gap-4 p-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-field"><x-icon name="heart" class="size-5 text-accent" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="kicker block text-[11px]">{{ __('Recovery') }}</span>
                        <span class="block font-semibold break-words">{{ $suggested ? __('Good fit today: :name', ['name' => Str::after($suggested->name, '· ')]) : __('Most of your program is still recovering') }}</span>
                        @if ($recovering->isNotEmpty())<span class="block text-[13px] text-muted break-words">{{ __('Still recovering') }}: {{ $recovering->join(', ') }}</span>@endif
                    </span>
                    <x-icon name="chevron-right" class="size-4 shrink-0 text-muted" />
                </a>
            @endif
            {{-- Program --}}
            <div class="mb-3 flex items-baseline justify-between px-1">
                <h2 class="kicker">{{ __('Your program') }}</h2>
                <a href="{{ route('custom') }}" class="kicker flex items-center gap-0.5 text-ink">{{ __('All') }} <x-icon name="chevron-right" class="size-4" :stroke="2.4" /></a>
            </div>
            @if ($plan->isEmpty())
                <x-empty-state icon="calendar" :title="__('No active plan')" :text="__('Regenerate a plan from your profile, or start a free workout.')">
                    <form method="POST" action="{{ route('me.plan.regenerate') }}">@csrf<button class="btn-ember w-full">{{ __('Create plan') }}</button></form>
                </x-empty-state>
            @else
                <div class="mb-8 grid gap-3 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                    @foreach ($plan as $routine)
                        @include('routines._card', ['routine' => $routine, 'next' => $next?->is($routine)])
                    @endforeach
                </div>
            @endif
        </div>
        <div class="lg:col-span-5">
            {{-- Bento --}}
            <section class="mb-8 grid grid-cols-2 gap-3 md:grid-cols-4 lg:sticky lg:top-10 lg:grid-cols-2">
                <div class="card col-span-2 p-5 md:col-span-4 lg:col-span-2">
                    <div class="flex items-end justify-between">
                        <div><p class="kicker">{{ __('This week') }}</p><p class="mt-1.5"><span class="stat text-d2">{{ $week['count'] }}</span><span class="num text-2xl text-muted">/{{ $week['goal'] }}</span> <span class="text-sm text-muted">{{ __('sessions') }}</span></p></div>
                        <p class="text-right text-[13px] text-muted"><span class="num block text-xl text-ink">{{ $week['week_minutes'] }}</span>{{ __('minutes') }}</p>
                    </div>
                    <ol class="mt-4 grid grid-cols-7 gap-2 text-center">
                        @foreach ($week['days'] as $day)
                            <li>
                                <span @class(['mx-auto flex h-16 w-full max-w-12 items-end justify-center rounded-full pb-2', 'bg-ember text-on-ember' => $day['trained'], 'bg-field' => ! $day['trained'], 'ring-2 ring-ink ring-inset' => $day['today'] && ! $day['trained']])>
                                    @if ($day['trained'])<x-icon name="check" class="size-4" :stroke="3" /><span class="sr-only">{{ __('Training') }}</span>@endif
                                </span>
                                <span @class(['mt-1.5 block text-xs font-semibold tracking-wider uppercase', 'text-ink' => $day['today'], 'text-muted' => ! $day['today']])>{{ $day['label'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="card-night p-5">
                    <x-icon name="flame" class="size-7 text-[#F2B705]" :duo="true" />
                    <p class="stat mt-4 text-d2">{{ $week['streak_weeks'] }}</p>
                    <p class="mt-1 text-[13px] text-white/60">{{ __('week streak') }}</p>
                </div>
                <a href="{{ route('report') }}#records" class="card p-5">
                    <x-icon name="trophy" class="size-7 text-gold" :duo="true" />
                    <p class="stat mt-4 text-d2">{{ $records }}</p>
                    <p class="mt-1 text-[13px] text-muted">{{ __('records in 30 days') }}</p>
                </a>

                <a href="{{ route('report') }}" class="card col-span-2 flex items-end gap-4 p-5">
                    <div class="min-w-0">
                        <p class="kicker">{{ __('Volume this week') }}</p>
                        <p class="stat mt-2">{{ Units::volume($thisWeek) }}</p>
                        @if ($delta !== null)
                            <p @class(['mt-1.5 flex items-center gap-1 text-[13px] font-semibold', 'text-accent' => $delta >= 0, 'text-gold' => $delta < 0])>
                                <x-icon name="trending-up" class="size-4 {{ $delta < 0 ? 'rotate-90' : '' }}" :stroke="2.2" />{{ $delta >= 0 ? '+' : '' }}{{ $delta }}% {{ __('vs last week') }}
                            </p>
                        @endif
                    </div>
                    <svg viewBox="0 0 100 32" class="h-14 min-w-0 flex-1 overflow-visible" preserveAspectRatio="none" aria-hidden="true">
                        <polyline points="{{ $points }}" fill="none" stroke="var(--map-on)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                    </svg>
                </a>

                @if ($nutrition)
                    <a href="{{ route('nutrition') }}" class="card col-span-2 p-5 md:col-span-4 lg:col-span-2">
                        <div class="flex items-start justify-between gap-3">
                            <div><p class="kicker">{{ __('Daily fuel') }}</p><p class="mt-1.5"><span class="stat text-d2">{{ Units::number($nutrition['target']) }}</span> <span class="text-sm text-muted">kcal</span></p></div>
                            <span class="flex size-10 items-center justify-center rounded-full bg-field"><x-icon name="flame" class="size-5 text-accent" :duo="true" /></span>
                        </div>
                        <dl class="mt-4 grid grid-cols-3 gap-2">
                            @foreach ([[__('Protein'), $nutrition['protein'], 'bg-ember'], [__('Carbs'), $nutrition['carbs'], 'bg-ink'], [__('Fat'), $nutrition['fat'], 'bg-[#F2B705]']] as [$label, $grams, $dot])
                                <div class="rounded-2xl bg-field px-3 py-2.5"><dt class="kicker flex items-center gap-1.5 text-[11px]"><span class="size-2 rounded-full {{ $dot }}"></span>{{ $label }}</dt><dd class="num mt-1 text-xl">{{ $grams }} g</dd></div>
                            @endforeach
                        </dl>
                    </a>
                @endif
            </section>
        </div>
    </div>
@endsection
