@extends('layouts.focus', ['title' => __('Workout session'), 'padded' => false])

@section('content')
<div x-data="workoutSession({ showGuide: @js($showGuide) })" class="relative flex min-h-dvh flex-col">
    {{-- Not found --}}
    <template x-if="missing">
        <div class="flex flex-1 flex-col justify-center p-4">
            <x-empty-state icon="dumbbell" :title="__('Session not found')" :text="__('This session was finished or deleted.')">
                <a href="{{ route('training') }}" class="btn-ember w-full">{{ __('Go to Training') }}</a>
            </x-empty-state>
        </div>
    </template>

    <template x-if="s">
        <div class="flex flex-1 flex-col">
            {{-- Header: pause · name + clock · finish --}}
            <header class="sticky top-0 z-30 bg-surface/95 pt-[env(safe-area-inset-top)] backdrop-blur">
                <div class="flex min-h-[72px] items-center gap-2 px-3 py-2">
                    <button type="button" class="icon-btn shrink-0 bg-card" @click="pauseMenu = true" aria-label="{{ __('Pause') }}" data-guide="back"><x-icon name="pause" class="size-5" /></button>
                    <div class="min-w-0 flex-1 text-center">
                        <h1 class="sr-only" x-text="s.name"></h1>
                        <button type="button" class="kicker min-h-6 w-full break-words" @click="rename()" x-text="s.name" aria-label="{{ __('Rename workout') }}"></button>
                        <button type="button" class="display min-h-6 text-[34px] tabular-nums" @click="editTimer()" aria-label="{{ __('Correct timer') }}" x-text="clock"></button>
                    </div>
                    <button type="button" class="btn-ember btn-sm shrink-0" @click="requestFinish()">{{ __('Finish') }}</button>
                </div>
                <div class="mx-3 mb-2 h-1.5 overflow-hidden rounded-full bg-field" role="progressbar" aria-label="{{ __('Set progress') }}" :aria-valuenow="totals.done" aria-valuemin="0" :aria-valuemax="totals.sets">
                    <div class="h-full rounded-full bg-ember transition-[width] duration-500 ease-[cubic-bezier(0.2,0.8,0.2,1)]" :style="`width: ${progress * 100}%`"></div>
                </div>
            </header>

            {{-- Exercises --}}
            <div class="flex-1 space-y-3 px-3 pt-2 pb-40">
                <template x-if="!s.exercises.length">
                    <x-empty-state icon="dumbbell" :title="__('Free workout')" :text="__('Add exercises to start logging.')" />
                </template>

                <template x-for="(e, ei) in s.exercises" :key="e.key">
                    <section class="card overflow-hidden transition" :class="[e.superset_group && 'ring-2 ring-gold/50', openKey === e.key && 'ring-2 ring-ember']">
                        <div class="flex items-center gap-3 py-3 pr-2 pl-3">
                            <a :href="'/exercises/' + e.exercise_id" class="size-14 shrink-0 overflow-hidden rounded-2xl bg-white" :aria-label="@js(__('How to')) + ' ' + (e.exercise?.name ?? '')">
                                <img x-show="e.exercise?.image" :src="e.exercise?.image" alt="" class="size-full object-cover">
                            </a>
                            <button type="button" class="min-w-0 flex-1 py-1 text-left" @click="toggleOpen(e)" :aria-expanded="openKey === e.key">
                                <p class="text-[17px] font-semibold break-words" x-text="e.exercise?.name ?? '—'"></p>
                                <p class="text-[13px] tabular-nums" :class="isDone(e) ? 'font-medium text-accent' : 'text-muted'">
                                    <span x-text="doneCount(e) + '/' + e.sets.length"></span> set
                                    <span x-show="e.superset_group" class="text-gold">· Superset</span>
                                    <span x-show="e.progression" class="text-accent" :title="@js(__('You hit every target last time, so the weight goes up'))"
                                          x-text="'· +' + fmt(weight({ weight_kg: e.progression })) + ' ' + unit + ' ' + @js(__('weight up'))"></span>
                                </p>
                            </button>
                            <span x-show="isDone(e) && openKey !== e.key" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-ember text-on-ember"><x-icon name="check" class="size-4" :stroke="3" /></span>
                            <button type="button" class="icon-btn shrink-0 text-muted" @click="menu = ei" aria-label="{{ __('Exercise options') }}"><x-icon name="more" class="size-5" /></button>
                        </div>

                        <div x-show="openKey === e.key" class="border-t border-line">
                            <p x-show="e.note" class="mx-3 mt-2 rounded-[10px] bg-field px-3 py-2 text-sm" x-text="e.note"></p>
                            <div class="kicker grid grid-cols-[2rem_1fr_3.75rem_3.75rem_2.75rem] items-center gap-1.5 max-[359px]:grid-cols-[2rem_1fr_1fr_2.75rem] min-[380px]:grid-cols-[2.25rem_1fr_4.5rem_4.5rem_2.75rem] min-[380px]:gap-2 px-3 pt-3 pb-1 text-[11px]" aria-hidden="true">
                                <span class="text-center">{{ __('Set') }}</span>
                                <span class="max-[359px]:hidden">{{ __('Previous') }}</span>
                                <template x-if="!isTimed(e)">
                                    <span class="contents"><span class="text-center" x-text="(type(e) === 'bodyweight_reps' ? '±' : '') + unit"
                                          :title="type(e) === 'bodyweight_reps' ? @js(__('Added weight; negative = assistance (assisted pull-up)')) : null"></span><span class="text-center">{{ __('Reps') }}</span></span>
                                </template>
                                <template x-if="type(e) === 'duration'"><span class="contents"><span class="text-center">{{ __('Min') }}</span><span class="text-center">{{ __('Sec') }}</span></span></template>
                                <template x-if="type(e) === 'distance_duration'"><span class="contents"><span class="text-center" x-text="distUnit"></span><span class="text-center">{{ __('Min') }}</span></span></template>
                                <span></span>
                            </div>
                            <template x-for="(set, si) in e.sets" :key="si">
                                <div class="relative grid grid-cols-[2rem_1fr_3.75rem_3.75rem_2.75rem] items-center gap-1.5 max-[359px]:grid-cols-[2rem_1fr_1fr_2.75rem] min-[380px]:grid-cols-[2.25rem_1fr_4.5rem_4.5rem_2.75rem] min-[380px]:gap-2 px-3 py-1.5 transition-colors duration-200"
                                     :class="set.is_completed && 'bg-ember/20 dark:bg-ember/10'">
                                    <span x-show="si === nextSetIndex(e)" class="absolute inset-y-2 left-0 w-1 rounded-r-full bg-ember" aria-hidden="true"></span>
                                    <button type="button" class="num mx-auto flex size-9 items-center justify-center rounded-full bg-field text-lg"
                                            :class="set.set_type === 'warmup' ? 'text-gold' : set.set_type === 'normal' ? 'text-ink' : 'text-danger'"
                                            @click="openSetType(ei, si)" x-text="setLabel(set, si, e)" :aria-label="@js(__('Set type')) + ' ' + (si + 1)"></button>
                                    <button type="button" class="num flex min-w-0 items-center gap-1 text-left text-[15px] text-muted max-[359px]:hidden" @click="usePrevious(e, si)" :aria-label="@js(__('Use previous numbers'))">
                                        <x-icon name="trophy" class="size-4 shrink-0 animate-[trophy_700ms_var(--ease-out)] text-gold" :duo="true" x-show="set.pr" x-cloak />
                                        <span class="block  break-words" x-text="previousLabel(e, si)"></span>
                                    </button>
                                    <template x-if="!isTimed(e)">
                                        <span class="contents">
                                            {{-- Bodyweight: no inputmode/min so iOS shows a keyboard with "−" for assistance. --}}
                                            <input type="number" step="0.5" :inputmode="type(e) === 'bodyweight_reps' ? null : 'decimal'" :min="type(e) === 'bodyweight_reps' ? null : 0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="weight(set)" :placeholder="e.previous?.[si]?.weight_kg ? weight(e.previous[si]) : '—'"
                                                   @change="setField(e, si, 'weight_kg', $event.target.value)" :aria-label="@js(__('Load')) + ' set ' + (si + 1)">
                                            <input type="number" inputmode="numeric" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="set.reps" :placeholder="e.previous?.[si]?.reps ?? '—'"
                                                   @change="setField(e, si, 'reps', $event.target.value)" :aria-label="@js(__('Reps')) + ' set ' + (si + 1)">
                                        </span>
                                    </template>
                                    <template x-if="type(e) === 'duration'">
                                        <span class="contents">
                                            <input type="number" inputmode="numeric" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="minutes(set.duration_seconds)" :placeholder="e.previous?.[si]?.duration_seconds ? minutes(e.previous[si].duration_seconds) : '—'"
                                                   @change="setDuration(e, si, 'min', $event.target.value)" :aria-label="@js(__('Minutes')) + ' set ' + (si + 1)">
                                            <input type="number" inputmode="numeric" min="0" max="59" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="seconds(set.duration_seconds)" :placeholder="e.previous?.[si]?.duration_seconds ? seconds(e.previous[si].duration_seconds) : '—'"
                                                   @change="setDuration(e, si, 'sec', $event.target.value)" :aria-label="@js(__('Seconds')) + ' set ' + (si + 1)">
                                        </span>
                                    </template>
                                    <template x-if="type(e) === 'distance_duration'">
                                        <span class="contents">
                                            <input type="number" inputmode="decimal" step="0.01" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="toDistance(set.distance_m)" :placeholder="e.previous?.[si]?.distance_m ? toDistance(e.previous[si].distance_m) : '—'"
                                                   @change="setField(e, si, 'distance_m', $event.target.value)" :aria-label="@js(__('Distance')) + ' set ' + (si + 1)">
                                            <input type="number" inputmode="decimal" step="0.1" min="0" class="num-input" :class="set.is_completed && 'bg-transparent'"
                                                   :value="cardioMinutes(set.duration_seconds)" :placeholder="e.previous?.[si]?.duration_seconds ? cardioMinutes(e.previous[si].duration_seconds) : '—'"
                                                   @change="setDuration(e, si, 'cardio', $event.target.value)" :aria-label="@js(__('Minutes')) + ' set ' + (si + 1)">
                                        </span>
                                    </template>
                                    <button type="button" class="mx-auto flex size-11 items-center justify-center rounded-full transition-colors duration-150"
                                            :class="set.is_completed ? 'pop bg-ember text-on-ember' : 'bg-field text-muted/40'"
                                            @click="toggleSet(e, si)" :aria-pressed="set.is_completed" :aria-label="@js(__('Mark set done')) + ' ' + (si + 1)" data-guide="check">
                                        <x-icon name="check" class="size-5" :stroke="2.6" />
                                    </button>
                                </div>
                            </template>
                            {{-- Timed exercises: stopwatch for the next set; Stop logs the time and checks the set. --}}
                            <template x-if="isTimed(e) && (setTimerFor(e) || nextSetIndex(e) >= 0)">
                                <div class="mx-3 mt-2">
                                    <button type="button" x-show="!setTimerFor(e)" class="btn-ghost h-12 w-full gap-2 text-accent" @click="startSetTimer(e)" :disabled="!!s.set_timer">
                                        <x-icon name="timer" class="size-5" /> <span x-text="@js(__('Start timer')) + ' · ' + @js(__('Set')) + ' ' + (nextSetIndex(e) + 1)"></span>
                                    </button>
                                    <div x-show="setTimerFor(e)" class="flex items-center gap-3 rounded-[18px] bg-night p-2 pl-4 text-[#F5F2EC]" role="timer" aria-live="off">
                                        <p class="display min-w-0 flex-1 text-3xl tabular-nums">
                                            <span x-text="fmtClock(setTimerSeconds)"></span><span class="text-lg text-white/50" x-show="setTimerFor(e)?.target" x-text="' / ' + fmtClock(setTimerFor(e)?.target ?? 0)"></span>
                                        </p>
                                        <button type="button" class="icon-btn text-white/60" @click="cancelSetTimer()" aria-label="{{ __('Cancel timer') }}"><x-icon name="x" class="size-5" /></button>
                                        <button type="button" class="btn-ember h-11 px-5" @click="stopSetTimer()">{{ __('Stop & log') }}</button>
                                    </div>
                                </div>
                            </template>
                            <button type="button" class="kicker mt-1 flex h-12 w-full items-center justify-center gap-1.5 border-t border-line text-ink" @click="addSet(e)">
                                <x-icon name="plus" class="size-4" /> {{ __('Add set') }}
                            </button>
                        </div>
                    </section>
                </template>

                <button type="button" class="flex h-16 w-full items-center justify-center gap-2 rounded-[26px] border-2 border-dashed border-line font-display text-lg font-bold uppercase " @click="$dispatch('open-picker', { multiple: true, context: 'session-add' })">
                    <x-icon name="plus" class="size-5" /> {{ __('Add exercise') }}
                </button>
            </div>

            {{-- Footer: the one-tap action --}}
            <footer class="focus-col fixed inset-x-0 bottom-0 z-30 flex items-center gap-2 bg-gradient-to-t from-surface via-surface/95 to-transparent px-3 pt-6 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <button type="button" class="btn-ghost size-16 shrink-0 px-0 text-sm" @click="completeAll()" aria-label="{{ __('Check all sets of this exercise') }}">{{ __('All') }}</button>
                <button type="button" class="btn-ember h-16 min-w-0 flex-1 flex-col gap-0 leading-none" @click="logNext()" data-guide="next">
                    <span class="flex items-center gap-2"><x-icon name="check" class="size-5" :stroke="2.8" /> {{ __('Log set') }}</span>
                    <span class="block num mt-1 max-w-full px-2 text-[13px] font-semibold normal-case break-words" x-show="nextUp" x-text="nextUp"></span>
                </button>
            </footer>

            @include('workouts._overlays')
        </div>
    </template>
</div>
<x-exercise-picker />
@endsection
