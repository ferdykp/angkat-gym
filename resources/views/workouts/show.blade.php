@extends('layouts.app', ['title' => $workout->name])

@php
    use App\Support\Units;
    $records = $workout->personalRecords;
@endphp

@section('content')
    @php
        $stats = [
            ['clock', __('Minutes'), intdiv($workout->duration_seconds, 60), $previous ? intdiv($previous->duration_seconds, 60) : null, false],
            ['dumbbell', __('Volume'), $workout->total_volume_kg, $previous?->total_volume_kg, true],
            ['layers', __('Set'), $workout->total_sets, $previous?->total_sets, false],
        ];
    @endphp
    <div x-data="{ confirmDelete: false }">
        <div class="lg:grid lg:grid-cols-12 lg:items-start lg:gap-8">
            <div class="lg:col-span-6">
                @if ($isNew)
                    <section data-bleed class="card-ember -mx-5 -mt-[max(1rem,env(safe-area-inset-top))] mb-5 rounded-t-none rounded-b-[40px] md:mx-0 md:mt-0 md:rounded-[36px] px-6 pt-[max(2.5rem,env(safe-area-inset-top))] pb-8">
                        <span class="plate -top-16 -right-16 size-64 text-on-ember" aria-hidden="true"></span>
                        <span class="relative flex size-16 items-center justify-center rounded-full bg-night text-ember"><x-icon name="medal" class="size-8 animate-[trophy_800ms_var(--ease-out)]" :duo="true" /></span>
                        <p class="kicker relative mt-6 text-on-ember/60">{{ __('Workout #:n complete.', ['n' => \App\Models\Workout::where('status', 'finished')->where('finished_at', '<=', $workout->finished_at)->count()]) }}</p>
                        <h1 class="display relative mt-2 text-d1">{{ __('Great work!') }}</h1>
                        <p class="relative mt-2 font-semibold">{{ $workout->name }}</p>
                    </section>
                @else
                    <x-page-header :title="$workout->name" :kicker="\App\Support\Clock::local($workout->finished_at)?->translatedFormat('l, j F Y · H:i')" :back="route('report')">
                        <button type="button" class="icon-btn bg-card text-danger" @click="confirmDelete = true" aria-label="{{ __('Delete session') }}"><x-icon name="trash" class="size-5" /></button>
                    </x-page-header>
                @endif

                <dl class="mb-2 grid grid-cols-3 gap-2">
                    @foreach ($stats as [$icon, $label, $now, $before, $percent])
                        <div class="card p-4">
                            <dt class="kicker flex items-center gap-1 text-[11px]"><x-icon :name="$icon" class="size-3.5" /> {{ $label }}</dt>
                            <dd class="stat mt-2 text-[30px]">{{ $percent ? Units::number($now) : $now }}</dd>
                            @if ($before !== null)
                                @php $diff = $now - $before; @endphp
                                <dd @class(['num mt-1 text-sm', 'text-accent' => $diff > 0, 'text-gold' => $diff < 0 && $percent, 'text-muted' => $diff == 0 || ($diff < 0 && ! $percent)])>
                                    @if ($diff == 0) =
                                    @elseif ($percent && $before > 0) {{ $diff > 0 ? '+' : '−' }}{{ abs(round($diff / $before * 100)) }}%
                                    @else {{ $diff > 0 ? '+' : '−' }}{{ abs($diff) }} @endif
                                </dd>
                            @endif
                        </div>
                    @endforeach
                </dl>
                @if ($workout->calories_kcal)
                    <section class="card mb-2 flex items-center gap-4 p-4">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-ember/20 text-accent"><x-icon name="flame" class="size-6" :duo="true" /></span>
                        <p class="min-w-0 flex-1">
                            <span class="kicker block text-[11px]">{{ __('Energy burned') }}</span>
                            <span class="stat text-[30px]">≈ {{ Units::number($workout->calories_kcal) }}</span> <span class="text-sm text-muted">kcal</span>
                            @if ($food)<span class="block text-[13px] text-muted">{{ __('About :food', ['food' => $food]) }}</span>@endif
                        </p>
                    </section>
                @endif
                <p class="mb-7 px-1 text-[13px] text-muted">
                    @if ($previous){{ __('Compared with the previous session (:date)', ['date' => \App\Support\Clock::local($previous->finished_at)->translatedFormat('j M')]) }} · @endif{{ __('Volume in :unit', ['unit' => Units::weightUnit()]) }}
                </p>

                @if ($records->isNotEmpty())
                    <h2 class="section-title"><x-icon name="trophy" class="size-4 text-gold" :duo="true" /> {{ trans_choice(':count new record|:count new records', $records->count()) }}</h2>
                    <div class="mb-7 grid grid-cols-2 gap-3">
                        @foreach ($records as $pr)
                            <div class="card-night p-4">
                                <x-icon name="trophy" class="size-6 text-[#F2B705]" :duo="true" />
                                <p class="stat mt-4 text-[26px] break-words text-[#F2B705]">{{ $pr->type->format($pr->value) }}</p>
                                <p class="kicker mt-1 text-[11px] text-white/50">{{ $pr->type->label() }}</p>
                                <p class="mt-2 text-sm font-semibold break-words">{{ $pr->exercise->name }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="lg:col-span-6">
                <h2 class="section-title">{{ __('Exercises') }}</h2>
                <div class="space-y-2">
                    @foreach ($exercises as $sets)
                        @php $exercise = $sets->first()->exercise; @endphp
                        <a href="{{ route('exercises.show', $exercise) }}?tab=history" class="card block p-4">
                            <p class="flex items-center gap-3 font-semibold">
                                <span class="size-11 shrink-0 overflow-hidden rounded-xl bg-white">@if ($src = $exercise->thumbnailUrl())<img src="{{ $src }}" alt="" loading="lazy" class="size-full object-cover">@endif</span>
                                <span class="block min-w-0 flex-1 break-words">{{ $exercise->name }}</span><x-icon name="chevron-right" class="size-4 text-muted" />
                            </p>
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($sets as $i => $set)
                                    <span @class(['num rounded-full px-3 py-1 text-[15px]', 'bg-field' => $set->set_type->value === 'normal', 'bg-gold/15 text-gold' => $set->set_type->value !== 'normal'])
                                          title="{{ $set->set_type->value === 'normal' ? __('Set :n', ['n' => $i + 1]) : $set->set_type->label() }}">
                                        {{ Units::set($exercise->tracking_type, $set->weight_kg, $set->reps, $set->duration_seconds, $set->distance_m) }}
                                    </span>
                                @endforeach
                            </div>
                        </a>
                    @endforeach
                </div>

                @php
                    $card = [
                        'kicker' => \App\Support\Clock::local($workout->finished_at)?->translatedFormat('j F Y') ?? '',
                        'title' => $workout->name,
                        'stats' => [
                            [__('Duration'), Units::duration($workout->duration_seconds)],
                            [__('Volume'), Units::volume($workout->total_volume_kg)],
                            [__('Sets'), (string) $workout->total_sets],
                            [__('Exercises'), (string) $exercises->count()],
                            ...($workout->calories_kcal ? [[__('Calories'), Units::number($workout->calories_kcal).' kcal']] : []),
                        ],
                        'lines' => $records->map(fn ($pr) => $pr->exercise->name.' · '.$pr->type->label().' '.$pr->type->format($pr->value))->values()->all(),
                        'footer' => $records->isNotEmpty() ? trans_choice(':count new record|:count new records', $records->count()) : '',
                        'filename' => 'angkat-'.$workout->client_uuid.'.png',
                    ];
                @endphp
                <button type="button" x-data="{ busy: false }" class="btn-ghost mt-7 w-full" :disabled="busy" @click="busy = true; shareCard(@js($card)).finally(() => busy = false)">
                    <x-icon name="share" class="size-5" /> {{ __('Share') }}
                </button>
                @if ($isNew)
                    <a href="{{ route('training') }}" class="btn-ember mt-3 w-full">{{ __('Done') }}</a>
                @endif
            </div>
        </div>

        <x-sheet show="confirmDelete" :title="__('Delete this session?')">
            <p class="text-muted">{{ __('The session is removed from history and records are recalculated.') }}</p>
            <form method="POST" action="{{ route('workouts.destroy', $workout->client_uuid) }}" class="mt-6 flex gap-2">
                @csrf @method('DELETE')
                <button type="button" class="btn-ghost flex-1" @click="confirmDelete = false">{{ __('Cancel') }}</button>
                <button class="btn-danger flex-1">{{ __('Delete') }}</button>
            </form>
        </x-sheet>
    </div>
@endsection
