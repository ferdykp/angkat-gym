@extends('layouts.app', ['title' => $routine->name])

@php
    $plan = $routine->day_index !== null;
    $items = $routine->items;
@endphp

@section('content')
    <div x-data="{ menu: false }">
        <div class="lg:grid lg:grid-cols-12 lg:items-start lg:gap-8">
            <div class="lg:sticky lg:top-10 lg:col-span-5">
                <header class="mb-4 flex items-center justify-between">
                    <a href="{{ route($plan ? 'training' : 'custom') }}" class="icon-btn bg-card" aria-label="{{ __('Go back') }}"><x-icon name="chevron-left" class="size-5" :stroke="2.2" /></a>
                    <button type="button" class="icon-btn bg-card" @click="menu = true" aria-label="{{ __('Options') }}"><x-icon name="more" class="size-5" /></button>
                </header>

                <section class="card-night mb-6 p-5">
                    <span class="plate -right-20 -bottom-24 size-64 text-ember" aria-hidden="true"></span>
                    <div class="relative flex items-start gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="kicker text-white/50">{{ $plan ? __('Day :n', ['n' => $routine->day_index + 1]) : __('Custom') }}</p>
                            <h1 class="display mt-2 text-d1">{{ $plan ? \Illuminate\Support\Str::after($routine->name, '· ') : $routine->name }}</h1>
                        </div>
                        <x-body-map :values="$routine->muscleMap()" class="w-28 shrink-0 map-night" />
                    </div>
                    <dl class="relative mt-5 grid grid-cols-3 gap-2">
                        @foreach ([[__('Exercises'), $items->count()], [__('Set'), $items->sum('target_sets')], [__('Minutes'), '±'.$routine->estimatedMinutes()]] as [$label, $value])
                            <div class="rounded-2xl bg-white/[0.06] px-3 py-3"><dt class="kicker text-[11px] text-white/50">{{ $label }}</dt><dd class="stat mt-1 text-[30px]">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                </section>
                <button type="button" class="btn-ember mt-1 mb-6 hidden w-full lg:flex" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($items->isEmpty())>
                    {{ __('Start workout') }} <x-icon name="arrow-right" class="size-5" :stroke="2.4" />
                </button>
            </div>
            <div class="lg:col-span-7">
                <h2 class="section-title">{{ __('Exercise order') }}</h2>
                @if ($items->isEmpty())
                    <x-empty-state icon="dumbbell" :title="__('No exercises yet')">
                        <a href="{{ route('custom.edit', $routine) }}" class="btn-ghost w-full">{{ __('Add exercise') }}</a>
                    </x-empty-state>
                @else
                    <ol class="space-y-2">
                        @foreach ($items as $i => $item)
                            <li>
                                <a href="{{ route('exercises.show', $item->exercise) }}" @class(['card flex items-center gap-3 p-3', 'ring-2 ring-gold/60' => $item->superset_group])>
                                    <span class="num w-6 shrink-0 text-center text-xl text-muted">{{ $i + 1 }}</span>
                                    <span class="size-14 shrink-0 overflow-hidden rounded-2xl bg-white">
                                        @if ($src = $item->exercise->thumbnailUrl())<img src="{{ $src }}" alt="" loading="lazy" class="size-full object-cover">@endif
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-semibold break-words">{{ $item->exercise->name }}</span>
                                        <span class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[13px] text-muted">
                                            <span class="num text-[15px] text-ink">{{ $item->summary() }}</span>
                                            @if ($item->target_weight_kg)<span class="num text-[15px] text-ink">{{ \App\Support\Units::weight($item->target_weight_kg) }}</span>@endif
                                            <span class="flex items-center gap-0.5"><x-icon name="timer" class="size-3.5" />{{ $item->rest_seconds }}s</span>
                                            @if ($item->superset_group)<span class="kicker text-[11px] text-gold">{{ __('Superset') }} {{ $item->superset_group }}</span>@endif
                                        </span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>

        <div class="page-bar bottom-[calc(5.75rem+env(safe-area-inset-bottom))] lg:hidden">
            <button type="button" class="btn-ember w-full shadow-[0_16px_36px_-14px_rgb(0_0_0/0.55)]" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($items->isEmpty())>
                {{ __('Start workout') }} <x-icon name="arrow-right" class="size-5" :stroke="2.4" />
            </button>
        </div>
        <div class="h-20 lg:hidden"></div>

        <x-sheet show="menu" :title="__('Options')">
            <div class="list-group -mx-1 bg-field">
                <a href="{{ route('custom.edit', $routine) }}" class="list-row"><x-icon name="pencil" class="size-5" /> {{ __('Edit') }}</a>
                <form method="POST" action="{{ route('routines.duplicate', $routine) }}">@csrf
                    <button class="list-row"><x-icon name="copy" class="size-5" /> {{ __('Duplicate to Custom') }}</button>
                </form>
                <form method="POST" action="{{ route('routines.destroy', $routine) }}" onsubmit="return confirm(@js(__('Delete this workout?')))">@csrf @method('DELETE')
                    <button class="list-row text-danger"><x-icon name="trash" class="size-5" /> {{ __('Delete') }}</button>
                </form>
            </div>
        </x-sheet>
    </div>
@endsection
