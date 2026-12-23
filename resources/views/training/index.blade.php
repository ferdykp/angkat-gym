@extends('layouts.app', ['title' => __('Latihan')])

@php
    $hour = now()->hour;
    $greeting = $hour < 11 ? __('Selamat pagi') : ($hour < 15 ? __('Selamat siang') : ($hour < 19 ? __('Selamat sore') : __('Selamat malam')));
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
    $goalPct = min(1, $week['count'] / max(1, $week['goal']));
@endphp

@section('content')
    <header class="mb-5 flex items-center gap-3">
        <a href="{{ route('me') }}" class="grad flex size-12 shrink-0 items-center justify-center rounded-2xl text-lg font-bold text-white shadow-[var(--app-glow)]" aria-label="{{ __('Saya') }}">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</a>
        <div class="min-w-0 flex-1">
            <p class="text-[13px] text-muted">{{ $greeting }} · {{ now()->translatedFormat('l, j M') }}</p>
            <h1 class="truncate text-[26px] leading-tight font-bold">{{ $firstName }} <span class="inline-block origin-[70%_70%] animate-[wave_1.6s_ease-in-out_1]">👋</span></h1>
        </div>
    </header>

    @include('partials.install-banner')

    {{-- Resume an open session (server-known, or local-only while unsynced) --}}
    <div x-data="{ local: null }" x-init="local = (await openSessions())[0] ?? null">
        @php($resumeClass = 'mb-4 flex items-center gap-4 rounded-[22px] bg-ink p-4 text-surface shadow-xl')
        @if ($open)
            <a href="{{ route('workouts.session', ['id' => $open->client_uuid]) }}" class="{{ $resumeClass }}"
               x-data="{ gone: false }" x-init="gone = await pendingDelete(@js($open->client_uuid))" x-show="!gone">
                <span class="relative flex size-12 items-center justify-center rounded-2xl bg-done text-white"><span class="absolute inset-0 animate-ping rounded-2xl bg-done/40"></span><x-icon name="play" class="relative size-5" /></span>
                <span class="min-w-0 flex-1"><span class="block text-xs opacity-60">{{ $open->status->value === 'paused' ? __('Dijeda') : __('Sedang berjalan') }}</span><span class="block truncate font-semibold">{{ $open->name }}</span></span>
                <span class="rounded-xl bg-surface/15 px-3.5 py-2 text-sm font-semibold">{{ __('Lanjutkan') }}</span>
            </a>
        @else
            <template x-if="local">
                <a :href="'/session?id=' + local.uuid" class="{{ $resumeClass }}">
                    <span class="flex size-12 items-center justify-center rounded-2xl bg-done text-white"><x-icon name="play" class="size-5" /></span>
                    <span class="min-w-0 flex-1"><span class="block text-xs opacity-60">{{ __('Dijeda') }}</span><span class="block truncate font-semibold" x-text="local.name"></span></span>
                    <span class="rounded-xl bg-surface/15 px-3.5 py-2 text-sm font-semibold">{{ __('Lanjutkan') }}</span>
                </a>
            </template>
        @endif
    </div>

    {{-- Hero: next workout --}}
    @if ($next)
        <section class="mesh relative mb-4 overflow-hidden rounded-[28px] p-5 text-white shadow-[var(--app-glow)]">
            <div class="pointer-events-none absolute -right-2 -bottom-28 w-[150px] [--app-primary:#9AA6FF] [--map-gap:#0E0F1C] [--map-muscle:#30354B] [--map-skin:#1B1E30] [--map-detail:#252940] [&_svg]:drop-shadow-[0_0_24px_rgba(124,92,255,0.45)]">
                <x-body-map :sides="['front']" :values="$next->muscleMap()" />
            </div>
            <p class="text-[11px] font-semibold tracking-[0.16em] text-white/60 uppercase">{{ __('Workout berikutnya') }}</p>
            <h2 class="mt-1 max-w-[70%] text-[26px] leading-tight font-bold">{{ $next->name }}</h2>
            <div class="mt-3 flex max-w-[70%] flex-wrap gap-1.5 text-[12px] font-medium">
                <span class="rounded-full bg-white/12 px-2.5 py-1 backdrop-blur">{{ trans_choice(':count gerakan|:count gerakan', $next->items->count()) }}</span>
                <span class="rounded-full bg-white/12 px-2.5 py-1 backdrop-blur">{{ $next->items->sum('target_sets') }} set</span>
                <span class="rounded-full bg-white/12 px-2.5 py-1 backdrop-blur">≈ {{ $next->estimatedMinutes() }} {{ __('mnt') }}</span>
            </div>
            <button type="button" x-data class="mt-6 inline-flex h-12 items-center gap-2 rounded-2xl bg-white px-6 text-[15px] font-bold text-[#1B1F5E] shadow-lg transition active:scale-95"
                    @click="startWorkout(@js($next->sessionTemplate()))" @disabled($next->items->isEmpty())>
                <x-icon name="play" class="size-4" /> {{ __('MULAI SEKARANG') }}
            </button>
        </section>
    @endif

    {{-- Bento: weekly goal ring + streak + week strip --}}
    <section class="mb-6 grid grid-cols-2 gap-3">
        <div class="card flex items-center gap-3 p-4">
            <div class="relative size-14 shrink-0">
                <svg viewBox="0 0 36 36" class="size-full -rotate-90"><circle cx="18" cy="18" r="15" fill="none" stroke="var(--app-field)" stroke-width="4"/>
                    <circle cx="18" cy="18" r="15" fill="none" stroke="var(--color-done)" stroke-width="4" stroke-linecap="round" pathLength="100" stroke-dasharray="100" stroke-dashoffset="{{ 100 - $goalPct * 100 }}"/></svg>
                <span class="absolute inset-0 flex items-center justify-center text-sm font-bold tabular-nums">{{ $week['count'] }}/{{ $week['goal'] }}</span>
            </div>
            <div class="min-w-0"><p class="eyebrow">{{ __('Target') }}</p><p class="text-[15px] leading-tight font-semibold">{{ __('Minggu ini') }}</p></div>
        </div>
        <div class="card flex items-center gap-3 p-4">
            <span class="tile size-14 bg-warn/12 text-warn"><x-icon name="flame" class="size-7" /></span>
            <div class="min-w-0"><p class="eyebrow">{{ __('Streak') }}</p><p class="text-[15px] leading-tight font-semibold">{{ trans_choice(':count minggu|:count minggu', $week['streak_weeks']) }}</p></div>
        </div>
        <div class="card col-span-2 grid grid-cols-7 gap-1 p-3 text-center">
            @foreach ($week['days'] as $day)
                <div>
                    <p class="text-[10px] font-semibold tracking-wide text-muted uppercase">{{ $day['label'] }}</p>
                    <p @class(['mx-auto mt-1.5 flex size-9 items-center justify-center rounded-xl text-[13px] font-bold transition',
                        'bg-done text-white' => $day['trained'], 'grad text-white' => $day['today'] && ! $day['trained'], 'bg-field text-ink/70' => ! $day['trained'] && ! $day['today']])>
                        @if ($day['trained'])<x-icon name="check" class="size-4" />@else{{ $day['day'] }}@endif
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="mb-3 flex items-end justify-between">
        <div><p class="eyebrow">{{ __('Plan latihan') }}</p><h2 class="text-xl font-bold">{{ __('Jadwal mingguan') }}</h2></div>
        <button type="button" x-data class="btn-soft h-9 rounded-xl px-3 text-[13px]" @click="startWorkout(null)"><x-icon name="plus" class="size-4" /> {{ __('Latihan bebas') }}</button>
    </div>

    @if ($plan->isEmpty())
        <x-empty-state icon="sparkle" :title="__('Belum ada plan aktif')" :text="__('Buat ulang plan dari profilmu, atau mulai latihan bebas.')">
            <form method="POST" action="{{ route('me.plan.regenerate') }}">@csrf<button class="btn-primary w-full">{{ __('BUAT PLAN') }}</button></form>
        </x-empty-state>
    @else
        <div class="space-y-3">
            @foreach ($plan as $routine)
                @include('routines._card', ['routine' => $routine, 'highlight' => $next?->is($routine)])
            @endforeach
        </div>
    @endif
@endsection
