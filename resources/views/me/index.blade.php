@extends('layouts.app', ['title' => __('Saya')])

@php
    $toggle = fn ($name, $checked) => '<input type="hidden" name="'.$name.'" value="0"><input type="checkbox" name="'.$name.'" value="1" class="peer sr-only" onchange="this.form.requestSubmit()" '.($checked ? 'checked' : '').'><span class="relative h-7 w-12 rounded-full bg-line transition peer-checked:bg-primary after:absolute after:top-0.5 after:left-0.5 after:size-6 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>';
@endphp

@section('content')
<div x-data="{ regen: false, del: {{ $errors->deleteAccount->any() ? 'true' : 'false' }}, pwd: {{ $errors->updatePassword->any() ? 'true' : 'false' }} }">
    <header class="mesh relative mb-6 overflow-hidden rounded-[28px] p-5 text-white shadow-[var(--app-glow)]">
        <div class="flex items-center gap-4">
            <div class="flex size-16 shrink-0 items-center justify-center rounded-[22px] bg-white/12 text-2xl font-bold ring-1 ring-white/20 backdrop-blur">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
            <div class="min-w-0">
                <h1 class="truncate text-[24px] leading-tight font-bold">{{ __('Halo, :name', ['name' => \Illuminate\Support\Str::of($user->name)->before(' ')]) }}</h1>
                <p class="truncate text-sm text-white/60">{{ $user->email }}</p>
            </div>
        </div>
        <div class="mt-5 grid grid-cols-3 gap-2 text-center">
            <div class="rounded-2xl bg-white/10 py-2.5"><p class="text-lg font-bold">{{ $stats['workouts'] }}</p><p class="text-[11px] text-white/60">{{ __('Workout') }}</p></div>
            <div class="rounded-2xl bg-white/10 py-2.5"><p class="text-lg font-bold">{{ $profile->days_per_week }}×</p><p class="text-[11px] text-white/60">{{ __('per minggu') }}</p></div>
            <div class="rounded-2xl bg-white/10 py-2.5"><p class="text-lg font-bold">{{ $stats['since']->translatedFormat('M y') }}</p><p class="text-[11px] text-white/60">{{ __('Bergabung') }}</p></div>
        </div>
    </header>

    {{-- Profile --}}
    <h2 class="eyebrow mb-2 px-1">{{ __('Profil saya') }}</h2>
    <section class="card mb-5 divide-y divide-line overflow-hidden">
        <a href="{{ route('me.profile') }}" class="flex items-center gap-3 p-4">
            <x-icon name="user" class="size-5 text-primary" />
            <span class="min-w-0 flex-1"><span class="block font-semibold">{{ __('Ubah jawaban onboarding') }}</span>
                <span class="block truncate text-sm text-muted">{{ $profile->goal->label() }} · {{ $profile->equipment_level->label() }} · {{ $profile->days_per_week }} {{ __('hari') }}</span></span>
            <x-icon name="chevron-right" class="size-5 text-muted" />
        </a>
        <button type="button" class="flex w-full items-center gap-3 p-4 text-left" @click="regen = true">
            <x-icon name="refresh" class="size-5 text-primary" /><span class="flex-1 font-semibold">{{ __('Buat ulang plan') }}</span><x-icon name="chevron-right" class="size-5 text-muted" />
        </button>
    </section>

    {{-- Settings --}}
    <h2 class="eyebrow mb-2 px-1">{{ __('Pengaturan umum') }}</h2>
    <form method="POST" action="{{ route('me.settings') }}" class="card mb-5 divide-y divide-line">
        @csrf @method('PUT')
        @foreach (['weight_unit' => [__('Satuan berat'), ['kg' => 'kg', 'lbs' => 'lbs']], 'length_unit' => [__('Satuan panjang'), ['cm' => 'cm', 'ft' => 'ft']], 'week_starts_on' => [__('Awal minggu'), [1 => __('Senin'), 0 => __('Minggu')]], 'theme' => [__('Tema'), ['system' => __('Sistem'), 'light' => __('Terang'), 'dark' => __('Gelap')]]] as $field => [$label, $options])
            <div class="flex items-center justify-between gap-3 p-4">
                <span class="font-medium">{{ $label }}</span>
                <div class="flex rounded-xl bg-field p-1 text-sm font-semibold">
                    @foreach ($options as $value => $text)
                        <label class="cursor-pointer">
                            <input type="radio" name="{{ $field }}" value="{{ $value }}" class="peer sr-only" onchange="this.form.requestSubmit()" @checked((string) $profile->{$field} === (string) $value)>
                            <span class="block rounded-lg px-3 py-1.5 text-muted peer-checked:bg-card peer-checked:text-primary peer-checked:shadow-sm">{{ $text }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
        <label class="flex items-center justify-between gap-3 p-4">
            <span class="flex items-center gap-3 font-medium"><x-icon name="timer" class="size-5 text-muted" /> {{ __('Istirahat default') }}</span>
            <select name="default_rest_seconds" class="rounded-xl bg-field px-3 py-2 font-semibold" onchange="this.form.requestSubmit()">
                @foreach ([30, 45, 60, 75, 90, 120, 150, 180, 240] as $s)
                    <option value="{{ $s }}" @selected($profile->default_rest_seconds === $s)>{{ floor($s / 60) }}:{{ str_pad($s % 60, 2, '0') }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex cursor-pointer items-center justify-between gap-3 p-4">
            <span class="flex items-center gap-3 font-medium"><x-icon name="volume" class="size-5 text-muted" /> {{ __('Suara timer') }}</span>{!! $toggle('sound_enabled', $profile->sound_enabled) !!}
        </label>
        <label class="flex cursor-pointer items-center justify-between gap-3 p-4">
            <span class="flex items-center gap-3 font-medium"><x-icon name="vibrate" class="size-5 text-muted" /> {{ __('Getar') }}</span>{!! $toggle('vibration_enabled', $profile->vibration_enabled) !!}
        </label>
    </form>

    {{-- Language --}}
    <h2 class="eyebrow mb-2 px-1">{{ __('Bahasa') }}</h2>
    <form method="POST" action="{{ route('me.settings') }}" class="card mb-5 grid grid-cols-2 gap-2 p-2">
        @csrf @method('PUT')
        @foreach (['id' => '🇮🇩 Indonesia', 'en' => '🇬🇧 English'] as $code => $label)
            <button name="locale" value="{{ $code }}" @class(['rounded-xl py-3 font-semibold transition', 'bg-primary text-white' => $profile->locale === $code, 'hover:bg-field' => $profile->locale !== $code])>{{ $label }}</button>
        @endforeach
    </form>

    {{-- Data --}}
    <h2 class="eyebrow mb-2 px-1">{{ __('Data') }}</h2>
    <section class="card mb-5 divide-y divide-line">
        <a href="{{ route('me.export') }}" class="flex items-center gap-3 p-4">
            <x-icon name="download" class="size-5 text-primary" /><span class="flex-1"><span class="block font-semibold">{{ __('Export CSV') }}</span><span class="block text-sm text-muted">{{ __('Semua workout & set (format Hevy)') }}</span></span>
        </a>
        <form method="POST" action="{{ route('me.import.preview') }}" enctype="multipart/form-data" class="p-4" x-data="{ name: '' }">
            @csrf
            <div class="flex items-center gap-3">
                <x-icon name="upload" class="size-5 text-primary" />
                <span class="flex-1"><span class="block font-semibold">{{ __('Import CSV') }}</span><span class="block text-sm text-muted">{{ __('Dari Hevy atau Strong, dengan pratinjau') }}</span></span>
            </div>
            <div class="mt-3 flex gap-2">
                <label class="btn-ghost flex-1 cursor-pointer truncate text-sm">
                    <span x-text="name || @js(__('Pilih file…'))"></span>
                    <input type="file" name="file" accept=".csv,text/csv" class="sr-only" required @change="name = $event.target.files[0]?.name">
                </label>
                <select name="unit" class="rounded-xl bg-field px-3 text-sm font-semibold" aria-label="{{ __('Satuan beban di file') }}">
                    <option value="kg">kg</option><option value="lbs" @selected($profile->weight_unit === 'lbs')>lbs</option>
                </select>
                <button class="btn-primary px-4 text-sm" :disabled="!name">{{ __('Cek') }}</button>
            </div>
            @error('file')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
        </form>
    </section>

    {{-- Account --}}
    <h2 class="eyebrow mb-2 px-1">{{ __('Akun') }}</h2>
    <section class="card mb-5 divide-y divide-line overflow-hidden">
        <div class="flex items-center gap-3 p-4"><x-icon name="user" class="size-5 text-muted" /><span class="min-w-0 flex-1 truncate">{{ $user->email }}</span></div>
        <button type="button" class="flex w-full items-center gap-3 p-4 text-left" @click="pwd = true"><x-icon name="lock" class="size-5 text-muted" /><span class="flex-1 font-medium">{{ __('Ganti password') }}</span><x-icon name="chevron-right" class="size-5 text-muted" /></button>
        <div x-data="installPrompt" x-show="canInstall" x-cloak>
            <button type="button" class="flex w-full items-center gap-3 p-4 text-left" @click="install()"><x-icon name="smartphone" class="size-5 text-muted" /><span class="flex-1 font-medium">{{ __('Pasang aplikasi') }}</span></button>
        </div>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="flex w-full items-center gap-3 p-4 text-left"><x-icon name="logout" class="size-5 text-muted" /><span class="flex-1 font-medium">{{ __('Keluar') }}</span></button>
        </form>
        <button type="button" class="flex w-full items-center gap-3 p-4 text-left text-danger" @click="del = true"><x-icon name="trash" class="size-5" /><span class="flex-1 font-medium">{{ __('Hapus akun') }}</span></button>
    </section>
    <p class="pb-4 text-center text-xs text-muted">Angkat · {{ __('Data exercise: free-exercise-db (public domain)') }}</p>

    <x-sheet show="regen" :title="__('Buat ulang plan?')">
        <p class="text-muted">{{ __('Plan baru disusun dari profilmu sekarang. Plan lama diarsipkan; riwayat latihan tetap aman.') }}</p>
        <form method="POST" action="{{ route('me.plan.regenerate') }}" class="mt-5 flex gap-3">@csrf
            <button type="button" class="btn-ghost flex-1" @click="regen = false">{{ __('Batal') }}</button>
            <button class="btn-primary flex-1">{{ __('BUAT ULANG') }}</button>
        </form>
    </x-sheet>

    <x-sheet show="pwd" :title="__('Ganti password')">
        <form method="POST" action="{{ route('user-password.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-input name="current_password" type="password" bag="updatePassword" :label="__('Password sekarang')" required autocomplete="current-password" />
            <x-input name="password" type="password" bag="updatePassword" :label="__('Password baru')" required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" bag="updatePassword" :label="__('Ulangi password baru')" required autocomplete="new-password" />
            <button class="btn-primary w-full">{{ __('SIMPAN') }}</button>
        </form>
    </x-sheet>

    <x-sheet show="del" :title="__('Hapus akun?')">
        <p class="text-muted">{{ __('Semua workout, plan, rekor, dan gerakan custom akan dihapus permanen. Tindakan ini tidak bisa dibatalkan.') }}</p>
        <form method="POST" action="{{ route('me.destroy') }}" class="mt-4 space-y-4" x-data="{ word: '' }">
            @csrf @method('DELETE')
            <x-input name="confirmation" bag="deleteAccount" :label="__('Ketik :word untuk konfirmasi', ['word' => __('HAPUS')])" x-model="word" autocomplete="off" />
            <x-input name="password" type="password" bag="deleteAccount" :label="__('Password')" required autocomplete="current-password" />
            <button class="btn-danger w-full" :disabled="word !== @js(__('HAPUS'))">{{ __('HAPUS AKUN PERMANEN') }}</button>
        </form>
    </x-sheet>
</div>
@endsection
