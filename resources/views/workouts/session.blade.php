@extends('layouts.focus', ['title' => __('Sesi workout'), 'padded' => false])

@section('content')
<div x-data="workoutSession({ showGuide: @js($showGuide) })" class="relative flex min-h-dvh flex-col">
    {{-- Not found --}}
    <template x-if="missing">
        <div class="flex flex-1 flex-col justify-center p-4">
            <x-empty-state icon="dumbbell" :title="__('Sesi tidak ditemukan')" :text="__('Sesi ini sudah selesai atau dihapus.')">
                <a href="{{ route('training') }}" class="btn-primary w-full">{{ __('Ke Latihan') }}</a>
            </x-empty-state>
        </div>
    </template>

    <template x-if="s">
        <div class="flex flex-1 flex-col">
            {{-- Header: pause · name + clock · finish --}}
            <header class="sticky top-0 z-30 border-b border-line bg-surface pt-[env(safe-area-inset-top)]">
                <div class="flex h-14 items-center gap-1 px-2">
                    <button type="button" class="icon-btn" @click="pauseMenu = true" aria-label="{{ __('Jeda') }}" data-guide="back"><x-icon name="pause" class="size-5" /></button>
                    <div class="min-w-0 flex-1 text-center">
                        <h1 class="sr-only" x-text="s.name"></h1>
                        <button type="button" class="block min-h-6 w-full truncate text-[13px] text-muted" @click="rename()" x-text="s.name" aria-label="{{ __('Ubah nama workout') }}"></button>
                        <button type="button" class="min-h-6 text-[17px] leading-tight font-semibold tabular-nums" @click="editTimer()" aria-label="{{ __('Koreksi timer') }}" x-text="clock"></button>
                    </div>
                    <button type="button" class="btn btn-sm mr-1 bg-done text-white" @click="requestFinish()">{{ __('Selesai') }}</button>
                </div>
                <div class="h-0.5 bg-line" role="progressbar" aria-label="{{ __('Progres set') }}" :aria-valuenow="totals.done" aria-valuemin="0" :aria-valuemax="totals.sets">
                    <div class="h-full bg-done transition-[width] duration-500" :style="`width: ${progress * 100}%`"></div>
                </div>
            </header>

            {{-- Exercises --}}
            <div class="flex-1 space-y-3 px-3 pt-3 pb-36">
                <template x-if="!s.exercises.length">
                    <x-empty-state icon="dumbbell" :title="__('Latihan bebas')" :text="__('Tambahkan gerakan untuk mulai mencatat.')" />
                </template>

                <template x-for="(e, ei) in s.exercises" :key="e.key">
                    <section class="card overflow-hidden" :class="e.superset_group && 'border-l-[3px] border-warn'">
                        <div class="flex items-center gap-3 py-2 pr-1 pl-3">
                            <a :href="'/exercises/' + e.exercise_id" class="size-11 shrink-0 overflow-hidden rounded-[10px] bg-white ring-1 ring-line" :aria-label="@js(__('Cara melakukan')) + ' ' + (e.exercise?.name ?? '')">
                                <img x-show="e.exercise?.image" :src="e.exercise?.image" alt="" class="size-full object-cover">
                            </a>
                            <button type="button" class="min-w-0 flex-1 py-1 text-left" @click="toggleOpen(e)" :aria-expanded="openKey === e.key">
                                <p class="truncate font-medium" x-text="e.exercise?.name ?? '—'"></p>
                                <p class="text-[13px] tabular-nums" :class="isDone(e) ? 'font-medium text-done-ink' : 'text-muted'">
                                    <span x-text="doneCount(e) + '/' + e.sets.length"></span> set
                                    <span x-show="e.superset_group" class="text-warn">· Superset</span>
                                    <span x-show="e.progression" class="text-done-ink" :title="@js(__('Semua set sesi lalu mencapai target, beban dinaikkan'))"
                                          x-text="'· +' + fmt(weight({ weight_kg: e.progression })) + ' ' + unit + ' ' + @js(__('naik beban'))"></span>
                                </p>
                            </button>
                            <x-icon name="check" class="size-5 shrink-0 text-done-ink" :stroke="2.4" x-show="isDone(e) && openKey !== e.key" />
                            <button type="button" class="icon-btn shrink-0 text-muted" @click="menu = ei" aria-label="{{ __('Opsi gerakan') }}"><x-icon name="more" class="size-5" /></button>
                        </div>

                        <div x-show="openKey === e.key" class="border-t border-line">
                            <p x-show="e.note" class="mx-3 mt-2 rounded-[10px] bg-field px-3 py-2 text-sm" x-text="e.note"></p>
                            <div class="grid grid-cols-[2rem_1fr_4.5rem_4.5rem_2.75rem] items-center gap-2 px-3 pt-2 pb-1 text-xs text-muted" aria-hidden="true">
                                <span class="text-center">{{ __('Set') }}</span>
                                <span>{{ __('Sebelumnya') }}</span>
                                <template x-if="e.exercise?.tracking_type !== 'duration'">
                                    <span class="contents"><span class="text-center" x-text="(e.exercise?.tracking_type === 'bodyweight_reps' ? '+' : '') + unit"></span><span class="text-center">{{ __('Reps') }}</span></span>
                                </template>
                                <template x-if="e.exercise?.tracking_type === 'duration'"><span class="col-span-2 text-center">{{ __('Detik') }}</span></template>
                                <span></span>
                            </div>
                            <template x-for="(set, si) in e.sets" :key="si">
                                <div class="relative grid grid-cols-[2rem_1fr_4.5rem_4.5rem_2.75rem] items-center gap-2 px-3 py-1 transition-colors duration-200"
                                     :class="set.is_completed && 'bg-done-soft'">
                                    <span x-show="si === nextSetIndex(e)" class="absolute inset-y-1.5 left-0 w-[3px] rounded-r bg-primary" aria-hidden="true"></span>
                                    <button type="button" class="mx-auto flex size-8 items-center justify-center rounded-lg text-sm font-semibold tabular-nums"
                                            :class="set.set_type === 'warmup' ? 'text-warn' : set.set_type === 'normal' ? 'text-ink' : 'text-danger'"
                                            @click="openSetType(ei, si)" x-text="setLabel(set, si, e)" :aria-label="@js(__('Jenis set')) + ' ' + (si + 1)"></button>
                                    <button type="button" class="flex min-w-0 items-center gap-1 text-left text-sm text-muted tabular-nums" @click="usePrevious(e, si)" :aria-label="@js(__('Pakai angka sebelumnya'))">
                                        <x-icon name="trophy" class="size-4 shrink-0 animate-[trophy_700ms_var(--ease-out)] text-warn" :duo="true" x-show="set.pr" x-cloak />
                                        <span class="truncate" x-text="previousLabel(e, si)"></span>
                                    </button>
                                    <template x-if="e.exercise?.tracking_type !== 'duration'">
                                        <span class="contents">
                                            <input type="number" inputmode="decimal" step="0.5" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="weight(set)" :placeholder="e.previous?.[si]?.weight_kg ? weight(e.previous[si]) : '—'"
                                                   @change="setField(e, si, 'weight_kg', $event.target.value)" :aria-label="@js(__('Beban')) + ' set ' + (si + 1)">
                                            <input type="number" inputmode="numeric" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="set.reps" :placeholder="e.previous?.[si]?.reps ?? '—'"
                                                   @change="setField(e, si, 'reps', $event.target.value)" :aria-label="@js(__('Reps')) + ' set ' + (si + 1)">
                                        </span>
                                    </template>
                                    <template x-if="e.exercise?.tracking_type === 'duration'">
                                        <input type="number" inputmode="numeric" min="0" class="num-input col-span-2" :class="set.is_completed && 'bg-transparent'"
                                               :value="set.duration_seconds" :placeholder="e.previous?.[si]?.duration_seconds ?? '—'"
                                               @change="setField(e, si, 'duration_seconds', $event.target.value)" :aria-label="@js(__('Detik')) + ' set ' + (si + 1)">
                                    </template>
                                    <button type="button" class="mx-auto flex size-10 items-center justify-center rounded-[10px] transition-colors duration-150"
                                            :class="set.is_completed ? 'pop bg-done text-white' : 'bg-card text-line ring-[1.5px] ring-line ring-inset'"
                                            @click="toggleSet(e, si)" :aria-pressed="set.is_completed" :aria-label="@js(__('Tandai set selesai')) + ' ' + (si + 1)" data-guide="check">
                                        <x-icon name="check" class="size-5" :stroke="2.6" />
                                    </button>
                                </div>
                            </template>
                            <button type="button" class="mt-1 flex h-11 w-full items-center justify-center gap-1.5 border-t border-line text-sm font-medium text-primary-ink" @click="addSet(e)">
                                <x-icon name="plus" class="size-4" /> {{ __('Tambah set') }}
                            </button>
                        </div>
                    </section>
                </template>

                <button type="button" class="btn-secondary w-full text-primary-ink" @click="$dispatch('open-picker', { multiple: true, context: 'session-add' })">
                    <x-icon name="plus" class="size-5" /> {{ __('Tambah gerakan') }}
                </button>
            </div>

            {{-- Footer: the one-tap action --}}
            <footer class="fixed inset-x-0 bottom-0 z-30 mx-auto flex max-w-[480px] gap-2 border-t border-line bg-surface px-3 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <button type="button" class="btn-secondary px-4" @click="completeAll()">{{ __('Semua') }}</button>
                <button type="button" class="btn-primary flex-1" @click="logNext()" data-guide="next">
                    <x-icon name="check" class="size-5" :stroke="2.4" /> {{ __('Catat set berikutnya') }}
                </button>
            </footer>

            @include('workouts._overlays')
        </div>
    </template>
</div>
<x-exercise-picker />
@endsection
