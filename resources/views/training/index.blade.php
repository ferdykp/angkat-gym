@extends('layouts.app', ['title' => __('Latihan')])

@php
    $goalPct = min(1, $week['count'] / max(1, $week['goal']));
    $resume = fn ($label) => '<span class="flex items-center gap-2 text-[13px] font-medium text-done-ink"><span class="live-dot size-2 rounded-full bg-done"></span>'.e($label).'</span>';
@endphp

@section('content')
    <x-page-header :title="__('Latihan')" :subtitle="now()->translatedFormat('l, j F')">
        <x-logo :wordmark="false" size="size-9" />
    </x-page-header>

    @include('partials.install-banner')

    {{-- Today: an open session wins; otherwise the suggested next workout. One primary action. --}}
    <h2 class="section-title">{{ __('Hari ini') }}</h2>
    <div class="mb-6" x-data="{ local: null, gone: false }"
         x-init="local = (await openSessions())[0] ?? null; @if ($open) gone = await pendingDelete(@js($open->client_uuid)) @endif">
        @if ($open)
            <a href="{{ route('workouts.session', ['id' => $open->client_uuid]) }}" x-show="!gone" class="card mb-3 flex items-center gap-3 p-4">
                <span class="min-w-0 flex-1">{!! $resume($open->status->value === 'paused' ? __('Dijeda') : __('Sedang berjalan')) !!}<span class="mt-1 block truncate text-lg font-semibold">{{ $open->name }}</span></span>
                <span class="btn-primary btn-sm">{{ __('Lanjutkan') }}</span>
            </a>
        @else
            <template x-if="local">
                <a :href="'/session?id=' + local.uuid" class="card mb-3 flex items-center gap-3 p-4">
                    <span class="min-w-0 flex-1">{!! $resume(__('Dijeda')) !!}<span class="mt-1 block truncate text-lg font-semibold" x-text="local.name"></span></span>
                    <span class="btn-primary btn-sm">{{ __('Lanjutkan') }}</span>
                </a>
            </template>
        @endif

        @if ($next)
            @php($items = $next->items)
            <section class="card overflow-hidden" @if ($open) x-show="gone" @else x-show="!local" @endif>
                <a href="{{ route('routines.show', $next) }}" class="block p-4 pb-3">
                    <p class="text-[13px] text-muted">{{ __('Workout berikutnya') }}@if ($next->day_index !== null) · {{ __('Hari :n', ['n' => $next->day_index + 1]) }}@endif</p>
                    <h3 class="mt-0.5 text-[22px] leading-7 font-semibold">{{ \Illuminate\Support\Str::after($next->name, '· ') }}</h3>
                    <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted tabular-nums">
                        <span class="flex items-center gap-1.5"><x-icon name="dumbbell" class="size-4" />{{ trans_choice(':count gerakan|:count gerakan', $items->count()) }}</span>
                        <span class="flex items-center gap-1.5"><x-icon name="layers" class="size-4" />{{ $items->sum('target_sets') }} set</span>
                        <span class="flex items-center gap-1.5"><x-icon name="clock" class="size-4" />≈ {{ $next->estimatedMinutes() }} {{ __('mnt') }}</span>
                    </p>
                </a>
                @if ($items->isNotEmpty())
                    <ul class="mx-4 border-t border-line py-2 text-[15px]">
                        @foreach ($items->take(4) as $item)
                            <li class="flex items-baseline gap-3 py-1"><span class="min-w-0 flex-1 truncate">{{ $item->exercise->name }}</span><span class="shrink-0 text-sm text-muted tabular-nums">{{ $item->summary() }}</span></li>
                        @endforeach
                        @if ($items->count() > 4)
                            <li class="py-1 text-sm text-muted">{{ __('+:n gerakan lainnya', ['n' => $items->count() - 4]) }}</li>
                        @endif
                    </ul>
                @endif
                <div class="px-4 pb-4">
                    <button type="button" class="btn-primary w-full" @click="startWorkout(@js($next->sessionTemplate()))" @disabled($items->isEmpty())>
                        <x-icon name="play" class="size-4" /> {{ __('Mulai workout') }}
                    </button>
                </div>
            </section>
        @endif
        <button type="button" class="mt-1 flex h-11 w-full items-center justify-center gap-1.5 text-[15px] font-medium text-primary-ink" @click="startWorkout(null)">
            <x-icon name="plus" class="size-4" /> {{ __('Latihan bebas') }}
        </button>
    </div>

    {{-- This week --}}
    <div class="mb-2 flex items-baseline justify-between px-1">
        <h2 class="text-[13px] font-medium text-muted">{{ __('Minggu ini') }}</h2>
        <p class="text-[13px] text-muted tabular-nums">
            <span class="font-medium text-ink">{{ $week['count'] }}/{{ $week['goal'] }}</span> {{ __('sesi') }}
            @if ($week['streak_weeks'] > 0)
                <span class="ml-2 inline-flex items-center gap-1 font-medium text-warn"><x-icon name="flame" class="size-4" :duo="true" />{{ trans_choice(':count minggu beruntun|:count minggu beruntun', $week['streak_weeks']) }}</span>
            @endif
        </p>
    </div>
    <section class="card mb-6 px-3 pt-3 pb-4">
        <ol class="grid grid-cols-7 text-center">
            @foreach ($week['days'] as $day)
                <li>
                    <p @class(['text-[11px]', 'font-semibold text-primary-ink' => $day['today'], 'text-muted' => ! $day['today']])>{{ $day['label'] }}</p>
                    <p @class(['mx-auto mt-1.5 flex size-9 items-center justify-center rounded-full text-sm tabular-nums',
                        'bg-done text-white' => $day['trained'], 'font-semibold ring-[1.5px] ring-primary ring-inset' => $day['today'] && ! $day['trained'], 'text-ink/70' => ! $day['trained'] && ! $day['today']])>
                        @if ($day['trained'])<x-icon name="check" class="size-4" :stroke="2.6" /><span class="sr-only">{{ __('Latihan') }}</span>@else{{ $day['day'] }}@endif
                    </p>
                </li>
            @endforeach
        </ol>
        <div class="mx-1 mt-4 h-1 overflow-hidden rounded-full bg-field" role="progressbar" aria-label="{{ __('Target mingguan') }}" aria-valuemin="0" aria-valuemax="{{ $week['goal'] }}" aria-valuenow="{{ $week['count'] }}">
            <div class="h-full rounded-full bg-done" style="width: {{ $goalPct * 100 }}%"></div>
        </div>
    </section>

    {{-- Plan --}}
    <h2 class="section-title">{{ __('Plan mingguan') }}</h2>
    @if ($plan->isEmpty())
        <x-empty-state icon="calendar" :title="__('Belum ada plan aktif')" :text="__('Buat ulang plan dari profilmu, atau mulai latihan bebas.')">
            <form method="POST" action="{{ route('me.plan.regenerate') }}">@csrf<button class="btn-primary w-full">{{ __('Buat plan') }}</button></form>
        </x-empty-state>
    @else
        <div class="list-group">
            @foreach ($plan as $routine)
                @include('routines._row', ['routine' => $routine, 'next' => $next?->is($routine)])
            @endforeach
        </div>
    @endif
@endsection
