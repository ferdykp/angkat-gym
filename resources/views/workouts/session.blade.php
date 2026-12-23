@extends('layouts.focus', ['title' => __('Sesi workout'), 'padded' => false])

@section('content')
<div x-data="workoutSession({ showGuide: @js($showGuide) })" class="relative flex min-h-dvh flex-col">
    {{-- Not found --}}
    <template x-if="missing">
        <div class="flex flex-1 flex-col justify-center p-6">
            <x-empty-state icon="dumbbell" :title="__('Sesi tidak ditemukan')" :text="__('Sesi ini sudah selesai atau dihapus.')">
                <a href="{{ route('training') }}" class="btn-primary w-full">{{ __('Ke Latihan') }}</a>
            </x-empty-state>
        </div>
    </template>

    <template x-if="s">
        <div class="flex flex-1 flex-col">
            {{-- Header --}}
            <header class="sticky top-0 z-30 bg-surface/90 backdrop-blur-xl">
                <div class="flex items-center gap-2 px-3 pt-3 pb-2">
                    <button type="button" class="icon-btn" @click="pauseMenu = true" aria-label="{{ __('Jeda') }}" data-guide="back"><x-icon name="chevron-left" /></button>
                    <div class="min-w-0 flex-1 text-center">
                        <button type="button" class="max-w-full truncate text-base font-bold" @click="rename()" x-text="s.name"></button>
                        <button type="button" class="mx-auto flex items-center gap-1 text-sm font-semibold text-primary tabular-nums" @click="editTimer()" aria-label="{{ __('Koreksi timer') }}">
                            <x-icon name="clock" class="size-3.5" /><span x-text="clock"></span><x-icon name="pencil" class="size-3 opacity-60" />
                        </button>
                    </div>
                    <button type="button" class="rounded-xl bg-done px-4 py-2 text-sm font-bold text-white active:scale-95" @click="requestFinish()">{{ __('SELESAI') }}</button>
                </div>
                <div class="h-1 bg-line"><div class="h-full bg-done transition-all duration-500" :style="`width: ${progress * 100}%`"></div></div>
            </header>

            {{-- Exercises --}}
            <div class="flex-1 space-y-3 px-3 pt-3 pb-40">
                <template x-if="!s.exercises.length">
                    <x-empty-state icon="dumbbell" :title="__('Latihan bebas')" :text="__('Tambahkan gerakan untuk mulai mencatat.')" />
                </template>

                <template x-for="(e, ei) in s.exercises" :key="e.key">
                    <section class="card overflow-hidden transition" :class="[openKey === e.key && 'ring-2 ring-primary/60', e.superset_group && 'border-l-4 border-warn']">
                        <div class="flex items-center gap-3 p-3">
                            <a :href="'/exercises/' + e.exercise_id" class="relative size-12 shrink-0 overflow-hidden rounded-xl bg-field" aria-label="{{ __('Cara melakukan') }}">
                                <img x-show="e.exercise?.image" :src="e.exercise?.image" alt="" class="size-full object-cover">
                                <span class="absolute right-0.5 bottom-0.5 flex size-4 items-center justify-center rounded-full bg-primary text-[10px] font-bold text-white">?</span>
                            </a>
                            <button type="button" class="min-w-0 flex-1 text-left" @click="toggleOpen(e)" :aria-expanded="openKey === e.key">
                                <p class="truncate font-semibold" x-text="e.exercise?.name ?? '—'"></p>
                                <p class="text-sm" :class="isDone(e) ? 'font-semibold text-done' : 'text-muted'">
                                    <span x-text="doneCount(e) + '/' + e.sets.length"></span> {{ __('Selesai') }}
                                    <span x-show="e.superset_group" class="ml-1 font-semibold text-warn">· Superset</span>
                                </p>
                                <p x-show="e.progression" class="mt-0.5 flex items-center gap-1 text-xs font-semibold text-done" :title="@js(__('Semua set sesi lalu mencapai target, beban dinaikkan'))">
                                    <x-icon name="trending-up" class="size-3.5" /> <span x-text="'+' + fmt(weight({ weight_kg: e.progression })) + ' ' + unit + ' · ' + @js(__('naik beban'))"></span>
                                </p>
                            </button>
                            <span x-show="isDone(e)" class="flex size-7 items-center justify-center rounded-full bg-done text-white"><x-icon name="check" class="size-4" /></span>
                            <button type="button" class="icon-btn -mr-1" @click="menu = ei" aria-label="{{ __('Opsi gerakan') }}"><x-icon name="more" /></button>
                        </div>

                        <div x-show="openKey === e.key" x-transition.opacity.duration.150ms>
                            <p x-show="e.note" class="mx-3 mb-2 rounded-lg bg-warn/10 px-3 py-2 text-sm text-ink" x-text="e.note"></p>
                            <div class="grid grid-cols-[2rem_1fr_4.5rem_4.5rem_2.75rem] items-center gap-2 px-3 pb-1 text-[11px] font-semibold tracking-wide text-muted uppercase">
                                <span class="text-center">{{ __('Set') }}</span>
                                <span>{{ __('Sebelumnya') }}</span>
                                <template x-if="e.exercise?.tracking_type !== 'duration'">
                                    <span class="contents"><span class="text-center" x-text="(e.exercise?.tracking_type === 'bodyweight_reps' ? '+' : '') + unit"></span><span class="text-center">{{ __('Reps') }}</span></span>
                                </template>
                                <template x-if="e.exercise?.tracking_type === 'duration'"><span class="col-span-2 text-center">{{ __('Detik') }}</span></template>
                                <span class="text-center"><x-icon name="check" class="mx-auto size-4" /></span>
                            </div>
                            <template x-for="(set, si) in e.sets" :key="si">
                                <div class="relative grid grid-cols-[2rem_1fr_4.5rem_4.5rem_2.75rem] items-center gap-2 px-3 py-1.5 transition-colors"
                                     :class="set.is_completed ? 'bg-done-soft' : ''">
                                    <span x-show="openKey === e.key && si === nextSetIndex(e)" class="absolute top-1/2 left-0 h-6 w-1 -translate-y-1/2 rounded-r bg-primary"></span>
                                    <button type="button" class="mx-auto flex size-7 items-center justify-center rounded-lg text-sm font-bold"
                                            :class="set.set_type === 'warmup' ? 'text-warn' : set.set_type === 'normal' ? 'text-ink' : 'text-danger'"
                                            @click="openSetType(ei, si)" x-text="setLabel(set, si, e)" aria-label="{{ __('Jenis set') }}"></button>
                                    <button type="button" class="flex min-w-0 items-center gap-1 text-left text-sm text-muted tabular-nums" @click="usePrevious(e, si)">
                                        <x-icon name="trophy" class="size-4 shrink-0 text-warn" x-show="set.pr" x-cloak />
                                        <span class="truncate" x-text="previousLabel(e, si)"></span>
                                    </button>
                                    <template x-if="e.exercise?.tracking_type !== 'duration'">
                                        <span class="contents">
                                            <input type="number" inputmode="decimal" step="0.5" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="weight(set)" :placeholder="e.previous?.[si]?.weight_kg ? weight(e.previous[si]) : '—'"
                                                   @change="setField(e, si, 'weight_kg', $event.target.value)" aria-label="{{ __('Beban') }}">
                                            <input type="number" inputmode="numeric" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="set.reps" :placeholder="e.previous?.[si]?.reps ?? '—'"
                                                   @change="setField(e, si, 'reps', $event.target.value)" aria-label="{{ __('Reps') }}">
                                        </span>
                                    </template>
                                    <template x-if="e.exercise?.tracking_type === 'duration'">
                                        <input type="number" inputmode="numeric" min="0" class="num-input col-span-2" :class="set.is_completed && 'bg-transparent'"
                                               :value="set.duration_seconds" :placeholder="e.previous?.[si]?.duration_seconds ?? '—'"
                                               @change="setField(e, si, 'duration_seconds', $event.target.value)" aria-label="{{ __('Detik') }}">
                                    </template>
                                    <button type="button" class="mx-auto flex size-9 items-center justify-center rounded-xl border-2 transition active:scale-90"
                                            :class="set.is_completed ? 'border-done bg-done text-white' : 'border-line text-transparent'"
                                            @click="toggleSet(e, si)" :aria-pressed="set.is_completed" aria-label="{{ __('Tandai set selesai') }}" data-guide="check">
                                        <x-icon name="check" class="size-5" />
                                    </button>
                                </div>
                            </template>
                            <button type="button" class="m-3 mt-2 w-[calc(100%-1.5rem)] rounded-xl bg-field py-2.5 text-sm font-semibold text-primary" @click="addSet(e)">
                                + {{ __('Tambah set') }}
                            </button>
                        </div>
                    </section>
                </template>

                <button type="button" class="btn-soft w-full border-2 border-dashed border-primary/30 py-4" @click="$dispatch('open-picker', { multiple: true, context: 'session-add' })">
                    <x-icon name="plus" class="size-5" /> {{ __('Tambah gerakan') }}
                </button>
            </div>

            {{-- Footer actions --}}
            <footer class="fixed inset-x-0 bottom-0 z-30 mx-auto max-w-[480px] bg-gradient-to-t from-surface via-surface/95 to-transparent px-3 pt-6 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <div class="flex gap-2">
                    <button type="button" class="btn-ghost flex-1 text-sm" @click="completeAll()">{{ __('SEMUA') }}</button>
                    <button type="button" class="btn-primary flex-[2.5] text-sm" @click="logNext()" data-guide="next">
                        <x-icon name="check" class="size-5" /> {{ __('CATAT SET BERIKUTNYA') }}
                    </button>
                </div>
            </footer>

            @include('workouts._overlays')
        </div>
    </template>
</div>
<x-exercise-picker />
@endsection
