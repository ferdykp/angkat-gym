@extends('layouts.app', ['title' => __('Saya')])

@php
    $toggle = fn ($name, $checked, $label) => '<input type="hidden" name="'.$name.'" value="0"><input type="checkbox" role="switch" aria-label="'.e($label).'" name="'.$name.'" value="1" class="peer sr-only" onchange="this.form.requestSubmit()" '.($checked ? 'checked' : '').'><span class="relative h-[30px] w-[50px] shrink-0 rounded-full bg-line transition-colors peer-checked:bg-done peer-focus-visible:outline-2 peer-focus-visible:outline-primary after:absolute after:top-0.5 after:left-0.5 after:size-[26px] after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-5"></span>';
@endphp

@section('content')
<div x-data="{ regen: false, del: {{ $errors->deleteAccount->any() ? 'true' : 'false' }}, pwd: {{ $errors->updatePassword->any() ? 'true' : 'false' }} }">
    <x-page-header :title="__('Saya')" />

    {{-- Profile --}}
    <section class="list-group mb-6">
        <a href="{{ route('me.profile') }}" class="list-row py-4">
            <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-primary-soft text-lg font-semibold text-primary-ink" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-[17px] font-semibold">{{ $user->name }}</span>
                <span class="block truncate text-[13px] text-muted">{{ $profile->goal->label() }} · {{ $profile->days_per_week }}× {{ __('per minggu') }} · {{ trans_choice(':count workout|:count workout', $stats['workouts']) }}</span>
            </span>
            <x-icon name="chevron-right" class="size-4 shrink-0 text-muted" />
        </a>
        <button type="button" class="list-row" @click="regen = true">
            <x-icon name="refresh" class="size-5 text-primary-ink" /><span class="flex-1">{{ __('Buat ulang plan') }}</span><x-icon name="chevron-right" class="size-4 text-muted" />
        </button>
    </section>

    {{-- Settings --}}
    <h2 class="section-title">{{ __('Pengaturan umum') }}</h2>
    <form method="POST" action="{{ route('me.settings') }}" class="list-group mb-6">
        @csrf @method('PUT')
        @foreach (['weight_unit' => ['scale', __('Satuan berat'), ['kg' => 'kg', 'lbs' => 'lbs']], 'length_unit' => ['ruler', __('Satuan panjang'), ['cm' => 'cm', 'ft' => 'ft']], 'week_starts_on' => ['calendar', __('Awal minggu'), [1 => __('Senin'), 0 => __('Minggu')]], 'theme' => ['moon', __('Tema'), ['system' => __('Sistem'), 'light' => __('Terang'), 'dark' => __('Gelap')]]] as $field => [$icon, $label, $options])
            <fieldset class="flex items-center justify-between gap-3 px-4 py-2.5">
                <legend class="sr-only">{{ $label }}</legend>
                <span class="flex items-center gap-3" aria-hidden="true"><x-icon :name="$icon" class="size-5 text-muted" />{{ $label }}</span>
                <div class="segmented text-[13px]">
                    @foreach ($options as $value => $text)
                        <label class="cursor-pointer">
                            <input type="radio" name="{{ $field }}" value="{{ $value }}" class="peer sr-only" onchange="this.form.requestSubmit()" @checked((string) $profile->{$field} === (string) $value)>
                            <span class="seg h-8 peer-checked:bg-card peer-checked:text-ink peer-checked:ring-1 peer-checked:ring-line peer-focus-visible:outline-2 peer-focus-visible:outline-primary">{{ $text }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <label class="flex min-h-12 items-center justify-between gap-3 px-4 py-2.5">
            <span class="flex items-center gap-3"><x-icon name="timer" class="size-5 text-muted" />{{ __('Istirahat default') }}</span>
            <select name="default_rest_seconds" class="h-9 rounded-[10px] bg-field px-3 text-sm font-medium tabular-nums" onchange="this.form.requestSubmit()">
                @foreach ([30, 45, 60, 75, 90, 120, 150, 180, 240] as $s)
                    <option value="{{ $s }}" @selected($profile->default_rest_seconds === $s)>{{ floor($s / 60) }}:{{ str_pad($s % 60, 2, '0') }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex min-h-12 cursor-pointer items-center justify-between gap-3 px-4 py-2.5">
            <span class="flex items-center gap-3"><x-icon name="volume" class="size-5 text-muted" />{{ __('Suara timer') }}</span>{!! $toggle('sound_enabled', $profile->sound_enabled, __('Suara timer')) !!}
        </label>
        <label class="flex min-h-12 cursor-pointer items-center justify-between gap-3 px-4 py-2.5">
            <span class="flex items-center gap-3"><x-icon name="vibrate" class="size-5 text-muted" />{{ __('Getar') }}</span>{!! $toggle('vibration_enabled', $profile->vibration_enabled, __('Getar')) !!}
        </label>
    </form>

    {{-- Language --}}
    <h2 class="section-title">{{ __('Bahasa') }}</h2>
    <form method="POST" action="{{ route('me.settings') }}" class="list-group mb-6">
        @csrf @method('PUT')
        @foreach (['id' => 'Bahasa Indonesia', 'en' => 'English'] as $code => $label)
            <button name="locale" value="{{ $code }}" class="list-row justify-between" @if ($profile->locale === $code) aria-current="true" @endif>
                <span class="flex items-center gap-3" lang="{{ $code }}"><x-icon name="globe" class="size-5 text-muted" />{{ $label }}</span>
                @if ($profile->locale === $code)<x-icon name="check" class="size-5 text-primary-ink" :stroke="2.4" />@endif
            </button>
        @endforeach
    </form>

    {{-- Data --}}
    <h2 class="section-title">{{ __('Data') }}</h2>
    <section class="list-group mb-6">
        <a href="{{ route('me.export') }}" class="list-row">
            <x-icon name="download" class="size-5 text-muted" /><span class="flex-1"><span class="block">{{ __('Export CSV') }}</span><span class="block text-[13px] text-muted">{{ __('Semua workout & set (format Hevy)') }}</span></span>
        </a>
        <form method="POST" action="{{ route('me.import.preview') }}" enctype="multipart/form-data" class="px-4 py-3" x-data="{ name: '' }">
            @csrf
            <div class="flex items-center gap-3">
                <x-icon name="upload" class="size-5 text-muted" />
                <span class="flex-1"><span class="block">{{ __('Import CSV') }}</span><span class="block text-[13px] text-muted">{{ __('Dari Hevy atau Strong, dengan pratinjau') }}</span></span>
            </div>
            <div class="mt-3 flex gap-2">
                <label class="btn-ghost btn-sm min-w-0 flex-1 cursor-pointer">
                    <span class="truncate" x-text="name || @js(__('Pilih file…'))"></span>
                    <input type="file" name="file" accept=".csv,text/csv" class="sr-only" required @change="name = $event.target.files[0]?.name">
                </label>
                <select name="unit" class="h-9 rounded-[10px] bg-field px-3 text-sm font-medium" aria-label="{{ __('Satuan beban di file') }}">
                    <option value="kg">kg</option><option value="lbs" @selected($profile->weight_unit === 'lbs')>lbs</option>
                </select>
                <button class="btn-primary btn-sm" :disabled="!name">{{ __('Cek') }}</button>
            </div>
            @error('file')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
        </form>
    </section>

    {{-- Account --}}
    <h2 class="section-title">{{ __('Akun') }}</h2>
    <section class="list-group mb-6">
        <div class="flex min-h-12 items-center justify-between gap-3 px-4 py-3"><span class="flex items-center gap-3"><x-icon name="mail" class="size-5 text-muted" />{{ __('Email') }}</span><span class="min-w-0 truncate text-muted">{{ $user->email }}</span></div>
        <button type="button" class="list-row" @click="pwd = true"><x-icon name="lock" class="size-5 text-muted" /><span class="flex-1">{{ __('Ganti password') }}</span><x-icon name="chevron-right" class="size-4 text-muted" /></button>
        <div x-data="installPrompt" x-show="canInstall" x-cloak>
            <button type="button" class="list-row" @click="install()"><x-icon name="smartphone" class="size-5 text-muted" /><span class="flex-1">{{ __('Pasang aplikasi') }}</span></button>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="list-row"><x-icon name="logout" class="size-5 text-muted" /><span class="flex-1">{{ __('Keluar') }}</span></button>
        </form>
    </section>
    <section class="list-group mb-6">
        <button type="button" class="list-row text-danger" @click="del = true"><x-icon name="trash" class="size-5" /><span class="flex-1">{{ __('Hapus akun') }}</span></button>
    </section>
    <x-logo size="size-7" class="mx-auto mb-2 flex w-fit text-muted" />
    <p class="pb-2 text-center text-xs text-muted">{{ __('Bergabung :date', ['date' => $stats['since']->translatedFormat('F Y')]) }} · {{ __('Data exercise: free-exercise-db (public domain)') }}</p>

    <x-sheet show="regen" :title="__('Buat ulang plan?')">
        <p class="text-muted">{{ __('Plan baru disusun dari profilmu sekarang. Plan lama diarsipkan; riwayat latihan tetap aman.') }}</p>
        <form method="POST" action="{{ route('me.plan.regenerate') }}" class="mt-5 flex gap-2">@csrf
            <button type="button" class="btn-ghost flex-1" @click="regen = false">{{ __('Batal') }}</button>
            <button class="btn-primary flex-1">{{ __('Buat ulang') }}</button>
        </form>
    </x-sheet>

    <x-sheet show="pwd" :title="__('Ganti password')">
        <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-input name="current_password" type="password" bag="updatePassword" :label="__('Password sekarang')" required autocomplete="current-password" />
            <x-input name="password" type="password" bag="updatePassword" :label="__('Password baru')" required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" bag="updatePassword" :label="__('Ulangi password baru')" required autocomplete="new-password" />
            <button class="btn-primary w-full">{{ __('Simpan') }}</button>
        </form>
    </x-sheet>

    <x-sheet show="del" :title="__('Hapus akun?')">
        <p class="text-muted">{{ __('Semua workout, plan, rekor, dan gerakan custom akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.') }}</p>
        <form method="POST" action="{{ route('me.destroy') }}" class="mt-4 space-y-4" x-data="{ word: '' }">
            @csrf @method('DELETE')
            <x-input name="confirmation" bag="deleteAccount" :label="__('Ketik :word untuk konfirmasi', ['word' => __('HAPUS')])" x-model="word" autocomplete="off" />
            <x-input name="password" type="password" bag="deleteAccount" :label="__('Password')" required autocomplete="current-password" />
            <button class="btn-danger w-full" :disabled="word !== @js(__('HAPUS'))">{{ __('Hapus akun permanen') }}</button>
        </form>
    </x-sheet>
</div>
@endsection
