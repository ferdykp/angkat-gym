@extends('layouts.app', ['title' => $routine->name])

@section('content')
    <div x-data>
        <x-page-header :title="$routine->name" :back="route($routine->source->value === 'plan' ? 'training' : 'custom')">
            <a href="{{ route('custom.edit', $routine) }}" class="icon-btn" aria-label="{{ __('Ubah') }}"><x-icon name="pencil" class="size-5" /></a>
        </x-page-header>

        <section class="card mb-4 flex items-center gap-4 p-4">
            <x-body-map :values="$routine->muscleMap()" class="w-36 shrink-0" />
            <dl class="grid flex-1 gap-3 text-sm">
                <div><dt class="text-muted">{{ __('Gerakan') }}</dt><dd class="text-xl font-bold">{{ $routine->items->count() }}</dd></div>
                <div><dt class="text-muted">{{ __('Total set') }}</dt><dd class="text-xl font-bold">{{ $routine->items->sum('target_sets') }}</dd></div>
                <div><dt class="text-muted">{{ __('Durasi') }}</dt><dd class="text-xl font-bold">≈ {{ $routine->estimatedMinutes() }} {{ __('mnt') }}</dd></div>
            </dl>
        </section>

        <ol class="space-y-2">
            @foreach ($routine->items as $item)
                <li @class(['card flex items-center gap-3 p-3', 'border-l-4 border-warn' => $item->superset_group])>
                    <a href="{{ route('exercises.show', $item->exercise) }}" class="size-14 shrink-0 overflow-hidden rounded-xl bg-field">
                        @if ($src = $item->exercise->thumbnailUrl())<img src="{{ $src }}" alt="" loading="lazy" class="size-full object-cover">@endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $item->exercise->name }}</p>
                        <p class="text-sm text-muted">
                            {{ $item->summary() }}
                            @if ($item->target_weight_kg) · {{ \App\Support\Units::weight($item->target_weight_kg) }} @endif
                            · {{ __('istirahat :s dtk', ['s' => $item->rest_seconds]) }}
                        </p>
                        @if ($item->superset_group)<p class="text-xs font-semibold text-warn">{{ __('Superset') }} {{ $item->superset_group }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="fixed inset-x-0 bottom-[6.75rem] z-30 mx-auto max-w-[480px] px-4">
            <button type="button" class="btn-primary h-14 w-full text-base" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($routine->items->isEmpty())>
                <x-icon name="play" class="size-5" /> {{ __('MULAI WORKOUT') }}
            </button>
        </div>
        <div class="h-24"></div>
    </div>
@endsection
