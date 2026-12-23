{{-- History charts + records + sessions for one exercise. Shared by exercise detail and Report. --}}
@php
    $sessions = collect($history['sessions']);
    $chronological = $sessions->reverse()->values();
    $unit = \App\Support\Units::weightUnit();
    $factor = $unit === 'lbs' ? \App\Support\Units::LBS_PER_KG : 1;
@endphp
@if ($sessions->isEmpty())
    <x-empty-state icon="history" :title="__('Belum ada riwayat')" :text="__('Selesaikan workout dengan gerakan ini untuk melihat grafik dan rekor.')" />
@else
    @if ($history['records'])
        <section>
            <h2 class="section-title">{{ __('Rekor pribadi') }}</h2>
            <dl class="list-group">
                @foreach ($history['records'] as $record)
                    <div class="flex items-baseline justify-between gap-3 px-4 py-3">
                        <dt class="text-muted">{{ $record['label'] }}</dt>
                        <dd class="text-right">
                            <span class="font-semibold tabular-nums">
                                @if ($record['type'] === 'max_reps') {{ (int) $record['value'] }} reps
                                @elseif ($record['type'] === 'set_volume') {{ \App\Support\Units::volume($record['value']) }}
                                @else {{ \App\Support\Units::weight($record['value']) }} @endif
                            </span>
                            @if ($record['weight_kg'])<span class="block text-xs text-muted tabular-nums">{{ \App\Support\Units::weight($record['weight_kg']) }} × {{ $record['reps'] }}</span>@endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif
    @if ($exercise->tracking_type->value !== 'duration')
        <section>
            <h2 class="section-title">{{ __('Estimasi 1RM') }} ({{ $unit }})</h2>
            <div class="card p-4" x-data="chart(@js([
                'type' => 'line',
                'labels' => $chronological->pluck('label'),
                'datasets' => [['label' => 'e1RM ('.$unit.')', 'data' => $chronological->map(fn ($s) => round($s['e1rm'] * $factor, 1))]],
            ]))"><div class="h-44"><canvas x-ref="canvas" role="img" aria-label="{{ __('Estimasi 1RM') }}"></canvas></div></div>
        </section>
        <section>
            <h2 class="section-title">{{ __('Volume per sesi') }} ({{ $unit }})</h2>
            <div class="card p-4" x-data="chart(@js([
                'type' => 'bar',
                'labels' => $chronological->pluck('label'),
                'datasets' => [['label' => __('Volume').' ('.$unit.')', 'data' => $chronological->map(fn ($s) => round($s['volume'] * $factor))]],
            ]))"><div class="h-40"><canvas x-ref="canvas" role="img" aria-label="{{ __('Volume per sesi') }}"></canvas></div></div>
        </section>
    @endif
    <section>
        <h2 class="section-title">{{ __('Sesi') }}</h2>
        <div class="list-group">
            @foreach ($sessions->take(20) as $session)
                <a href="{{ route('workouts.show', $session['uuid']) }}" class="list-row">
                    <span class="min-w-0 flex-1">
                    <span class="flex items-baseline justify-between gap-3"><span class="truncate font-medium">{{ $session['workout'] }}</span><span class="shrink-0 text-[13px] text-muted">{{ \Illuminate\Support\Carbon::parse($session['date'])->translatedFormat('j M Y') }}</span></span>
                    <span class="mt-1 block text-sm text-muted tabular-nums">
                        @foreach ($session['sets'] as $set)
                            <span @class(['opacity-60' => $set['type'] === 'warmup'])>@if ($set['duration_seconds'] && ! $set['reps']){{ $set['duration_seconds'] }} {{ __('dtk') }}@else{{ $set['weight_kg'] ? \App\Support\Units::weight($set['weight_kg']).' × ' : '' }}{{ $set['reps'] }}@endif</span>@if (! $loop->last)<span aria-hidden="true"> · </span>@endif
                        @endforeach
                    </span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endif
