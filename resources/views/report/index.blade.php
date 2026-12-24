@extends('layouts.app', ['title' => __('Stats')])

@php
    use App\Support\Clock;
    use App\Support\Units;
    $unit = $profile->weight_unit;
    $f = $unit === 'lbs' ? Units::LBS_PER_KG : 1;
    $latestWeight = end($bodyWeight) ?: null;
    $firstDay = $month->copy()->startOfMonth();
    $offset = ($firstDay->dayOfWeek - $profile->week_starts_on + 7) % 7;
    $weekdays = collect(range(0, 6))->map(fn ($i) => now()->startOfWeek($profile->week_starts_on)->addDays($i)->translatedFormat('D'));
@endphp

@section('content')
    @php
        $vols = array_column($weekly, 'volume');
        $vmax = max($vols ?: [0]) ?: 1;
    @endphp
    <x-page-header :kicker="__('Stats & records')" :title="__('Stats')" :avatar="true" />

    @if ($totals['workouts'] === 0)
        <div class="mb-6"><x-empty-state icon="chart" :title="__('No training data yet')" :text="__('Finish your first workout; charts, records and the muscle heatmap will show up here.')">
            <a href="{{ route('training') }}" class="btn-ember w-full">{{ __('Start training') }}</a>
        </x-empty-state></div>
    @endif

    <div class="lg:grid lg:grid-cols-2 lg:items-start lg:gap-8">
        <div>
            {{-- Hero: lifetime volume + last 8 weeks --}}
            <section class="card-night mb-3 p-5">
                <span class="plate -top-20 -right-20 size-56 text-ember" aria-hidden="true"></span>
                <p class="kicker relative text-white/50">{{ __('Total volume') }}</p>
                <p class="display relative mt-2 text-d1 ">{{ Units::number($totals['volume'] * $f) }}<span class="ml-2 text-2xl text-white/50">{{ $unit }}</span></p>
                <div class="relative mt-5 flex h-24 items-end gap-1 min-[360px]:gap-1.5" role="img" aria-label="{{ __('Weekly volume') }}">
                    @foreach ($weekly as $i => $w)
                        <div class="flex min-w-0 flex-1 flex-col items-center gap-1.5">
                            <span @class(['w-full max-w-7 rounded-full', 'bg-ember' => $loop->last, 'bg-white/20' => ! $loop->last]) style="height: {{ max(6, round($w['volume'] / $vmax * 72)) }}px"></span>
                            <span class="text-[9px] font-semibold text-white/60 uppercase min-[360px]:text-[10px] min-[360px]:tracking-wider">{{ $loop->last ? __('Now') : \Illuminate\Support\Carbon::parse($w['week'])->translatedFormat('j/n') }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
            <dl class="mb-8 grid grid-cols-3 gap-2">
                @foreach ([['dumbbell', __('Workouts'), $totals['workouts']], ['clock', __('Minutes'), Units::number($totals['minutes'])], ['flame', __('Streak'), $week['streak_weeks'].' '.__('wk')]] as [$icon, $label, $value])
                    <div class="card p-4"><dt class="kicker flex items-center gap-1 text-[11px]"><x-icon :name="$icon" class="size-3.5" />{{ $label }}</dt><dd class="stat mt-2 text-[28px]">{{ $value }}</dd></div>
                @endforeach
            </dl>

            <a href="{{ route('report.recap') }}" class="card mb-8 flex items-center gap-4 p-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-field"><x-icon name="sparkle" class="size-5 text-accent" /></span>
                <span class="min-w-0 flex-1"><span class="block font-semibold">{{ __('Monthly recap') }}</span><span class="block text-[13px] text-muted">{{ __('Your month in numbers, ready to share') }}</span></span>
                <x-icon name="chevron-right" class="size-4 text-muted" />
            </a>

            {{-- This week --}}
            <h2 class="section-title"><x-icon name="calendar" class="size-4" />{{ __('This week') }}</h2>
            <section class="card mb-8 p-5">
                <ol class="grid grid-cols-7 gap-2 text-center">
                    @foreach ($week['days'] as $day)
                        <li>
                            <span @class(['num mx-auto flex h-14 w-full max-w-12 items-end justify-center rounded-full pb-2 text-sm', 'bg-ember text-on-ember' => $day['trained'], 'bg-field text-muted' => ! $day['trained'], 'ring-2 ring-ink ring-inset' => $day['today'] && ! $day['trained']])>{{ $day['day'] }}</span>
                            <span @class(['mt-1.5 block text-xs font-semibold tracking-wider uppercase', 'text-ink' => $day['today'], 'text-muted' => ! $day['today']])>{{ $day['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
                <dl class="mt-5 grid grid-cols-3 items-end gap-2 border-t border-line pt-4 text-center">
                    <div><dt class="kicker text-[11px]">{{ __('min today') }}</dt><dd class="stat mt-1 text-[26px]">{{ $week['today_minutes'] }}</dd></div>
                    <div><dt class="kicker text-[11px]">{{ __('min this week') }}</dt><dd class="stat mt-1 text-[26px]">{{ $week['week_minutes'] }}</dd></div>
                    <div><dt class="kicker text-[11px]">{{ __('average') }}</dt><dd class="stat mt-1 text-[26px]">{{ $week['avg_weekly_minutes'] }}</dd></div>
                </dl>
            </section>

            {{-- Body weight --}}
            <section class="mb-8" x-data="{ add: false }">
                <div class="mb-3 flex items-center justify-between px-1">
                    <h2 class="kicker flex items-center gap-1.5"><x-icon name="scale" class="size-4" />{{ __('Body weight') }}</h2>
                    <button type="button" class="btn-ember btn-sm -my-2 h-9" @click="add = true"><x-icon name="plus" class="size-4" /> {{ __('Log') }}</button>
                </div>
                <div class="card p-5">
                    @if ($latestWeight)
                        <p class="mb-4"><span class="stat text-d2">{{ Units::weight($latestWeight['weight'], $unit) }}</span>@if ($latestWeight['bmi']) <span class="text-sm text-muted">· BMI {{ Units::number($latestWeight['bmi'], 1) }}</span>@endif</p>
                    @endif
                    @if (count($bodyWeight) > 1)
                        <div class="h-40" x-data="chart(@js(['type' => 'line', 'labels' => array_map(fn ($m) => \Illuminate\Support\Carbon::parse($m['date'])->translatedFormat('j M'), $bodyWeight), 'datasets' => [['label' => $unit, 'data' => array_map(fn ($m) => round($m['weight'] * $f, 1), $bodyWeight)]]]))"><canvas x-ref="canvas" role="img" aria-label="{{ __('Body weight') }}"></canvas></div>
                    @else
                        <p class="text-sm text-muted">{{ __('Log your weight regularly to see the trend.') }}</p>
                    @endif
                </div>
                <x-sheet show="add" :title="__('Log body weight')">
                    <form method="POST" action="{{ route('body-measurements.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="unit" value="{{ $unit }}">
                        <div class="flex items-end gap-3">
                            <div class="flex-1"><x-input name="weight" type="number" step="0.1" inputmode="decimal" :label="__('Weight').' ('.$unit.')'" :value="$latestWeight ? round($latestWeight['weight'] * $f, 1) : null" required /></div>
                            <div class="flex-1"><x-input name="measured_on" type="date" :label="__('Date')" :value="Clock::now()->toDateString()" :max="Clock::now()->toDateString()" /></div>
                        </div>
                        <button class="btn-ember w-full">{{ __('Save') }}</button>
                    </form>
                </x-sheet>
            </section>

            {{-- Records: one row per exercise, newest first --}}
            @php
                $recordGroups = $records->groupBy('exercise_id');
            @endphp
            <h2 id="records" class="section-title"><x-icon name="trophy" class="size-4 text-gold" :duo="true" />{{ __('Records in the last 30 days') }}</h2>
            <div class="list-group mb-8">
                @forelse ($recordGroups->take(8) as $group)
                    @php $first = $group->first(); @endphp
                    <a href="{{ route('exercises.show', $first->exercise_id) }}?tab=history" class="list-row">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gold/15 text-gold"><x-icon name="trophy" class="size-5" :duo="true" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-medium break-words">{{ $first->exercise->name }}</span>
                            <span class="block text-[13px] text-muted tabular-nums break-words">{{ $group->map(fn ($pr) => $pr->type->label().' '.$pr->type->format($pr->value, $unit))->join(' · ') }}</span>
                        </span>
                        <span class="shrink-0 text-[13px] text-muted">{{ Clock::local($group->max('achieved_at'))->translatedFormat('j M') }}</span>
                    </a>
                @empty
                    <p class="px-4 py-4 text-sm text-muted">{{ __('No new records yet. Add a little weight or a rep at a time!') }}</p>
                @endforelse
                @if ($recordGroups->count() > 8)
                    <p class="px-4 py-3 text-[13px] text-muted">{{ __('+:n more exercises with new records', ['n' => $recordGroups->count() - 8]) }}</p>
                @endif
            </div>

            {{-- Plateau watch: no e1RM progress for 3+ weeks --}}
            @if ($plateaus)
                <h2 id="plateaus" class="section-title"><x-icon name="trending-up" class="size-4" />{{ __('Plateau watch') }}</h2>
                <div class="list-group mb-2">
                    @foreach ($plateaus as $p)
                        <a href="{{ route('exercises.show', $p['exercise']) }}?tab=history" class="list-row">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-field text-gold"><x-icon name="alert" class="size-5" /></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-medium break-words">{{ $p['exercise']->name }}</span>
                                <span class="block text-[13px] text-muted tabular-nums break-words">{{ __('e1RM peak :best, :weeks wk ago · since then :recent', ['best' => Units::weight($p['best'], $unit), 'weeks' => $p['weeks'], 'recent' => Units::weight($p['recent'], $unit)]) }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
                <p class="mb-8 px-1 text-[13px] text-muted">{{ __('Try a lighter week (about −10%), a different rep range or a close variation, then build back up.') }}</p>
            @endif
        </div>
        <div>
            {{-- Recovery: what was trained in the last 72 h --}}
            @php
                $recovering = collect($recovery)->filter(fn ($v) => $v >= 0.5)->keys();
                $ready = collect(\App\Services\WorkoutStats::MAIN_MUSCLES)->filter(fn ($m) => ($recovery[$m] ?? 0) < 0.25);
            @endphp
            <h2 id="recovery" class="section-title"><x-icon name="heart" class="size-4" />{{ __('Recovery') }}</h2>
            <section class="card mb-8 p-5">
                <x-body-map :values="$recovery" class="mx-auto max-w-[270px]" />
                <p class="mt-3 text-center text-[13px] text-muted">{{ __('Brighter = trained more recently (last 72 hours).') }}</p>
                <dl class="mt-4 space-y-3 border-t border-line pt-4">
                    @foreach ([[__('Still recovering'), $recovering, 'bg-ember/20'], [__('Ready to train'), $ready, 'bg-field']] as [$label, $list, $chip])
                        @if ($list->isNotEmpty())
                            <div>
                                <dt class="kicker text-[11px]">{{ $label }}</dt>
                                <dd class="mt-1.5 flex flex-wrap gap-1.5">@foreach ($list as $slug)<span class="rounded-full {{ $chip }} px-3 py-1 text-sm">{{ $muscleLabels[$slug] ?? $slug }}</span>@endforeach</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
                @if ($suggested)
                    <a href="{{ route('routines.show', $suggested) }}" class="mt-4 flex items-center gap-3 rounded-[20px] bg-field p-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ink text-surface"><x-icon name="play" class="size-4" :duo="true" /></span>
                        <span class="min-w-0 flex-1"><span class="kicker block text-[11px]">{{ __('Good fit today') }}</span><span class="block font-semibold break-words">{{ $suggested->name }}</span></span>
                        <x-icon name="chevron-right" class="size-4 text-muted" />
                    </a>
                @endif
            </section>

            {{-- Muscle frequency --}}
            <section class="mb-8" x-data="{ range: 7 }">
                <div class="mb-3 flex items-center justify-between px-1">
                    <h2 class="kicker flex items-center gap-1.5"><x-icon name="body" class="size-4" />{{ __('Muscle frequency') }}</h2>
                    <div class="segmented w-36 shrink-0 text-[13px]" role="radiogroup" aria-label="{{ __('Range') }}">
                        @foreach ([7, 30] as $r)
                            <button type="button" role="radio" class="seg h-8" :class="range === {{ $r }} && 'seg-on'" :aria-checked="range === {{ $r }}" @click="range = {{ $r }}">{{ $r }} {{ __('days') }}</button>
                        @endforeach
                    </div>
                </div>
                <div class="card p-5">
                    @foreach ([7 => [$intensity7, $muscles7], 30 => [$intensity30, $muscles30]] as $days => [$intensity, $sets])
                        <div x-show="range === {{ $days }}" @if ($days === 30) x-cloak @endif>
                            <x-body-map :values="$intensity" class="mx-auto max-w-[270px]" />
                            <div class="mt-4 flex items-center justify-center gap-1.5 text-[11px] text-muted" aria-hidden="true">
                                <span>{{ __('Less') }}</span>
                                @foreach ([30, 55, 80, 100] as $p)<span class="h-2 w-6 rounded-full" style="background: color-mix(in srgb, var(--map-on) {{ $p }}%, var(--map-muscle))"></span>@endforeach
                                <span>{{ __('More') }}</span>
                            </div>
                            @if ($sets)
                                <ul class="mt-5 space-y-2.5 border-t border-line pt-4">
                                    @php $top = max($sets); @endphp
                                    @foreach (array_slice($sets, 0, 6, true) as $slug => $count)
                                        <li class="grid grid-cols-[6.5rem_1fr_2.5rem] items-center gap-3 text-sm">
                                            <span class="block text-muted break-words">{{ $muscleLabels[$slug] ?? $slug }}</span>
                                            <span class="h-2 overflow-hidden rounded-full bg-field"><span class="block h-full rounded-full bg-[var(--map-on)]" style="width: {{ round($count / $top * 100) }}%"></span></span>
                                            <span class="num text-right text-[15px]">{{ Units::number($count, 1) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-4 text-center text-sm text-muted">{{ __('No sets in this range yet.') }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Weekly sets vs the common 10–20 range; bar scale 0–25 sets --}}
            @php
                $scale = 25;
                $low = collect($targets)->where('status', 'low')->pluck('slug')->map(fn ($s) => $muscleLabels[$s] ?? $s);
            @endphp
            <h2 class="section-title"><x-icon name="layers" class="size-4" />{{ __('Weekly sets per muscle') }}</h2>
            <section class="card mb-8 p-5">
                <p class="mb-4 text-[13px] text-muted">{{ __('Last 7 days. The shaded zone is the common range of :min–:max working sets per week.', ['min' => 10, 'max' => 20]) }}</p>
                <ul class="space-y-2.5">
                    @foreach ($targets as $t)
                        <li class="grid grid-cols-[6.5rem_1fr_2.5rem] items-center gap-3 text-sm">
                            <span class="block text-muted break-words">{{ $muscleLabels[$t['slug']] ?? $t['slug'] }}</span>
                            <span class="relative h-2.5 rounded-full bg-field" title="{{ ['low' => __('Below range'), 'ok' => __('In range'), 'high' => __('Above range')][$t['status']] }}">
                                <span class="absolute inset-y-0 rounded-full bg-ember/20" style="left: {{ 10 / $scale * 100 }}%; width: {{ 10 / $scale * 100 }}%"></span>
                                <span @class(['absolute inset-y-0 left-0 rounded-full', 'bg-muted/60' => $t['status'] === 'low', 'bg-ember' => $t['status'] === 'ok', 'bg-gold' => $t['status'] === 'high']) style="width: {{ min(100, $t['sets'] / $scale * 100) }}%"></span>
                            </span>
                            <span class="num text-right text-[15px]">{{ Units::number($t['sets'], 1) }}<span class="sr-only"> · {{ ['low' => __('Below range'), 'ok' => __('In range'), 'high' => __('Above range')][$t['status']] }}</span></span>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-[11px] text-muted" aria-hidden="true">
                    <span class="flex items-center gap-1.5"><span class="h-2 w-5 rounded-full bg-muted/60"></span>{{ __('Below range') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-5 rounded-full bg-ember"></span>{{ __('In range') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-5 rounded-full bg-gold"></span>{{ __('Above range') }}</span>
                </div>
                @if ($totals['workouts'] && $low->isNotEmpty())
                    <p class="mt-4 border-t border-line pt-4 text-sm">{{ __('Needs more this week: :list', ['list' => $low->join(', ')]) }}</p>
                @endif
            </section>

            {{-- Exercise progress --}}
            @if ($exercises->isNotEmpty())
                <section class="mb-8" x-data="{
                    id: {{ $exercises->first()->id }}, data: null, f: {{ $f }},
                    async load() {
                        this.data = await (await fetch('/api/exercises/' + this.id + '/history', { headers: { Accept: 'application/json' } })).json();
                        const s = [...this.data.sessions].reverse();
                        const labels = s.map(x => x.label);
                        dispatchEvent(new CustomEvent('chart-update', { detail: { name: 'e1rm', labels, datasets: [{ data: s.map(x => Math.round(x.e1rm * this.f * 10) / 10) }] } }));
                        dispatchEvent(new CustomEvent('chart-update', { detail: { name: 'volume', labels, datasets: [{ data: s.map(x => Math.round(x.volume * this.f)) }] } }));
                    }
                }" x-init="$nextTick(() => load())">
                     <h2 class="section-title"><x-icon name="trending-up" class="size-4" />{{ __('Exercise progress') }}</h2>
                    <div class="card p-5">
                        <select class="input mb-4" x-model.number="id" @change="load()" aria-label="{{ __('Choose exercise') }}">
                            @foreach ($exercises as $exercise)<option value="{{ $exercise->id }}">{{ $exercise->name }}</option>@endforeach
                        </select>
                        <p class="kicker mb-2 text-[11px]">{{ __('Estimated 1RM') }} ({{ $unit }})</p>
                        <div class="mb-4 h-36" x-data="chart({ name: 'e1rm', type: 'line', labels: [], datasets: [{ label: 'e1RM', data: [] }] })"><canvas x-ref="canvas" role="img" aria-label="{{ __('Estimated 1RM') }}"></canvas></div>
                        <p class="kicker mb-2 text-[11px]">{{ __('Volume') }} ({{ $unit }})</p>
                        <div class="h-32" x-data="chart({ name: 'volume', type: 'bar', labels: [], datasets: [{ label: 'Volume', data: [] }] })"><canvas x-ref="canvas" role="img" aria-label="{{ __('Volume') }}"></canvas></div>
                        <a :href="'/exercises/' + id + '?tab=history'" class="kicker mt-3 flex h-11 items-center text-ink">{{ __('History details') }} <x-icon name="chevron-right" class="size-4" /></a>
                    </div>
                </section>
            @endif

            {{-- Calendar --}}
            <h2 id="calendar" class="section-title"><x-icon name="history" class="size-4" />{{ __('History') }}</h2>
            <section class="card p-4" x-data="{ day: null, days: @js($calendar) }">
                <div class="mb-2 flex items-center justify-between">
                    <a href="{{ route('report', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}#calendar" class="icon-btn" aria-label="{{ __('Previous month') }}"><x-icon name="chevron-left" class="size-5" /></a>
                    <p class="display text-2xl">{{ $month->translatedFormat('F Y') }}</p>
                    <a href="{{ route('report', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}#calendar" @class(['icon-btn', 'invisible' => $month->isCurrentMonth()]) aria-label="{{ __('Next month') }}"><x-icon name="chevron-right" class="size-5" /></a>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[11px] text-muted" aria-hidden="true">@foreach ($weekdays as $d)<span>{{ $d }}</span>@endforeach</div>
                <div class="mt-1 grid grid-cols-7 gap-1">
                    @for ($i = 0; $i < $offset; $i++)<span></span>@endfor
                    @for ($d = 1; $d <= $month->daysInMonth; $d++)
                        @php $date = $month->copy()->day($d)->toDateString(); @endphp
                        <button type="button" @class(['num relative aspect-square rounded-full text-[15px] transition-colors',
                            'bg-ember text-on-ember' => isset($calendar[$date]), 'font-semibold ring-[1.5px] ring-ink ring-inset' => $date === Clock::now()->toDateString() && ! isset($calendar[$date]), 'text-ink/60' => ! isset($calendar[$date])])
                            @if (isset($calendar[$date])) @click="day = '{{ $date }}'" aria-label="{{ $month->copy()->day($d)->translatedFormat('j F') }}" @else disabled @endif>
                            {{ $d }}
                            @if (count($calendar[$date] ?? []) > 1)<span class="absolute top-1 right-1 size-1.5 rounded-full bg-night"></span>@endif
                        </button>
                    @endfor
                </div>
                <p class="mt-3 text-center text-[13px] text-muted">{{ trans_choice(':count session this month|:count sessions this month', collect($calendar)->flatten(1)->count()) }}</p>

                <x-sheet show="day" close="day = null" :title="__('Sessions')">
                    <div class="list-group -mx-1 bg-field">
                        <template x-for="w in (days[day] || [])" :key="w.uuid">
                            <a :href="'/workouts/' + w.uuid" class="list-row justify-between">
                                <span><span class="block font-medium" x-text="w.name"></span><span class="text-[13px] text-muted tabular-nums" x-text="w.time + ' · ' + w.minutes + ' {{ __('min') }} · ' + w.sets + ' set'"></span></span>
                                <x-icon name="chevron-right" class="size-4 text-muted" />
                            </a>
                        </template>
                    </div>
                </x-sheet>
            </section>
        </div>
    </div>
@endsection
