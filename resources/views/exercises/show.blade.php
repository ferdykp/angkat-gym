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
        {{-- Hero image with floating controls --}}
        <div class="relative -mx-4 -mt-4 mb-5 aspect-[4/3.3] overflow-hidden bg-white">
            @forelse ($images as $i => $src)
                <img src="{{ $src }}" alt="{{ $exercise->name }}" class="absolute inset-0 size-full object-cover transition-opacity duration-700" :class="frame === {{ $i }} ? 'opacity-100' : 'opacity-0'">
            @empty
                <div class="mesh flex size-full items-center justify-center text-white/40"><x-icon name="dumbbell" class="size-20" /></div>
            @endforelse
            <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-surface to-transparent"></div>
            <div class="absolute inset-x-0 top-0 flex items-center justify-between p-4 pt-[max(1rem,env(safe-area-inset-top))]">
                <a href="{{ $back }}" class="icon-btn glass" aria-label="{{ __('Kembali') }}"><x-icon name="chevron-left" class="size-5" /></a>
                @can('update', $exercise)
                    <div class="flex gap-2">
                        <a href="{{ route('exercises.edit', $exercise) }}" class="icon-btn glass" aria-label="{{ __('Ubah') }}"><x-icon name="pencil" class="size-5" /></a>
                        <button type="button" class="icon-btn glass text-danger" @click="confirmDelete = true" aria-label="{{ __('Hapus') }}"><x-icon name="trash" class="size-5" /></button>
                    </div>
                @endcan
            </div>
            @if (count($images) > 1)
                <div class="absolute bottom-6 left-1/2 flex -translate-x-1/2 gap-1.5">
                    @foreach ($images as $i => $src)<span class="h-1.5 rounded-full bg-ink/70 transition-all duration-300" :class="frame === {{ $i }} ? 'w-5' : 'w-1.5 opacity-40'"></span>@endforeach
                </div>
            @endif
        </div>

        <h1 class="text-[26px] leading-tight font-bold">{{ $exercise->name }}</h1>
        <div class="mt-3 mb-5 flex flex-wrap gap-2 text-[12px] font-semibold">
            @if ($exercise->equipment)<span class="rounded-full bg-primary-soft px-3 py-1.5 text-primary">{{ $exercise->equipment->label() }}</span>@endif
            @if ($exercise->mechanic)<span class="rounded-full bg-field px-3 py-1.5">{{ $exercise->mechanic === 'compound' ? __('Compound') : __('Isolasi') }}</span>@endif
            @if ($exercise->level)<span class="rounded-full bg-field px-3 py-1.5">{{ __(ucfirst($exercise->level)) }}</span>@endif
            <span class="rounded-full bg-field px-3 py-1.5">{{ $exercise->tracking_type->label() }}</span>
        </div>

        <div class="relative mb-5 grid grid-cols-2 rounded-2xl bg-field p-1 text-sm font-semibold" role="tablist">
            <span class="absolute inset-y-1 left-1 w-[calc(50%-4px)] rounded-xl bg-card shadow-sm transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]" :class="tab === 'history' && 'translate-x-full'"></span>
            <button role="tab" class="relative z-10 py-2.5 transition" :class="tab === 'guide' ? 'text-ink' : 'text-muted'" @click="tab = 'guide'" :aria-selected="tab === 'guide'">{{ __('Panduan') }}</button>
            <button role="tab" class="relative z-10 py-2.5 transition" :class="tab === 'history' ? 'text-ink' : 'text-muted'" @click="tab = 'history'" :aria-selected="tab === 'history'">{{ __('Riwayat') }}</button>
        </div>

        <div x-show="tab === 'guide'" x-transition.opacity class="space-y-4">
            <section class="card p-4">
                <h2 class="section-title">{{ __('Otot yang dilatih') }}</h2>
                <div class="flex items-center gap-4">
                    <x-body-map :values="$map" class="w-44 shrink-0" />
                    <div class="space-y-4 text-sm">
                        <div><p class="eyebrow">{{ __('Utama') }}</p><p class="mt-1 flex flex-wrap gap-1">@forelse ($primary as $m)<span class="rounded-lg bg-primary px-2 py-0.5 text-[12px] font-semibold text-white">{{ $m->label() }}</span>@empty—@endforelse</p></div>
                        <div><p class="eyebrow">{{ __('Pendukung') }}</p><p class="mt-1 flex flex-wrap gap-1">@forelse ($secondary as $m)<span class="rounded-lg bg-primary-soft px-2 py-0.5 text-[12px] font-semibold text-primary">{{ $m->label() }}</span>@empty—@endforelse</p></div>
                    </div>
                </div>
            </section>
            @if ($exercise->instructions)
                <section class="card p-4">
                    <h2 class="section-title">{{ __('Langkah') }}</h2>
                    <ol class="relative space-y-4 before:absolute before:top-3 before:bottom-3 before:left-[13px] before:w-px before:bg-line">
                        @foreach ($exercise->instructions as $i => $step)
                            <li class="relative flex gap-3 text-[15px] leading-relaxed">
                                <span class="grad relative flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white">{{ $i + 1 }}</span>
                                <span class="pt-0.5 text-ink/90">{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        <div x-show="tab === 'history'" x-cloak x-transition.opacity class="space-y-4">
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
