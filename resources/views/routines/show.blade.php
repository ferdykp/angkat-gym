@extends('layouts.app', ['title' => $routine->name])

@section('content')
    <div x-data="{ menu: false }">
        <x-page-header :title="$routine->name" :back="route($routine->source->value === 'plan' ? 'training' : 'custom')">
            <button type="button" class="icon-btn" @click="menu = true" aria-label="{{ __('Opsi') }}"><x-icon name="more" /></button>
        </x-page-header>

        <section class="card mb-6 flex items-center gap-4 p-4">
            <x-body-map :values="$routine->muscleMap()" class="w-32 shrink-0" />
            <dl class="grid flex-1 gap-3">
                <div><dt class="text-[13px] text-muted">{{ __('Gerakan') }}</dt><dd class="stat">{{ $routine->items->count() }}</dd></div>
                <div><dt class="text-[13px] text-muted">{{ __('Total set') }}</dt><dd class="stat">{{ $routine->items->sum('target_sets') }}</dd></div>
                <div><dt class="text-[13px] text-muted">{{ __('Durasi') }}</dt><dd class="stat">≈ {{ $routine->estimatedMinutes() }} <span class="text-base font-normal text-muted">{{ __('mnt') }}</span></dd></div>
            </dl>
        </section>

        <h2 class="section-title">{{ __('Gerakan') }}</h2>
        @if ($routine->items->isEmpty())
            <x-empty-state icon="dumbbell" :title="__('Belum ada gerakan')">
                <a href="{{ route('custom.edit', $routine) }}" class="btn-secondary w-full">{{ __('Tambah gerakan') }}</a>
            </x-empty-state>
        @else
            <ol class="list-group">
                @foreach ($routine->items as $item)
                    <li>
                        <a href="{{ route('exercises.show', $item->exercise) }}" @class(['list-row', 'border-l-[3px] border-warn' => $item->superset_group])>
                            <span class="size-12 shrink-0 overflow-hidden rounded-[10px] bg-white ring-1 ring-line">
                                @if ($src = $item->exercise->thumbnailUrl())<img src="{{ $src }}" alt="" loading="lazy" class="size-full object-cover">@endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-medium">{{ $item->exercise->name }}</span>
                                <span class="block text-[13px] text-muted tabular-nums">
                                    {{ $item->summary() }}@if ($item->target_weight_kg) · {{ \App\Support\Units::weight($item->target_weight_kg) }}@endif · {{ __('istirahat :s dtk', ['s' => $item->rest_seconds]) }}
                                    @if ($item->superset_group)<span class="text-warn"> · {{ __('Superset') }} {{ $item->superset_group }}</span>@endif
                                </span>
                            </span>
                            <x-icon name="chevron-right" class="size-4 shrink-0 text-muted" />
                        </a>
                    </li>
                @endforeach
            </ol>
        @endif

        <div class="fixed inset-x-0 bottom-[calc(3.5rem+env(safe-area-inset-bottom))] z-30 mx-auto max-w-[480px] border-t border-line bg-surface px-4 py-3">
            <button type="button" class="btn-primary w-full" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($routine->items->isEmpty())>
                <x-icon name="play" class="size-4" /> {{ __('Mulai workout') }}
            </button>
        </div>
        <div class="h-20"></div>

        <x-sheet show="menu" :title="$routine->name">
            <div class="list-group -mx-4 rounded-none">
                <a href="{{ route('custom.edit', $routine) }}" class="list-row"><x-icon name="pencil" class="size-5 text-muted" /> {{ __('Ubah') }}</a>
                <form method="POST" action="{{ route('routines.duplicate', $routine) }}">@csrf
                    <button class="list-row"><x-icon name="copy" class="size-5 text-muted" /> {{ __('Duplikat ke Custom') }}</button>
                </form>
                <form method="POST" action="{{ route('routines.destroy', $routine) }}" onsubmit="return confirm(@js(__('Hapus workout ini?')))">@csrf @method('DELETE')
                    <button class="list-row text-danger"><x-icon name="trash" class="size-5" /> {{ __('Hapus') }}</button>
                </form>
            </div>
        </x-sheet>
    </div>
@endsection
