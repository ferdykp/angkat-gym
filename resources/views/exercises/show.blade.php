@extends('layouts.app', ['title' => $exercise->name])

@php
    $primary = $exercise->muscles->where('pivot.role', 'primary');
    $secondary = $exercise->muscles->where('pivot.role', 'secondary');
    $map = $secondary->toBase()->mapWithKeys(fn ($m) => [$m->slug => 0.35])->merge($primary->toBase()->mapWithKeys(fn ($m) => [$m->slug => 1]))->all();
    $images = $exercise->imageUrls();
    $sessions = collect($history['sessions']);
@endphp

@section('content')
    <div x-data="{ tab: new URLSearchParams(location.search).get('tab') || 'guide', frame: 0, confirmDelete: false }"
         x-init="@if (count($images) > 1) setInterval(() => frame = (frame + 1) % {{ count($images) }}, 1200) @endif">
        <x-page-header :title="$exercise->name" :back="url()->previous() !== url()->current() ? url()->previous() : route('exercises')">
            @can('update', $exercise)
                <a href="{{ route('exercises.edit', $exercise) }}" class="icon-btn" aria-label="{{ __('Ubah') }}"><x-icon name="pencil" class="size-5" /></a>
                <button type="button" class="icon-btn text-danger" @click="confirmDelete = true" aria-label="{{ __('Hapus') }}"><x-icon name="trash" class="size-5" /></button>
            @endcan
        </x-page-header>

        <div class="card relative mb-4 aspect-[4/3] overflow-hidden bg-white">
            @forelse ($images as $i => $src)
                <img src="{{ $src }}" alt="{{ $exercise->name }}" class="absolute inset-0 size-full object-contain transition-opacity duration-500"
                     :class="frame === {{ $i }} ? 'opacity-100' : 'opacity-0'">
            @empty
                <div class="flex size-full items-center justify-center text-muted"><x-icon name="dumbbell" class="size-16" /></div>
            @endforelse
        </div>

        <div class="mb-4 flex flex-wrap gap-2 text-xs font-semibold">
            @if ($exercise->equipment)<span class="rounded-full bg-primary-soft px-3 py-1 text-primary">{{ $exercise->equipment->label() }}</span>@endif
            @if ($exercise->mechanic)<span class="rounded-full bg-field px-3 py-1">{{ $exercise->mechanic === 'compound' ? __('Compound') : __('Isolasi') }}</span>@endif
            @if ($exercise->level)<span class="rounded-full bg-field px-3 py-1">{{ __(ucfirst($exercise->level)) }}</span>@endif
            <span class="rounded-full bg-field px-3 py-1">{{ $exercise->tracking_type->label() }}</span>
        </div>

        <div class="mb-4 grid grid-cols-2 rounded-xl bg-field p-1 text-sm font-semibold" role="tablist">
            <button role="tab" class="rounded-lg py-2 transition" :class="tab === 'guide' ? 'bg-card shadow-sm' : 'text-muted'" @click="tab = 'guide'" :aria-selected="tab === 'guide'">{{ __('Panduan') }}</button>
            <button role="tab" class="rounded-lg py-2 transition" :class="tab === 'history' ? 'bg-card shadow-sm' : 'text-muted'" @click="tab = 'history'" :aria-selected="tab === 'history'">{{ __('Riwayat') }}</button>
        </div>

        <div x-show="tab === 'guide'" class="space-y-4">
            <section class="card p-4">
                <h2 class="section-title">{{ __('Otot yang dilatih') }}</h2>
                <div class="flex items-center gap-4">
                    <x-body-map :values="$map" class="w-40 shrink-0" />
                    <div class="space-y-3 text-sm">
                        <div><p class="text-muted">{{ __('Utama') }}</p><p class="font-semibold">{{ $primary->map->label()->join(', ') ?: '—' }}</p></div>
                        <div><p class="text-muted">{{ __('Pendukung') }}</p><p class="font-semibold">{{ $secondary->map->label()->join(', ') ?: '—' }}</p></div>
                    </div>
                </div>
            </section>
            @if ($exercise->instructions)
                <section class="card p-4">
                    <h2 class="section-title">{{ __('Langkah') }}</h2>
                    <ol class="space-y-3">
                        @foreach ($exercise->instructions as $i => $step)
                            <li class="flex gap-3 text-[15px] leading-relaxed">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xs font-bold text-primary">{{ $i + 1 }}</span>
                                <span>{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        <div x-show="tab === 'history'" x-cloak class="space-y-4">
            @include('exercises._history', ['history' => $history, 'exercise' => $exercise])
        </div>

        @can('delete', $exercise)
            <x-sheet show="confirmDelete" :title="__('Hapus gerakan?')">
                <p class="text-muted">{{ __('Gerakan dan semua riwayat setnya akan dihapus permanen.') }}</p>
                <form method="POST" action="{{ route('exercises.destroy', $exercise) }}" class="mt-5 flex gap-3">
                    @csrf @method('DELETE')
                    <button type="button" class="btn-ghost flex-1" @click="confirmDelete = false">{{ __('Batal') }}</button>
                    <button class="btn-danger flex-1">{{ __('Hapus') }}</button>
                </form>
            </x-sheet>
        @endcan
    </div>
@endsection
