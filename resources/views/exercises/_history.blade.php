{{-- History charts + records + sessions for one exercise. Shared by exercise detail and Report. --}}
@php
    $sessions = collect($history['sessions']);
    $chronological = $sessions->reverse()->values();
    $unit = \App\Support\Units::weightUnit();
    $factor = $unit === 'lbs' ? \App\Support\Units::LBS_PER_KG : 1;
@endphp
@if ($sessions->isEmpty())
    <x-empty-state icon="history" :title="__('No history yet')" :text="__('Finish a workout with this exercise to see charts and records.')" />
@else
    @if ($history['records'])
        <section>
            <h2 class="section-title">{{ __('Personal records') }}</h2>
            <dl class="grid grid-cols-2 gap-3">
                @foreach ($history['records'] as $record)
                    <div class="card p-4">
                        <dt class="kicker flex items-center gap-1.5 text-[11px]"><x-icon name="trophy" class="size-3.5 text-gold" :duo="true" />{{ $record['label'] }}</dt>
                        <dd class="mt-2">
                            <span class="stat block text-[28px]">
                                @if ($record['type'] === 'max_reps') {{ (int) $record['value'] }} reps
                                @elseif ($record['type'] === 'set_volume') {{ \App\Support\Units::volume($record['value']) }}
                                @else {{ \App\Support\Units::weight($record['value']) }} @endif
                            </span>
                            @if ($record['weight_kg'])<span class="mt-1 block text-xs text-muted tabular-nums">{{ \App\Support\Units::weight($record['weight_kg']) }} × {{ $record['reps'] }}</span>@endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif
    @if ($exercise->tracking_type->value !== 'duration')
        <section>
            <h2 class="section-title">{{ __('Estimated 1RM') }} ({{ $unit }})</h2>
            <div class="card p-4" x-data="chart(@js([
                'type' => 'line',
                'labels' => $chronological->pluck('label'),
                'datasets' => [['label' => 'e1RM ('.$unit.')', 'data' => $chronological->map(fn ($s) => round($s['e1rm'] * $factor, 1))]],
            ]))"><div class="h-44"><canvas x-ref="canvas" role="img" aria-label="{{ __('Estimated 1RM') }}"></canvas></div></div>
        </section>
        <section>
            <h2 class="section-title">{{ __('Volume per session') }} ({{ $unit }})</h2>
            <div class="card p-4" x-data="chart(@js([
                'type' => 'bar',
                'labels' => $chronological->pluck('label'),
                'datasets' => [['label' => __('Volume').' ('.$unit.')', 'data' => $chronological->map(fn ($s) => round($s['volume'] * $factor))]],
            ]))"><div class="h-40"><canvas x-ref="canvas" role="img" aria-label="{{ __('Volume per session') }}"></canvas></div></div>
        </section>
    @endif
    <section>
        <h2 class="section-title">{{ __('Sessions') }}</h2>
        <div class="list-group">
            @foreach ($sessions->take(20) as $session)
                <a href="{{ route('workouts.show', $session['uuid']) }}" class="list-row">
                    <span class="min-w-0 flex-1">
                    <span class="flex items-baseline justify-between gap-3"><span class="block font-medium break-words">{{ $session['workout'] }}</span><span class="shrink-0 text-[13px] text-muted">{{ \Illuminate\Support\Carbon::parse($session['date'])->translatedFormat('j M Y') }}</span></span>
                    <span class="mt-1 block text-sm text-muted tabular-nums">
                        @foreach ($session['sets'] as $set)
                            <span @class(['opacity-60' => $set['type'] === 'warmup'])>@if ($set['duration_seconds'] && ! $set['reps']){{ $set['duration_seconds'] }} {{ __('s') }}@else{{ $set['weight_kg'] ? \App\Support\Units::weight($set['weight_kg']).' × ' : '' }}{{ $set['reps'] }}@endif</span>@if (! $loop->last)<span aria-hidden="true"> · </span>@endif
                        @endforeach
                    </span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endif
