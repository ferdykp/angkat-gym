@extends('layouts.app', ['title' => $exercise->name])

@php
    $primary = $exercise->muscles->where('pivot.role', 'primary');
    $secondary = $exercise->muscles->where('pivot.role', 'secondary');
    $map = $secondary->toBase()->mapWithKeys(fn ($m) => [$m->slug => 0.35])->merge($primary->toBase()->mapWithKeys(fn ($m) => [$m->slug => 1]))->all();
    $images = $exercise->imageUrls();
    $back = url()->previous() !== url()->current() ? url()->previous() : route('exercises');
@endphp

@section('content')
    <div x-data="{ tab: new URLSearchParams(location.search).get('tab') || 'guide', frame: 0, confirmDelete: false }"
         x-init="@if (count($images) > 1) setInterval(() => frame = (frame + 1) % {{ count($images) }}, 1200) @endif">
        <x-page-header :title="$exercise->name" :back="$back">
            @can('update', $exercise)
                <a href="{{ route('exercises.edit', $exercise) }}" class="icon-btn" aria-label="{{ __('Ubah') }}"><x-icon name="pencil" class="size-5" /></a>
                <button type="button" class="icon-btn text-danger" @click="confirmDelete = true" aria-label="{{ __('Hapus') }}"><x-icon name="trash" class="size-5" /></button>
            @endcan
        </x-page-header>

        {{-- Start/end frames alternate like a flip-book. --}}
        <div class="relative mb-4 aspect-[4/3] overflow-hidden rounded-2xl bg-white ring-1 ring-line">
            @forelse ($images as $i => $src)
                <img src="{{ $src }}" alt="{{ $i === 0 ? $exercise->name : '' }}" class="absolute inset-0 size-full object-cover transition-opacity duration-500" :class="frame === {{ $i }} ? 'opacity-100' : 'opacity-0'">
            @empty
                <div class="flex size-full items-center justify-center bg-field text-muted"><x-icon name="dumbbell" class="size-12" /></div>
            @endforelse
            @if (count($images) > 1)
                <div class="absolute right-3 bottom-3 flex gap-1" aria-hidden="true">
                    @foreach ($images as $i => $src)<span class="h-1.5 rounded-full bg-ink/60 transition-all duration-300" :class="frame === {{ $i }} ? 'w-4' : 'w-1.5 opacity-40'"></span>@endforeach
                </div>
            @endif
        </div>

        <p class="mb-5 px-1 text-sm text-muted">
            {{ collect([$exercise->equipment?->label(), $exercise->mechanic ? ($exercise->mechanic === 'compound' ? __('Compound') : __('Isolasi')) : null, $exercise->level ? __(ucfirst($exercise->level)) : null, $exercise->tracking_type->label()])->filter()->join(' · ') }}
        </p>

        <div class="segmented mb-5" role="tablist">
            <button role="tab" class="seg" :class="tab === 'guide' && 'seg-active'" @click="tab = 'guide'" :aria-selected="tab === 'guide'">{{ __('Panduan') }}</button>
            <button role="tab" class="seg" :class="tab === 'history' && 'seg-active'" @click="tab = 'history'" :aria-selected="tab === 'history'">{{ __('Riwayat') }}</button>
        </div>

        <div x-show="tab === 'guide'" role="tabpanel" class="space-y-6">
            <section>
                <h2 class="section-title">{{ __('Otot yang dilatih') }}</h2>
                <div class="card flex items-center gap-4 p-4">
                    <x-body-map :values="$map" class="w-36 shrink-0" />
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-[13px] text-muted">{{ __('Utama') }}</dt><dd class="mt-0.5 font-medium">{{ $primary->map->label()->join(', ') ?: '—' }}</dd></div>
                        <div><dt class="text-[13px] text-muted">{{ __('Pendukung') }}</dt><dd class="mt-0.5">{{ $secondary->map->label()->join(', ') ?: '—' }}</dd></div>
                    </dl>
                </div>
            </section>
            @if ($exercise->instructions)
                <section>
                    <h2 class="section-title">{{ __('Langkah') }}</h2>
                    <ol class="list-group">
                        @foreach ($exercise->instructions as $i => $step)
                            <li class="flex gap-3 px-4 py-3 text-[15px] leading-relaxed">
                                <span class="w-5 shrink-0 pt-px text-right font-semibold text-muted tabular-nums">{{ $i + 1 }}</span>
                                <span>{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        <div x-show="tab === 'history'" x-cloak role="tabpanel" class="space-y-6">
            @include('exercises._history', ['history' => $history, 'exercise' => $exercise])
        </div>

        @can('delete', $exercise)
            <x-sheet show="confirmDelete" :title="__('Hapus gerakan?')">
                <p class="text-muted">{{ __('Gerakan dan semua riwayat setnya akan dihapus permanen.') }}</p>
                <form method="POST" action="{{ route('exercises.destroy', $exercise) }}" class="mt-5 flex gap-2">
                    @csrf @method('DELETE')
                    <button type="button" class="btn-ghost flex-1" @click="confirmDelete = false">{{ __('Batal') }}</button>
                    <button class="btn-danger flex-1">{{ __('Hapus') }}</button>
                </form>
            </x-sheet>
        @endcan
    </div>
@endsection
