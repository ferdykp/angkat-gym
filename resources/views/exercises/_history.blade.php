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
        <section class="grid grid-cols-2 gap-3">
            @foreach ($history['records'] as $record)
                <div class="card p-3.5">
                    <p class="flex items-center gap-1.5 text-xs font-semibold text-muted"><x-icon name="trophy" class="size-3.5 text-warn" /> {{ $record['label'] }}</p>
                    <p class="mt-1 text-xl font-bold tabular-nums">
                        @if ($record['type'] === 'max_reps') {{ (int) $record['value'] }} <span class="text-sm font-medium text-muted">reps</span>
                        @elseif ($record['type'] === 'set_volume') {{ \App\Support\Units::volume($record['value']) }}
                        @else {{ \App\Support\Units::weight($record['value']) }} @endif
                    </p>
                    @if ($record['weight_kg'])<p class="text-xs text-muted">{{ \App\Support\Units::weight($record['weight_kg']) }} × {{ $record['reps'] }}</p>@endif
                </div>
            @endforeach
        </section>
    @endif
    @if ($exercise->tracking_type->value !== 'duration')
        <section class="card p-4" x-data="chart(@js([
            'type' => 'line',
            'labels' => $chronological->pluck('label'),
            'datasets' => [['label' => 'e1RM ('.$unit.')', 'data' => $chronological->map(fn ($s) => round($s['e1rm'] * $factor, 1))]],
        ]))">
            <h2 class="section-title">{{ __('Estimasi 1RM') }}</h2>
            <div class="h-44"><canvas x-ref="canvas"></canvas></div>
        </section>
        <section class="card p-4" x-data="chart(@js([
            'type' => 'bar',
            'labels' => $chronological->pluck('label'),
            'datasets' => [['label' => __('Volume').' ('.$unit.')', 'data' => $chronological->map(fn ($s) => round($s['volume'] * $factor))]],
        ]))">
            <h2 class="section-title">{{ __('Volume per sesi') }}</h2>
            <div class="h-40"><canvas x-ref="canvas"></canvas></div>
        </section>
    @endif
    <section>
        <h2 class="section-title">{{ __('Sesi') }}</h2>
        <div class="space-y-2">
            @foreach ($sessions->take(20) as $session)
                <a href="{{ route('workouts.show', $session['uuid']) }}" class="card block p-4">
                    <div class="mb-2 flex justify-between text-sm"><span class="font-semibold">{{ $session['workout'] }}</span><span class="text-muted">{{ \Illuminate\Support\Carbon::parse($session['date'])->translatedFormat('j M Y') }}</span></div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($session['sets'] as $set)
                            <span class="rounded-lg bg-field px-2 py-1 text-xs font-medium tabular-nums {{ $set['type'] === 'warmup' ? 'text-muted' : '' }}">
                                @if ($set['duration_seconds'] && ! $set['reps']) {{ $set['duration_seconds'] }} {{ __('dtk') }}
                                @else {{ $set['weight_kg'] ? \App\Support\Units::weight($set['weight_kg']).' × ' : '' }}{{ $set['reps'] }} @endif
                            </span>
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
