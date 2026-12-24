@extends('layouts.app', ['title' => __('Me')])

@php
    $toggle = fn ($name, $checked, $label) => '<input type="hidden" name="'.$name.'" value="0"><input type="checkbox" role="switch" aria-label="'.e($label).'" name="'.$name.'" value="1" class="peer sr-only" onchange="this.form.requestSubmit()" '.($checked ? 'checked' : '').'><span class="relative h-[30px] w-[50px] shrink-0 rounded-full bg-line transition-colors peer-checked:bg-ember peer-focus-visible:outline-2 peer-focus-visible:outline-ink after:absolute after:top-0.5 after:left-0.5 after:size-[26px] after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-5"></span>';
@endphp

@section('content')
<div x-data="{ regen: false, del: {{ $errors->deleteAccount->any() ? 'true' : 'false' }}, pwd: {{ $errors->updatePassword->any() ? 'true' : 'false' }} }">
    <div class="lg:grid lg:grid-cols-12 lg:items-start lg:gap-8">
        <div class="lg:sticky lg:top-10 lg:col-span-5">
            <header class="mb-4 flex items-center justify-between">
                <a href="{{ route('training') }}" class="icon-btn bg-card" aria-label="{{ __('Go back') }}"><x-icon name="chevron-left" class="size-5" :stroke="2.2" /></a>
                <a href="{{ route('me.profile') }}" class="btn-ghost btn-sm bg-card"><x-icon name="pencil" class="size-4" /> {{ __('Edit profile') }}</a>
            </header>

            <section class="card-night mb-3 p-5">
                <span class="plate -right-20 -bottom-24 size-64 text-ember" aria-hidden="true"></span>
                <div class="relative flex items-center gap-4">
                    <span class="relative flex size-20 shrink-0 items-center justify-center rounded-full bg-ember font-display text-4xl font-extrabold text-night ring-4 ring-ember/25 ring-offset-4 ring-offset-night" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <p class="kicker text-ember">{{ $profile->experience->label() }}</p>
                        <h1 class="display mt-1 text-d2 break-words">{{ $user->name }}</h1>
                        <p class="text-sm text-white/50 break-words">{{ __('Joined :date', ['date' => $stats['since']->translatedFormat('F Y')]) }}</p>
                    </div>
                </div>
                <dl class="relative mt-5 grid grid-cols-3 gap-2">
                    @foreach ([[__('Workouts'), $stats['workouts']], [__('Target'), $profile->days_per_week.'×'], [__('Duration'), $profile->session_minutes."'"]] as [$label, $value])
                        <div class="rounded-2xl bg-white/[0.06] px-3 py-3"><dt class="kicker text-[11px] text-white/50">{{ $label }}</dt><dd class="num mt-1 text-[22px] leading-tight break-words">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </section>
            <a href="{{ route('nutrition') }}" class="card mb-3 flex w-full items-center gap-4 p-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-field"><x-icon name="flame" class="size-5 text-accent" :duo="true" /></span>
                <span class="min-w-0 flex-1"><span class="block font-semibold">{{ __('Nutrition plan') }}</span><span class="block text-[13px] text-muted">{{ __('Daily calories, protein and water for your goal') }}</span></span>
                <x-icon name="chevron-right" class="size-5 text-muted" />
            </a>
            <button type="button" class="card mb-8 flex w-full items-center gap-4 p-4 text-left" @click="regen = true">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-ember text-on-ember"><x-icon name="refresh" class="size-5" :stroke="2.2" /></span>
                <span class="min-w-0 flex-1"><span class="block font-semibold">{{ __('Regenerate plan') }}</span><span class="block text-[13px] text-muted">{{ __('Build a new program from your current profile') }}</span></span>
                <x-icon name="chevron-right" class="size-5 text-muted" />
            </button>
        </div>
        <div class="lg:col-span-7">
            {{-- Settings --}}
            <h2 class="section-title">{{ __('General settings') }}</h2>
            <form method="POST" action="{{ route('me.settings') }}" class="list-group mb-8">
                @csrf @method('PUT')
                @foreach (['weight_unit' => ['scale', __('Weight unit'), ['kg' => 'kg', 'lbs' => 'lbs']], 'length_unit' => ['ruler', __('Length unit'), ['cm' => 'cm', 'ft' => 'ft']], 'week_starts_on' => ['calendar', __('Week starts on'), [1 => __('Monday'), 0 => __('Sunday')]], 'theme' => ['moon', __('Theme'), ['system' => __('System'), 'light' => __('Light'), 'dark' => __('Dark')]]] as $field => [$icon, $label, $options])
                    <fieldset class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-2.5">
                        <legend class="sr-only">{{ $label }}</legend>
                        <span class="flex items-center gap-3" aria-hidden="true"><x-icon :name="$icon" class="size-5 text-muted" />{{ $label }}</span>
                        <div class="segmented text-[13px]">
                            @foreach ($options as $value => $text)
                                <label class="cursor-pointer">
                                    <input type="radio" name="{{ $field }}" value="{{ $value }}" class="peer sr-only" onchange="this.form.requestSubmit()" @checked((string) $profile->{$field} === (string) $value)>
                                    <span class="seg h-8 px-3.5 peer-checked:bg-ink peer-checked:text-surface peer-checked:ring-1 peer-checked:ring-0 peer-focus-visible:outline-2 peer-focus-visible:outline-ink">{{ $text }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <label class="flex min-h-12 items-center justify-between gap-3 px-4 py-2.5">
                    <span class="flex items-center gap-3"><x-icon name="timer" class="size-5 text-muted" />{{ __('Default rest') }}</span>
                    <select name="default_rest_seconds" class="h-9 rounded-[10px] bg-field px-3 text-sm font-medium tabular-nums" onchange="this.form.requestSubmit()">
                        @foreach ([30, 45, 60, 75, 90, 120, 150, 180, 240] as $s)
                            <option value="{{ $s }}" @selected($profile->default_rest_seconds === $s)>{{ floor($s / 60) }}:{{ str_pad($s % 60, 2, '0') }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex min-h-12 cursor-pointer items-center justify-between gap-3 px-4 py-2.5">
                    <span class="flex items-center gap-3"><x-icon name="volume" class="size-5 text-muted" />{{ __('Timer sound') }}</span>{!! $toggle('sound_enabled', $profile->sound_enabled, __('Timer sound')) !!}
                </label>
                <label class="flex min-h-12 cursor-pointer items-center justify-between gap-3 px-4 py-2.5">
                    <span class="flex items-center gap-3"><x-icon name="vibrate" class="size-5 text-muted" />{{ __('Vibration') }}</span>{!! $toggle('vibration_enabled', $profile->vibration_enabled, __('Vibration')) !!}
                </label>
                <label class="flex min-h-12 cursor-pointer items-center justify-between gap-3 px-4 py-2.5">
                    <span class="flex items-center gap-3"><x-icon name="volume" class="size-5 text-muted" /><span><span class="block">{{ __('Voice countdown') }}</span><span class="block text-[13px] text-muted">{{ __('Says 3, 2, 1 and the next set out loud') }}</span></span></span>{!! $toggle('voice_enabled', $profile->voice_enabled, __('Voice countdown')) !!}
                </label>
            </form>

            {{-- Notifications: Web Push for this device + daily reminder on training days --}}
            <h2 class="section-title">{{ __('Notifications') }}</h2>
            <section class="list-group mb-8">
                @if (config('services.webpush.public_key'))
                    <div class="flex min-h-12 flex-wrap items-center justify-between gap-3 px-4 py-2.5"
                         x-data="{ on: false, busy: false, blocked: false }"
                         x-init="blocked = 'Notification' in window && Notification.permission === 'denied'; on = !!(await (await navigator.serviceWorker?.getRegistration())?.pushManager?.getSubscription())">
                        <span class="flex items-center gap-3"><x-icon name="smartphone" class="size-5 text-muted" />
                            <span><span class="block">{{ __('Push on this device') }}</span>
                                <span class="block text-[13px] text-muted" x-text="blocked ? @js(__('Blocked in the browser settings')) : @js(__('Rest alerts on a locked phone and reminders'))"></span></span>
                        </span>
                        <button type="button" class="btn-ghost btn-sm" :disabled="busy || blocked" :aria-pressed="on"
                                @click="busy = true; try { on ? await pushUnsubscribe() : await pushSubscription(true); on = !!(await (await navigator.serviceWorker?.getRegistration())?.pushManager.getSubscription()) } finally { busy = false }"
                                x-text="on ? @js(__('Turn off')) : @js(__('Turn on'))"></button>
                    </div>
                @endif
                <form method="POST" action="{{ route('me.settings') }}" class="flex min-h-12 flex-wrap items-center justify-between gap-3 px-4 py-2.5">
                    @csrf @method('PUT')
                    <label for="reminder_time" class="flex items-center gap-3"><x-icon name="bell" class="size-5 text-muted" />
                        <span><span class="block">{{ __('Training reminder') }}</span><span class="block text-[13px] text-muted">{{ __('On your training days, unless you already trained') }}</span></span>
                    </label>
                    <input id="reminder_time" type="time" name="reminder_time" value="{{ $profile->reminder_time ? substr($profile->reminder_time, 0, 5) : '' }}" class="h-9 rounded-[10px] bg-field px-3 text-sm font-medium tabular-nums" onchange="this.form.requestSubmit()">
                </form>
            </section>

            {{-- Language --}}
            <h2 class="section-title">{{ __('Language') }}</h2>
            <form method="POST" action="{{ route('me.settings') }}" class="list-group mb-8">
                @csrf @method('PUT')
                @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $code => $label)
                    <button name="locale" value="{{ $code }}" class="list-row justify-between" @if ($profile->locale === $code) aria-current="true" @endif>
                        <span class="flex items-center gap-3" lang="{{ $code }}"><x-icon name="globe" class="size-5 text-muted" />{{ $label }}</span>
                        @if ($profile->locale === $code)<x-icon name="check" class="size-5 text-accent" :stroke="2.4" />@endif
                    </button>
                @endforeach
            </form>

            {{-- Data --}}
            <h2 class="section-title">{{ __('Data') }}</h2>
            <section class="list-group mb-8">
                <a href="{{ route('me.export') }}" class="list-row">
                    <x-icon name="download" class="size-5 text-muted" /><span class="flex-1"><span class="block">{{ __('Export CSV') }}</span><span class="block text-[13px] text-muted">{{ __('All workouts & sets (Hevy format)') }}</span></span>
                </a>
                <form method="POST" action="{{ route('me.import.preview') }}" enctype="multipart/form-data" class="px-4 py-3" x-data="{ name: '' }">
                    @csrf
                    <div class="flex items-center gap-3">
                        <x-icon name="upload" class="size-5 text-muted" />
                        <span class="flex-1"><span class="block">{{ __('Import CSV') }}</span><span class="block text-[13px] text-muted">{{ __('From Hevy or Strong, with preview') }}</span></span>
                    </div>
                    <div class="mt-3 flex gap-2">
                        <label class="btn-ghost btn-sm min-w-0 flex-1 cursor-pointer">
                            <span class="block  break-words" x-text="name || @js(__('Choose file…'))"></span>
                            <input type="file" name="file" accept=".csv,text/csv" class="sr-only" required @change="name = $event.target.files[0]?.name">
                        </label>
                        <select name="unit" class="h-9 rounded-[10px] bg-field px-3 text-sm font-medium" aria-label="{{ __('Weight unit in file') }}">
                            <option value="kg">kg</option><option value="lbs" @selected($profile->weight_unit === 'lbs')>lbs</option>
                        </select>
                        <button class="btn-ember btn-sm" :disabled="!name">{{ __('Check') }}</button>
                    </div>
                    @error('file')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
                </form>
            </section>

            {{-- Account --}}
            <h2 class="section-title">{{ __('Account') }}</h2>
            <section class="list-group mb-8">
                <div class="flex min-h-12 items-center justify-between gap-3 px-4 py-3"><span class="flex items-center gap-3"><x-icon name="mail" class="size-5 text-muted" />{{ __('Email') }}</span><span class="block min-w-0 text-muted break-words">{{ $user->email }}</span></div>
                <button type="button" class="list-row" @click="pwd = true"><x-icon name="lock" class="size-5 text-muted" /><span class="flex-1">{{ __('Change password') }}</span><x-icon name="chevron-right" class="size-4 text-muted" /></button>
                <div x-data="installPrompt" x-show="canInstall" x-cloak>
                    <button type="button" class="list-row" @click="install()"><x-icon name="smartphone" class="size-5 text-muted" /><span class="flex-1">{{ __('Install app') }}</span></button>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="list-row"><x-icon name="logout" class="size-5 text-muted" /><span class="flex-1">{{ __('Quit') }}</span></button>
                </form>
            </section>
            <section class="list-group mb-8">
                <button type="button" class="list-row text-danger" @click="del = true"><x-icon name="trash" class="size-5" /><span class="flex-1">{{ __('Delete account') }}</span></button>
            </section>
            <x-logo size="size-8" class="mx-auto mb-2 flex w-fit" />
            <p class="pb-2 text-center text-xs text-muted">{{ __('Exercise data: free-exercise-db (public domain)') }}</p>
        </div>
    </div>

    <x-sheet show="regen" :title="__('Regenerate plan?')">
        <p class="text-muted">{{ __('A new plan is built from your current profile. The old plan is archived; your history stays safe.') }}</p>
        <form method="POST" action="{{ route('me.plan.regenerate') }}" class="mt-5 flex gap-2">@csrf
            <button type="button" class="btn-ghost flex-1" @click="regen = false">{{ __('Cancel') }}</button>
            <button class="btn-ember flex-1">{{ __('Regenerate') }}</button>
        </form>
    </x-sheet>

    <x-sheet show="pwd" :title="__('Change password')">
        <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-input name="current_password" type="password" bag="updatePassword" :label="__('Current password')" required autocomplete="current-password" />
            <x-input name="password" type="password" bag="updatePassword" :label="__('New password')" required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" bag="updatePassword" :label="__('Confirm new password')" required autocomplete="new-password" />
            <button class="btn-ember w-full">{{ __('Save') }}</button>
        </form>
    </x-sheet>

    <x-sheet show="del" :title="__('Delete account?')">
        <p class="text-muted">{{ __('All workouts, plans, records and custom exercises will be permanently deleted. This can\'t be undone.') }}</p>
        <form method="POST" action="{{ route('me.destroy') }}" class="mt-4 space-y-4" x-data="{ word: '' }">
            @csrf @method('DELETE')
            <x-input name="confirmation" bag="deleteAccount" :label="__('Type :word to confirm', ['word' => __('DELETE')])" x-model="word" autocomplete="off" />
            <x-input name="password" type="password" bag="deleteAccount" :label="__('Password')" required autocomplete="current-password" />
            <button class="btn-danger w-full" :disabled="word !== @js(__('DELETE'))">{{ __('Delete account permanently') }}</button>
        </form>
    </x-sheet>
</div>
@endsection
