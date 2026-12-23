@extends('layouts.app', ['title' => __('Latihan')])

@php
    $hour = now()->hour;
    $greeting = $hour < 11 ? __('Selamat pagi') : ($hour < 15 ? __('Selamat siang') : ($hour < 19 ? __('Selamat sore') : __('Selamat malam')));
@endphp

@section('content')
    <header class="mb-5 flex items-center justify-between">
        <div>
            <p class="text-sm text-muted">{{ now()->translatedFormat('l, j F') }}</p>
            <h1 class="text-[28px] leading-tight font-bold">{{ $greeting }}, {{ \Illuminate\Support\Str::of($user->name)->before(' ') }} 👋</h1>
        </div>
        <a href="{{ route('me') }}" class="flex size-11 items-center justify-center rounded-full bg-primary-soft text-lg font-bold text-primary" aria-label="{{ __('Saya') }}">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</a>
    </header>

    {{-- Resume (server-known or local-only unsynced session) --}}
    <div x-data="{ local: null }" x-init="local = (await openSessions())[0] ?? null">
        @if ($open)
            <a href="{{ route('workouts.session', ['id' => $open->client_uuid]) }}" class="mb-4 flex items-center gap-4 rounded-2xl bg-ink p-4 text-card">
                <span class="flex size-12 items-center justify-center rounded-full bg-done text-white"><x-icon name="play" class="size-5" /></span>
                <span class="min-w-0 flex-1"><span class="block text-xs opacity-70">{{ $open->status->value === 'paused' ? __('Dijeda') : __('Sedang berjalan') }}</span><span class="block truncate font-bold">{{ $open->name }}</span></span>
                <span class="rounded-xl bg-card/15 px-4 py-2 text-sm font-bold">{{ __('Lanjutkan') }}</span>
            </a>
        @else
            <template x-if="local">
                <a :href="'/session?id=' + local.uuid" class="mb-4 flex items-center gap-4 rounded-2xl bg-ink p-4 text-card">
                    <span class="flex size-12 items-center justify-center rounded-full bg-done text-white"><x-icon name="play" class="size-5" /></span>
                    <span class="min-w-0 flex-1"><span class="block text-xs opacity-70">{{ __('Dijeda') }}</span><span class="block truncate font-bold" x-text="local.name"></span></span>
                    <span class="rounded-xl bg-card/15 px-4 py-2 text-sm font-bold">{{ __('Lanjutkan') }}</span>
                </a>
            </template>
        @endif
    </div>

    {{-- This week --}}
    <section class="card mb-5 p-4">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="font-bold">{{ __('Minggu ini') }}</h2>
            <span class="flex items-center gap-1 text-sm font-semibold {{ $week['streak_weeks'] ? 'text-warn' : 'text-muted' }}"><x-icon name="flame" class="size-4" /> {{ trans_choice(':count minggu beruntun|:count minggu beruntun', $week['streak_weeks']) }}</span>
        </div>
        <div class="grid grid-cols-7 gap-1.5 text-center">
            @foreach ($week['days'] as $day)
                <div>
                    <p class="text-[11px] font-medium text-muted">{{ $day['label'] }}</p>
                    <p @class(['mx-auto mt-1 flex size-9 items-center justify-center rounded-full text-sm font-bold',
                        'bg-done text-white' => $day['trained'], 'ring-2 ring-primary text-primary' => $day['today'] && ! $day['trained'], 'bg-field' => ! $day['trained'] && ! $day['today']])>
                        @if ($day['trained'])<x-icon name="check" class="size-4" />@else{{ $day['day'] }}@endif
                    </p>
                </div>
            @endforeach
        </div>
        <div class="mt-4">
            <div class="mb-1 flex justify-between text-xs font-medium text-muted"><span>{{ __('Target mingguan') }}</span><span>{{ $week['count'] }}/{{ $week['goal'] }} {{ __('hari') }}</span></div>
            <div class="h-2 overflow-hidden rounded-full bg-field"><div class="h-full rounded-full bg-done" style="width: {{ min(100, $week['count'] / max(1, $week['goal']) * 100) }}%"></div></div>
        </div>
    </section>

    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-lg font-bold">{{ __('Plan latihan') }}</h2>
        <button type="button" x-data class="text-sm font-semibold text-primary" @click="startWorkout(null)">+ {{ __('Latihan bebas') }}</button>
    </div>

    @if ($plan->isEmpty())
        <x-empty-state icon="sparkle" :title="__('Belum ada plan aktif')" :text="__('Buat ulang plan dari profilmu, atau mulai latihan bebas.')">
            <form method="POST" action="{{ route('me.plan.regenerate') }}">@csrf<button class="btn-primary w-full">{{ __('BUAT PLAN') }}</button></form>
        </x-empty-state>
    @else
        <div class="space-y-3">
            @foreach ($plan as $routine)
                @include('routines._card', ['routine' => $routine, 'withMap' => true, 'highlight' => $next?->is($routine)])
            @endforeach
        </div>
    @endif
@endsection
