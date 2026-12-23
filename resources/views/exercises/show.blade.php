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
        <div class="lg:grid lg:grid-cols-2 lg:items-start lg:gap-10">
            <div class="lg:sticky lg:top-10">
                {{-- Hero: start/end frames alternate like a flip-book. --}}
                <div data-bleed class="relative -mx-5 -mt-[max(1rem,env(safe-area-inset-top))] mb-5 aspect-[4/3.4] overflow-hidden rounded-b-[36px] bg-white md:mx-0 md:mt-0 md:rounded-[32px]">
                    @forelse ($images as $i => $src)
                        <img src="{{ $src }}" alt="{{ $i === 0 ? $exercise->name : '' }}" class="absolute inset-0 size-full object-cover transition-opacity duration-500" :class="frame === {{ $i }} ? 'opacity-100' : 'opacity-0'">
                    @empty
                        <div class="flex size-full items-center justify-center bg-night text-ember"><x-icon name="dumbbell" class="size-16" :duo="true" /></div>
                    @endforelse
                    <div class="absolute inset-x-0 top-0 flex items-center justify-between p-4 pt-[max(1rem,env(safe-area-inset-top))]">
                        <a href="{{ $back }}" class="icon-btn bg-night/80 text-white backdrop-blur" aria-label="{{ __('Go back') }}"><x-icon name="chevron-left" class="size-5" :stroke="2.2" /></a>
                        @can('update', $exercise)
                            <div class="flex gap-2">
                                <a href="{{ route('exercises.edit', $exercise) }}" class="icon-btn bg-night/80 text-white backdrop-blur" aria-label="{{ __('Edit') }}"><x-icon name="pencil" class="size-5" /></a>
                                <button type="button" class="icon-btn bg-night/80 text-[#FF6B6B] backdrop-blur" @click="confirmDelete = true" aria-label="{{ __('Delete') }}"><x-icon name="trash" class="size-5" /></button>
                            </div>
                        @endcan
                    </div>
                    @if (count($images) > 1)
                        <div class="absolute bottom-4 left-1/2 flex -translate-x-1/2 gap-1.5 rounded-full bg-night/70 px-2.5 py-1.5" aria-hidden="true">
                            @foreach ($images as $i => $src)<span class="h-1.5 rounded-full bg-ember transition-all duration-300" :class="frame === {{ $i }} ? 'w-5' : 'w-1.5 opacity-40'"></span>@endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div>
                <h1 class="display text-d2">{{ $exercise->name }}</h1>
                <div class="mt-3 mb-6 flex flex-wrap gap-2">
                    @foreach (array_filter([$exercise->equipment?->label(), $exercise->mechanic ? ($exercise->mechanic === 'compound' ? __('Compound') : __('Isolation')) : null, $exercise->level ? __(ucfirst($exercise->level)) : null, $exercise->tracking_type->label()]) as $i => $tag)
                        <span @class(['kicker rounded-full px-3 py-1.5 text-[12px]', 'bg-ember text-on-ember' => $i === 0, 'bg-card text-ink' => $i > 0])>{{ $tag }}</span>
                    @endforeach
                </div>

                <div class="segmented mb-6" role="tablist">
                    <button role="tab" class="seg" :class="tab === 'guide' && 'seg-on'" @click="tab = 'guide'" :aria-selected="tab === 'guide'">{{ __('Guide') }}</button>
                    <button role="tab" class="seg" :class="tab === 'history' && 'seg-on'" @click="tab = 'history'" :aria-selected="tab === 'history'">{{ __('History') }}</button>
                </div>

                <div x-show="tab === 'guide'" role="tabpanel" class="space-y-6">
                    <section class="card flex items-center gap-5 p-5">
                        <x-body-map :values="$map" class="w-36 shrink-0" />
                        <dl class="space-y-4">
                            <div><dt class="kicker">{{ __('Primary') }}</dt><dd class="display mt-1 text-[22px]">{{ $primary->map->label()->join(', ') ?: '—' }}</dd></div>
                            <div><dt class="kicker">{{ __('Secondary') }}</dt><dd class="mt-1 text-[15px]">{{ $secondary->map->label()->join(', ') ?: '—' }}</dd></div>
                        </dl>
                    </section>
                    @if ($exercise->instructions)
                        <section>
                            <h2 class="section-title">{{ __('Steps') }}</h2>
                            <ol class="space-y-2">
                                @foreach ($exercise->instructions as $i => $step)
                                    <li class="card flex gap-4 p-4 text-[15px] leading-relaxed">
                                        <span class="display w-8 shrink-0 text-[30px] text-accent">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="pt-0.5">{{ $step }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    @endif
                </div>

                <div x-show="tab === 'history'" x-cloak role="tabpanel" class="space-y-6">
                    @include('exercises._history', ['history' => $history, 'exercise' => $exercise])
                </div>
            </div>
        </div>

        @can('delete', $exercise)
            <x-sheet show="confirmDelete" :title="__('Delete exercise?')">
                <p class="text-muted">{{ __('The exercise and all its set history will be permanently deleted.') }}</p>
                <form method="POST" action="{{ route('exercises.destroy', $exercise) }}" class="mt-6 flex gap-2">
                    @csrf @method('DELETE')
                    <button type="button" class="btn-ghost flex-1" @click="confirmDelete = false">{{ __('Cancel') }}</button>
                    <button class="btn-danger flex-1">{{ __('Delete') }}</button>
                </form>
            </x-sheet>
        @endcan
    </div>
@endsection
