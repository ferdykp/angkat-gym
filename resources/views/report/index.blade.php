@extends('layouts.app', ['title' => __('Laporan')])

@php
    use App\Support\Units;
    $unit = $profile->weight_unit;
    $f = $unit === 'lbs' ? Units::LBS_PER_KG : 1;
    $latestWeight = end($bodyWeight) ?: null;
    $firstDay = $month->copy()->startOfMonth();
    $offset = ($firstDay->dayOfWeek - $profile->week_starts_on + 7) % 7;
    $weekdays = collect(range(0, 6))->map(fn ($i) => now()->startOfWeek($profile->week_starts_on)->addDays($i)->translatedFormat('D'));
@endphp

@section('content')
    <x-page-header :title="__('Laporan')" />

    @if ($totals['workouts'] === 0)
        <div class="mb-6"><x-empty-state icon="chart" :title="__('Belum ada data latihan')" :text="__('Selesaikan workout pertamamu; grafik, rekor, dan heatmap otot akan muncul di sini.')">
            <a href="{{ route('training') }}" class="btn-primary w-full">{{ __('Mulai latihan') }}</a>
        </x-empty-state></div>
    @endif

    {{-- Totals --}}
    <h2 class="section-title flex items-center gap-1.5"><x-icon name="medal" class="size-4" />{{ __('Sepanjang waktu') }}</h2>
    <dl class="card mb-6 grid grid-cols-3 divide-x divide-line py-4 text-center">
        <div><dt class="text-[13px] text-muted">{{ __('Workout') }}</dt><dd class="stat">{{ $totals['workouts'] }}</dd></div>
        <div><dt class="text-[13px] text-muted">{{ __('Menit') }}</dt><dd class="stat">{{ number_format($totals['minutes'], 0, ',', '.') }}</dd></div>
        <div><dt class="text-[13px] text-muted">{{ __('Volume') }}</dt><dd class="stat">{{ Units::volume($totals['volume'], $unit) }}</dd></div>
    </dl>

    {{-- This week --}}
    <h2 class="section-title flex items-center gap-1.5"><x-icon name="calendar" class="size-4" />{{ __('Minggu ini') }}</h2>
    <section class="card mb-6">
        <ol class="grid grid-cols-7 px-3 pt-3 text-center">
            @foreach ($week['days'] as $day)
                <li>
                    <p @class(['text-[11px]', 'font-semibold text-primary-ink' => $day['today'], 'text-muted' => ! $day['today']])>{{ $day['label'] }}</p>
                    <p @class(['mx-auto mt-1.5 flex size-9 items-center justify-center rounded-full text-sm tabular-nums', 'bg-done text-white' => $day['trained'], 'font-semibold ring-[1.5px] ring-primary ring-inset' => $day['today'] && ! $day['trained'], 'text-ink/70' => ! $day['trained'] && ! $day['today']])>{{ $day['day'] }}</p>
                </li>
            @endforeach
        </ol>
        <dl class="mt-3 grid grid-cols-3 divide-x divide-line border-t border-line py-3 text-center">
            <div><dt class="text-xs text-muted">{{ __('mnt hari ini') }}</dt><dd class="text-lg font-semibold tabular-nums">{{ $week['today_minutes'] }}</dd></div>
            <div><dt class="text-xs text-muted">{{ __('mnt minggu ini') }}</dt><dd class="text-lg font-semibold tabular-nums">{{ $week['week_minutes'] }}</dd></div>
            <div><dt class="text-xs text-muted">{{ __('rata-rata/minggu') }}</dt><dd class="text-lg font-semibold tabular-nums">{{ $week['avg_weekly_minutes'] }}</dd></div>
        </dl>
    </section>

    {{-- Muscle frequency --}}
    <section class="mb-6" x-data="{ range: 7 }">
        <div class="mb-2 flex items-center justify-between px-1">
            <h2 class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="body" class="size-4" />{{ __('Frekuensi otot') }}</h2>
            <div class="segmented w-36 text-[13px]" role="radiogroup" aria-label="{{ __('Rentang') }}">
                @foreach ([7, 30] as $r)
                    <button type="button" role="radio" class="seg h-7" :class="range === {{ $r }} && 'seg-active'" :aria-checked="range === {{ $r }}" @click="range = {{ $r }}">{{ $r }} {{ __('hari') }}</button>
                @endforeach
            </div>
        </div>
        <div class="card p-4">
            @foreach ([7 => [$intensity7, $muscles7], 30 => [$intensity30, $muscles30]] as $days => [$intensity, $sets])
                <div x-show="range === {{ $days }}" @if ($days === 30) x-cloak @endif>
                    <x-body-map :values="$intensity" class="mx-auto max-w-[260px]" />
                    <div class="mt-3 flex items-center justify-center gap-1.5 text-[11px] text-muted" aria-hidden="true">
                        <span>{{ __('Sedikit') }}</span>
                        @foreach ([30, 55, 80, 100] as $p)<span class="h-2 w-5 rounded-sm" style="background: color-mix(in srgb, var(--color-primary) {{ $p }}%, var(--map-muscle))"></span>@endforeach
                        <span>{{ __('Banyak') }}</span>
                    </div>
                    @if ($sets)
                        <ul class="mt-4 grid grid-cols-2 gap-x-6 gap-y-1.5 border-t border-line pt-3 text-sm">
                            @foreach (array_slice($sets, 0, 8, true) as $slug => $count)
                                <li class="flex justify-between"><span class="truncate text-muted">{{ $muscleLabels[$slug] ?? $slug }}</span><span class="font-medium tabular-nums">{{ rtrim(rtrim(number_format($count, 1, ',', ''), '0'), ',') }} set</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-center text-sm text-muted">{{ __('Belum ada set di rentang ini.') }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Exercise progress --}}
    @if ($exercises->isNotEmpty())
        <section class="mb-6" x-data="{
            id: {{ $exercises->first()->id }}, data: null, f: {{ $f }},
            async load() {
                this.data = await (await fetch('/api/exercises/' + this.id + '/history', { headers: { Accept: 'application/json' } })).json();
                const s = [...this.data.sessions].reverse();
                const labels = s.map(x => x.label);
                dispatchEvent(new CustomEvent('chart-update', { detail: { name: 'e1rm', labels, datasets: [{ data: s.map(x => Math.round(x.e1rm * this.f * 10) / 10) }] } }));
                dispatchEvent(new CustomEvent('chart-update', { detail: { name: 'volume', labels, datasets: [{ data: s.map(x => Math.round(x.volume * this.f)) }] } }));
            }
        }" x-init="$nextTick(() => load())">
            <h2 class="section-title flex items-center gap-1.5"><x-icon name="trending-up" class="size-4" />{{ __('Progres gerakan') }}</h2>
            <div class="card p-4">
                <select class="input mb-4" x-model.number="id" @change="load()" aria-label="{{ __('Pilih gerakan') }}">
                    @foreach ($exercises as $exercise)<option value="{{ $exercise->id }}">{{ $exercise->name }}</option>@endforeach
                </select>
                <p class="mb-1 text-xs text-muted">{{ __('Estimasi 1RM') }} ({{ $unit }})</p>
                <div class="mb-4 h-36" x-data="chart({ name: 'e1rm', type: 'line', labels: [], datasets: [{ label: 'e1RM', data: [] }] })"><canvas x-ref="canvas" role="img" aria-label="{{ __('Estimasi 1RM') }}"></canvas></div>
                <p class="mb-1 text-xs text-muted">{{ __('Volume') }} ({{ $unit }})</p>
                <div class="h-32" x-data="chart({ name: 'volume', type: 'bar', labels: [], datasets: [{ label: 'Volume', data: [] }] })"><canvas x-ref="canvas" role="img" aria-label="{{ __('Volume') }}"></canvas></div>
                <a :href="'/exercises/' + id + '?tab=history'" class="mt-3 flex h-11 items-center text-sm font-medium text-primary-ink">{{ __('Detail riwayat') }} <x-icon name="chevron-right" class="size-4" /></a>
            </div>
        </section>
    @endif

    {{-- Weekly volume --}}
    <h2 class="section-title flex items-center gap-1.5"><x-icon name="chart" class="size-4" />{{ __('Volume per minggu') }} ({{ $unit }})</h2>
    <section class="card mb-6 p-4" x-data="chart(@js(['type' => 'bar', 'labels' => array_column($weekly, 'label'), 'datasets' => [['label' => __('Volume').' ('.$unit.')', 'data' => array_map(fn ($w) => round($w['volume'] * $f), $weekly)]]]))">
        <div class="h-40"><canvas x-ref="canvas" role="img" aria-label="{{ __('Volume per minggu') }}"></canvas></div>
    </section>

    {{-- Body weight --}}
    <section class="mb-6" x-data="{ add: false }">
        <div class="mb-2 flex items-center justify-between px-1">
            <h2 class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="scale" class="size-4" />{{ __('Berat badan') }}</h2>
            <button type="button" class="-my-2 flex h-9 items-center gap-1 text-sm font-medium text-primary-ink" @click="add = true"><x-icon name="plus" class="size-4" /> {{ __('Catat') }}</button>
        </div>
        <div class="card p-4">
            @if ($latestWeight)
                <p class="mb-3"><span class="stat">{{ Units::weight($latestWeight['weight'], $unit) }}</span>@if ($latestWeight['bmi']) <span class="text-sm text-muted">· BMI {{ number_format($latestWeight['bmi'], 1, ',', '') }}</span>@endif</p>
            @endif
            @if (count($bodyWeight) > 1)
                <div class="h-40" x-data="chart(@js(['type' => 'line', 'labels' => array_map(fn ($m) => \Illuminate\Support\Carbon::parse($m['date'])->translatedFormat('j M'), $bodyWeight), 'datasets' => [['label' => $unit, 'data' => array_map(fn ($m) => round($m['weight'] * $f, 1), $bodyWeight)]]]))"><canvas x-ref="canvas" role="img" aria-label="{{ __('Berat badan') }}"></canvas></div>
            @else
                <p class="text-sm text-muted">{{ __('Catat berat badan secara rutin untuk melihat trennya.') }}</p>
            @endif
        </div>
        <x-sheet show="add" :title="__('Catat berat badan')">
            <form method="POST" action="{{ route('body-measurements.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="unit" value="{{ $unit }}">
                <div class="flex items-end gap-3">
                    <div class="flex-1"><x-input name="weight" type="number" step="0.1" inputmode="decimal" :label="__('Berat').' ('.$unit.')'" :value="$latestWeight ? round($latestWeight['weight'] * $f, 1) : null" required /></div>
                    <div class="flex-1"><x-input name="measured_on" type="date" :label="__('Tanggal')" :value="today()->toDateString()" :max="today()->toDateString()" /></div>
                </div>
                <button class="btn-primary w-full">{{ __('Simpan') }}</button>
            </form>
        </x-sheet>
    </section>

    {{-- Records: one row per exercise, newest first --}}
    @php
        $prValue = fn ($pr) => match ($pr->type->value) {
            'max_reps' => (int) $pr->value.' reps',
            'set_volume' => Units::volume($pr->value, $unit),
            default => Units::weight($pr->value, $unit),
        };
        $recordGroups = $records->groupBy('exercise_id');
    @endphp
    <h2 class="section-title flex items-center gap-1.5"><x-icon name="trophy" class="size-4" />{{ __('Rekor 30 hari terakhir') }}</h2>
    <div class="list-group mb-6">
        @forelse ($recordGroups->take(8) as $group)
            @php($first = $group->first())
            <a href="{{ route('exercises.show', $first->exercise_id) }}?tab=history" class="list-row">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-warn/15 text-warn"><x-icon name="trophy" class="size-5" :duo="true" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium">{{ $first->exercise->name }}</span>
                    <span class="block truncate text-[13px] text-muted tabular-nums">{{ $group->map(fn ($pr) => $pr->type->label().' '.$prValue($pr))->join(' · ') }}</span>
                </span>
                <span class="shrink-0 text-[13px] text-muted">{{ $group->max('achieved_at')->translatedFormat('j M') }}</span>
            </a>
        @empty
            <p class="px-4 py-4 text-sm text-muted">{{ __('Belum ada rekor baru. Tambah beban atau repetisi sedikit demi sedikit!') }}</p>
        @endforelse
        @if ($recordGroups->count() > 8)
            <p class="px-4 py-3 text-[13px] text-muted">{{ __('+:n gerakan lain dengan rekor baru', ['n' => $recordGroups->count() - 8]) }}</p>
        @endif
    </div>

    {{-- Calendar --}}
    <h2 id="calendar" class="section-title flex items-center gap-1.5"><x-icon name="history" class="size-4" />{{ __('Riwayat') }}</h2>
    <section class="card p-3" x-data="{ day: null, days: @js($calendar) }">
        <div class="mb-2 flex items-center justify-between">
            <a href="{{ route('report', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}#calendar" class="icon-btn" aria-label="{{ __('Bulan sebelumnya') }}"><x-icon name="chevron-left" class="size-5" /></a>
            <p class="font-semibold">{{ $month->translatedFormat('F Y') }}</p>
            <a href="{{ route('report', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}#calendar" @class(['icon-btn', 'invisible' => $month->isCurrentMonth()]) aria-label="{{ __('Bulan berikutnya') }}"><x-icon name="chevron-right" class="size-5" /></a>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] text-muted" aria-hidden="true">@foreach ($weekdays as $d)<span>{{ $d }}</span>@endforeach</div>
        <div class="mt-1 grid grid-cols-7 gap-1">
            @for ($i = 0; $i < $offset; $i++)<span></span>@endfor
            @for ($d = 1; $d <= $month->daysInMonth; $d++)
                @php($date = $month->copy()->day($d)->toDateString())
                <button type="button" @class(['relative aspect-square rounded-[10px] text-sm tabular-nums transition-colors',
                    'bg-primary font-medium text-white' => isset($calendar[$date]), 'font-semibold ring-[1.5px] ring-primary ring-inset' => $date === today()->toDateString() && ! isset($calendar[$date]), 'text-ink/60' => ! isset($calendar[$date])])
                    @if (isset($calendar[$date])) @click="day = '{{ $date }}'" aria-label="{{ $month->copy()->day($d)->translatedFormat('j F') }}" @else disabled @endif>
                    {{ $d }}
                    @if (count($calendar[$date] ?? []) > 1)<span class="absolute top-1 right-1 size-1.5 rounded-full bg-white"></span>@endif
                </button>
            @endfor
        </div>
        <p class="mt-3 text-center text-[13px] text-muted">{{ trans_choice(':count sesi bulan ini|:count sesi bulan ini', collect($calendar)->flatten(1)->count()) }}</p>

        <x-sheet show="day" close="day = null" :title="__('Sesi')">
            <div class="list-group -mx-4 rounded-none">
                <template x-for="w in (days[day] || [])" :key="w.uuid">
                    <a :href="'/workouts/' + w.uuid" class="list-row justify-between">
                        <span><span class="block font-medium" x-text="w.name"></span><span class="text-[13px] text-muted tabular-nums" x-text="w.time + ' · ' + w.minutes + ' {{ __('mnt') }} · ' + w.sets + ' set'"></span></span>
                        <x-icon name="chevron-right" class="size-4 text-muted" />
                    </a>
                </template>
            </div>
        </x-sheet>
    </section>
@endsection
