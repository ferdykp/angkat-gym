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
    <x-page-header :title="__('Laporan')" :subtitle="__('Progres, rekor, dan konsistensimu')" />

    @if ($totals['workouts'] === 0)
        <div class="mb-4"><x-empty-state icon="chart" :title="__('Belum ada data latihan')" :text="__('Selesaikan workout pertamamu; grafik, rekor, dan heatmap otot akan muncul di sini.')">
            <a href="{{ route('training') }}" class="btn-primary w-full">{{ __('Mulai latihan') }}</a>
        </x-empty-state></div>
    @endif

    {{-- Totals --}}
    <section class="mb-4 grid grid-cols-2 gap-3">
        <div class="mesh relative col-span-2 overflow-hidden rounded-[26px] p-5 text-white shadow-[var(--app-glow)]">
            <p class="text-[11px] font-semibold tracking-[0.16em] text-white/60 uppercase">{{ __('Total volume') }}</p>
            <p class="mt-1 text-[40px] leading-none font-bold tracking-tight tabular-nums">{{ Units::volume($totals['volume'], $unit) }}</p>
            <div class="mt-4 flex gap-2 text-[12px] font-medium">
                <span class="rounded-full bg-white/12 px-3 py-1.5">{{ trans_choice(':count workout|:count workout', $totals['workouts']) }}</span>
                <span class="rounded-full bg-white/12 px-3 py-1.5">{{ number_format($totals['minutes'], 0, ',', '.') }} {{ __('menit') }}</span>
            </div>
            <x-icon name="flame" class="absolute -right-4 -bottom-6 size-36 text-white/[0.07]" />
        </div>
    </section>

    {{-- This week --}}
    <section class="card mb-4 p-4">
        <h2 class="section-title">{{ __('Minggu ini') }}</h2>
        <div class="grid grid-cols-7 gap-1.5 text-center">
            @foreach ($week['days'] as $day)
                <div>
                    <p class="text-[11px] text-muted">{{ $day['label'] }}</p>
                    <p @class(['mx-auto mt-1 flex size-9 items-center justify-center rounded-full text-sm font-bold', 'bg-done text-white' => $day['trained'], 'ring-2 ring-primary' => $day['today'] && ! $day['trained'], 'bg-field' => ! $day['trained'] && ! $day['today']])>{{ $day['day'] }}</p>
                </div>
            @endforeach
        </div>
        <div class="mt-4 grid grid-cols-3 divide-x divide-line text-center">
            <div><p class="text-lg font-bold">{{ $week['today_minutes'] }}</p><p class="text-xs text-muted">{{ __('mnt hari ini') }}</p></div>
            <div><p class="text-lg font-bold">{{ $week['week_minutes'] }}</p><p class="text-xs text-muted">{{ __('mnt minggu ini') }}</p></div>
            <div><p class="text-lg font-bold">{{ $week['avg_weekly_minutes'] }}</p><p class="text-xs text-muted">{{ __('rata-rata/minggu') }}</p></div>
        </div>
    </section>

    {{-- Muscle frequency --}}
    <section class="card mb-4 p-4" x-data="{ range: 7 }">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-bold">{{ __('Frekuensi otot') }}</h2>
            <div class="grid grid-cols-2 rounded-lg bg-field p-0.5 text-xs font-semibold">
                <button type="button" class="rounded-md px-3 py-1" :class="range === 7 ? 'bg-card shadow-sm' : 'text-muted'" @click="range = 7">7 {{ __('hari') }}</button>
                <button type="button" class="rounded-md px-3 py-1" :class="range === 30 ? 'bg-card shadow-sm' : 'text-muted'" @click="range = 30">30 {{ __('hari') }}</button>
            </div>
        </div>
        @foreach ([7 => [$intensity7, $muscles7], 30 => [$intensity30, $muscles30]] as $days => [$intensity, $sets])
            <div x-show="range === {{ $days }}" @if ($days === 30) x-cloak @endif>
                <x-body-map :values="$intensity" class="mx-auto max-w-[280px]" />
                <div class="mt-3 flex items-center justify-center gap-2 text-[11px] text-muted">
                    <span>{{ __('Sedikit') }}</span>
                    @foreach ([25, 50, 75, 100] as $p)<span class="h-2.5 w-6 rounded" style="background: color-mix(in srgb, var(--color-primary) {{ $p }}%, var(--app-line))"></span>@endforeach
                    <span>{{ __('Banyak') }}</span>
                </div>
                @if ($sets)
                    <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-1.5 text-sm">
                        @foreach (array_slice($sets, 0, 8, true) as $slug => $count)
                            <li class="flex justify-between"><span class="text-muted">{{ $muscleLabels[$slug] ?? $slug }}</span><span class="font-semibold tabular-nums">{{ rtrim(rtrim(number_format($count, 1, ',', ''), '0'), ',') }} set</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </section>

    {{-- Weekly volume --}}
    <section class="card mb-4 p-4" x-data="chart(@js(['type' => 'bar', 'labels' => array_column($weekly, 'label'), 'datasets' => [['label' => __('Volume').' ('.$unit.')', 'data' => array_map(fn ($w) => round($w['volume'] * $f), $weekly)]]]))">
        <h2 class="section-title">{{ __('Volume per minggu') }}</h2>
        <div class="h-40"><canvas x-ref="canvas"></canvas></div>
    </section>

    {{-- Body weight --}}
    <section class="card mb-4 p-4" x-data="{ add: false }">
        <div class="mb-3 flex items-center justify-between">
            <div>
                <h2 class="font-bold">{{ __('Berat badan') }}</h2>
                @if ($latestWeight)
                    <p class="text-sm text-muted">{{ Units::weight($latestWeight['weight'], $unit) }} @if ($latestWeight['bmi']) · BMI {{ number_format($latestWeight['bmi'], 1, ',', '') }} @endif</p>
                @endif
            </div>
            <button type="button" class="btn-soft px-3 py-2 text-sm" @click="add = true"><x-icon name="plus" class="size-4" /> {{ __('Catat') }}</button>
        </div>
        @if (count($bodyWeight) > 1)
            <div class="h-40" x-data="chart(@js(['type' => 'line', 'labels' => array_map(fn ($m) => \Illuminate\Support\Carbon::parse($m['date'])->translatedFormat('j M'), $bodyWeight), 'datasets' => [['label' => $unit, 'data' => array_map(fn ($m) => round($m['weight'] * $f, 1), $bodyWeight)]]]))"><canvas x-ref="canvas"></canvas></div>
        @else
            <p class="py-6 text-center text-sm text-muted">{{ __('Catat berat badan secara rutin untuk melihat trennya.') }}</p>
        @endif
        <x-sheet show="add" :title="__('Catat berat badan')">
            <form method="POST" action="{{ route('body-measurements.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="unit" value="{{ $unit }}">
                <div class="flex items-end gap-3">
                    <div class="flex-1"><x-input name="weight" type="number" step="0.1" inputmode="decimal" :label="__('Berat').' ('.$unit.')'" :value="$latestWeight ? round($latestWeight['weight'] * $f, 1) : null" required /></div>
                    <div class="flex-1"><x-input name="measured_on" type="date" :label="__('Tanggal')" :value="today()->toDateString()" :max="today()->toDateString()" /></div>
                </div>
                <button class="btn-primary w-full">{{ __('SIMPAN') }}</button>
            </form>
        </x-sheet>
    </section>

    {{-- Exercise progress --}}
    @if ($exercises->isNotEmpty())
        <section class="card mb-4 p-4" x-data="{
            id: {{ $exercises->first()->id }}, data: null, f: {{ $f }},
            async load() {
                this.data = await (await fetch('/api/exercises/' + this.id + '/history', { headers: { Accept: 'application/json' } })).json();
                const s = [...this.data.sessions].reverse();
                const labels = s.map(x => x.label);
                dispatchEvent(new CustomEvent('chart-update', { detail: { name: 'e1rm', labels, datasets: [{ data: s.map(x => Math.round(x.e1rm * this.f * 10) / 10) }] } }));
                dispatchEvent(new CustomEvent('chart-update', { detail: { name: 'volume', labels, datasets: [{ data: s.map(x => Math.round(x.volume * this.f)) }] } }));
            }
        }" x-init="$nextTick(() => load())">
            <h2 class="section-title">{{ __('Progres gerakan') }}</h2>
            <select class="input mb-4" x-model.number="id" @change="load()" aria-label="{{ __('Pilih gerakan') }}">
                @foreach ($exercises as $exercise)<option value="{{ $exercise->id }}">{{ $exercise->name }}</option>@endforeach
            </select>
            <p class="mb-1 text-xs font-semibold text-muted">{{ __('Estimasi 1RM') }} ({{ $unit }})</p>
            <div class="mb-4 h-36" x-data="chart({ name: 'e1rm', type: 'line', labels: [], datasets: [{ label: 'e1RM', data: [] }] })"><canvas x-ref="canvas"></canvas></div>
            <p class="mb-1 text-xs font-semibold text-muted">{{ __('Volume') }} ({{ $unit }})</p>
            <div class="h-32" x-data="chart({ name: 'volume', type: 'bar', labels: [], datasets: [{ label: 'Volume', data: [], color: '#3E8E41' }] })"><canvas x-ref="canvas"></canvas></div>
            <a :href="'/exercises/' + id + '?tab=history'" class="mt-3 inline-block text-sm font-semibold text-primary">{{ __('Detail riwayat') }} →</a>
        </section>
    @endif

    {{-- Records --}}
    <section class="card mb-4 overflow-hidden">
        <h2 class="flex items-center gap-2 px-4 pt-4 pb-2 font-bold"><x-icon name="trophy" class="size-5 text-warn" /> {{ __('Rekor 30 hari terakhir') }}</h2>
        @forelse ($records as $pr)
            <a href="{{ route('exercises.show', $pr->exercise_id) }}?tab=history" class="flex items-center justify-between gap-3 border-t border-line px-4 py-3">
                <div class="min-w-0"><p class="truncate font-semibold">{{ $pr->exercise->name }}</p><p class="text-xs text-muted">{{ $pr->type->label() }} · {{ $pr->achieved_at->translatedFormat('j M') }}</p></div>
                <p class="shrink-0 font-bold tabular-nums">
                    @if ($pr->type->value === 'max_reps') {{ (int) $pr->value }} reps
                    @elseif ($pr->type->value === 'set_volume') {{ Units::volume($pr->value, $unit) }}
                    @else {{ Units::weight($pr->value, $unit) }} @endif
                </p>
            </a>
        @empty
            <p class="px-4 pb-4 text-sm text-muted">{{ __('Belum ada rekor baru. Tambah beban atau repetisi sedikit demi sedikit!') }}</p>
        @endforelse
    </section>

    {{-- Calendar --}}
    <section class="card p-4" x-data="{ day: null, days: @js($calendar) }">
        <div class="mb-3 flex items-center justify-between">
            <a href="{{ route('report', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}#calendar" class="icon-btn" aria-label="{{ __('Bulan sebelumnya') }}"><x-icon name="chevron-left" /></a>
            <h2 id="calendar" class="font-bold">{{ $month->translatedFormat('F Y') }}</h2>
            <a href="{{ route('report', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}#calendar" @class(['icon-btn', 'invisible' => $month->isCurrentMonth()]) aria-label="{{ __('Bulan berikutnya') }}"><x-icon name="chevron-right" /></a>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-[11px] text-muted">@foreach ($weekdays as $d)<span>{{ $d }}</span>@endforeach</div>
        <div class="mt-1 grid grid-cols-7 gap-1">
            @for ($i = 0; $i < $offset; $i++)<span></span>@endfor
            @for ($d = 1; $d <= $month->daysInMonth; $d++)
                @php($date = $month->copy()->day($d)->toDateString())
                <button type="button" @class(['relative aspect-square rounded-xl text-sm font-semibold transition',
                    'bg-primary text-white' => isset($calendar[$date]), 'ring-2 ring-primary/60' => $date === today()->toDateString() && ! isset($calendar[$date])])
                    @if (isset($calendar[$date])) @click="day = '{{ $date }}'" @else disabled @endif>
                    {{ $d }}
                    @if (count($calendar[$date] ?? []) > 1)<span class="absolute top-1 right-1 size-1.5 rounded-full bg-white"></span>@endif
                </button>
            @endfor
        </div>
        <p class="mt-3 text-center text-sm text-muted">{{ trans_choice(':count sesi bulan ini|:count sesi bulan ini', collect($calendar)->flatten(1)->count()) }}</p>

        <x-sheet show="day" close="day = null" :title="__('Sesi')">
            <template x-for="w in (days[day] || [])" :key="w.uuid">
                <a :href="'/workouts/' + w.uuid" class="mb-2 flex items-center justify-between rounded-xl bg-field p-4">
                    <span><span class="block font-semibold" x-text="w.name"></span><span class="text-sm text-muted" x-text="w.time + ' · ' + w.minutes + ' {{ __('mnt') }} · ' + w.sets + ' set'"></span></span>
                    <x-icon name="chevron-right" class="size-5 text-muted" />
                </a>
            </template>
        </x-sheet>
    </section>
@endsection
