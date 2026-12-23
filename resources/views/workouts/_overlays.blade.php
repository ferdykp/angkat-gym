{{-- Rest timer: full-screen night, a ember ring that drains, scoreboard digits. --}}
<div x-show="restActive" x-cloak x-transition.opacity.duration.250ms class="fixed inset-0 z-40 flex justify-center bg-night text-[#F5F2EC]" role="timer" aria-live="off" aria-label="{{ __('Rest') }}">
    <div class="flex w-full max-w-[480px] flex-col items-center px-5 pt-[max(2.5rem,env(safe-area-inset-top))] pb-[max(1.25rem,env(safe-area-inset-bottom))]">
        <p class="kicker flex items-center gap-1.5 text-white/60"><x-icon name="timer" class="size-4 text-ember" :duo="true" /> {{ __('Rest') }}</p>
        <div class="relative my-auto aspect-square w-full max-w-[320px]">
            <svg viewBox="0 0 100 100" class="size-full -rotate-90" aria-hidden="true">
                <circle cx="50" cy="50" r="45" fill="none" stroke="rgb(255 255 255 / 0.08)" stroke-width="5" />
                <circle cx="50" cy="50" r="45" fill="none" stroke="#FF5A1F" stroke-width="5" stroke-linecap="round" pathLength="100"
                        stroke-dasharray="100" :stroke-dashoffset="100 - 100 * restRemaining / (s.rest_total || 1)" class="transition-[stroke-dashoffset] duration-1000 ease-linear" />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <p class="display text-mega tabular-nums" x-text="Math.floor(restRemaining / 60) + ':' + String(restRemaining % 60).padStart(2, '0')"></p>
                <p class="kicker mt-2 text-white/50" x-text="'/ ' + Math.floor((s.rest_total || 0) / 60) + ':' + String((s.rest_total || 0) % 60).padStart(2, '0')"></p>
            </div>
        </div>
        <div x-show="nextUp" class="mb-5 flex w-full items-center gap-3 rounded-[22px] bg-white/[0.06] p-4">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-ember text-night"><x-icon name="arrow-right" class="size-5" :stroke="2.4" /></span>
            <span class="min-w-0"><span class="kicker block text-[11px] text-white/50">{{ __('Up next') }}</span><span class="block font-semibold break-words" x-text="nextUp"></span></span>
        </div>
        <div class="grid w-full grid-cols-[1fr_1.7fr_1fr] gap-2">
            <button type="button" class="btn bg-white/10 text-white" @click="adjustRest(-15)" aria-label="{{ __('Subtract 15 seconds') }}">−15</button>
            <button type="button" class="btn-ember" @click="skipRest()">{{ __('Skip') }}</button>
            <button type="button" class="btn bg-white/10 text-white" @click="adjustRest(15)" aria-label="{{ __('Add 15 seconds') }}">+15</button>
        </div>
    </div>
</div>

{{-- Pause menu --}}
<div x-show="pauseMenu" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-50 flex justify-center bg-night text-[#F5F2EC]" x-trap.noscroll="pauseMenu" @keydown.escape.window="pauseMenu = false">
    <div class="relative flex w-full max-w-[480px] flex-col overflow-hidden px-5 pt-[max(3rem,env(safe-area-inset-top))] pb-[max(1.25rem,env(safe-area-inset-bottom))]" role="dialog" aria-modal="true" aria-label="{{ __('Pause menu') }}">
        <span class="plate -top-24 -right-24 size-72 text-ember" aria-hidden="true"></span>
        <p class="kicker relative text-ember">{{ __('Paused') }}</p>
        <h2 class="display relative mt-2 text-d2" x-text="s.name"></h2>
        <p class="display relative mt-6 text-mega tabular-nums" x-text="clock"></p>
        <p class="relative mt-1 text-white/60"><span class="num text-xl text-white" x-text="totals.done"></span>/<span x-text="totals.sets"></span> {{ __('sets done') }}</p>
        <div class="relative mt-auto space-y-2">
            <button type="button" class="flex w-full items-center gap-4 rounded-[22px] bg-white/[0.06] p-4 text-left" @click="leaveForNow()"><x-icon name="clock" class="size-6 text-ember" :duo="true" /><span><span class="block font-semibold">{{ __('Away for a while') }}</span><span class="block text-[13px] text-white/50">{{ __('Resume later from Home') }}</span></span></button>
            <button type="button" class="flex w-full items-center gap-4 rounded-[22px] bg-white/[0.06] p-4 text-left" @click="restart()"><x-icon name="refresh" class="size-6 text-white/70" /><span class="font-semibold">{{ __('Start over') }}</span></button>
            <button type="button" class="flex w-full items-center gap-4 rounded-[22px] bg-white/[0.06] p-4 text-left text-[#FF6B6B]" @click="quit()"><x-icon name="trash" class="size-6" /><span class="font-semibold">{{ __('Discard session') }}</span></button>
            <button type="button" class="btn-ember mt-3 w-full" @click="pauseMenu = false"><x-icon name="play" class="size-5" :duo="true" :stroke="2.2" /> {{ __('Resume') }}</button>
        </div>
    </div>
</div>

{{-- Exercise menu --}}
<x-sheet show="menu !== null" close="menu = null" :title="__('Exercise options')">
    <div class="list-group -mx-1 bg-field" x-show="menu !== null">
        <button type="button" class="list-row" @click="ti = menu; menu = null; $dispatch('open-picker', { multiple: false, context: 'session-replace' })"><x-icon name="swap" class="size-5 text-muted" /> {{ __('Replace exercise') }}</button>
        <button type="button" class="list-row" @click="ti = menu; menu = null; sheet = 'note'"><x-icon name="note" class="size-5 text-muted" /> {{ __('Note') }}</button>
        <button type="button" class="list-row" @click="ti = menu; menu = null; sheet = 'rest'"><x-icon name="timer" class="size-5 text-muted" /> {{ __('Change rest time') }}</button>
        <button type="button" class="list-row" x-show="menu > 0" @click="moveExercise(menu, -1)"><x-icon name="arrow-up" class="size-5 text-muted" /> {{ __('Move up') }}</button>
        <button type="button" class="list-row" x-show="menu < s.exercises.length - 1" @click="moveExercise(menu, 1)"><x-icon name="arrow-down" class="size-5 text-muted" /> {{ __('Move down') }}</button>
        <a class="list-row" :href="'/exercises/' + s.exercises[menu]?.exercise_id + '?tab=history'"><x-icon name="history" class="size-5 text-muted" /> {{ __('View history') }}</a>
        <button type="button" class="list-row text-danger" @click="removeExercise(menu)"><x-icon name="trash" class="size-5" /> {{ __('Remove exercise') }}</button>
    </div>
</x-sheet>

{{-- Note --}}
<x-sheet show="sheet === 'note'" close="sheet = null; save()" :title="__('Note')">
    <template x-if="ti !== null && s.exercises[ti]">
        <div>
            <textarea class="input h-auto py-3" rows="4" maxlength="500" x-model="s.exercises[ti].note" placeholder="{{ __('e.g. seat at 4, wide grip') }}" aria-label="{{ __('Note') }}"></textarea>
            <button type="button" class="btn-ember mt-3 w-full" @click="sheet = null; save()">{{ __('Save') }}</button>
        </div>
    </template>
</x-sheet>

{{-- Rest per exercise --}}
<x-sheet show="sheet === 'rest'" close="sheet = null" :title="__('Rest time')">
    <template x-if="ti !== null && s.exercises[ti]">
        <div class="grid grid-cols-4 gap-2">
            @foreach ([0, 30, 45, 60, 75, 90, 120, 150, 180, 240, 300, 420] as $sec)
                <button type="button" class="h-12 rounded-xl font-medium tabular-nums" :class="s.exercises[ti].rest_seconds === {{ $sec }} ? 'bg-ink text-surface' : 'bg-field'"
                        :aria-pressed="s.exercises[ti].rest_seconds === {{ $sec }}" @click="s.exercises[ti].rest_seconds = {{ $sec }}; sheet = null; save()">{{ $sec >= 60 ? floor($sec / 60).':'.str_pad($sec % 60, 2, '0') : ($sec ? $sec.'s' : __('Off')) }}</button>
            @endforeach
        </div>
    </template>
</x-sheet>

{{-- Set type --}}
<x-sheet show="sheet === 'setType'" close="sheet = null" :title="__('Set type')">
    <div class="list-group -mx-1 bg-field">
        @foreach (['normal' => ['1', 'text-ink'], 'warmup' => ['W', 'text-gold'], 'drop' => ['D', 'text-danger'], 'failure' => ['F', 'text-danger']] as $type => [$badge, $color])
            <button type="button" class="list-row" @click="applySetType('{{ $type }}')">
                <span class="flex size-7 items-center justify-center rounded-lg bg-field text-sm font-semibold {{ $color }}">{{ $badge }}</span> {{ \App\Enums\SetType::from($type)->label() }}
            </button>
        @endforeach
        <button type="button" class="list-row text-danger" @click="applySetType('delete')"><x-icon name="trash" class="size-5" /> {{ __('Delete set') }}</button>
    </div>
</x-sheet>

{{-- Finish confirm --}}
<x-sheet show="sheet === 'finish'" close="sheet = null" :title="__('Finish workout?')">
    <dl class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-2xl bg-field py-3"><dt class="kicker text-[11px]">{{ __('Duration') }}</dt><dd class="stat mt-1 text-[26px]" x-text="clock"></dd></div>
        <div class="rounded-2xl bg-field py-3"><dt class="kicker text-[11px]">{{ __('Set') }}</dt><dd class="stat mt-1 text-[26px]" x-text="totals.done"></dd></div>
        <div class="rounded-2xl bg-field py-3"><dt class="kicker text-[11px]">{{ __('Volume') }}</dt><dd class="stat mt-1 text-[26px]" x-text="fmt(Math.round(unit === 'lbs' ? totals.volume * 2.20462 : totals.volume))"></dd></div>
    </dl>
    <p x-show="totals.done < totals.sets" class="mt-3 flex gap-2 text-sm text-muted">
        <x-icon name="alert" class="size-4 shrink-0 translate-y-0.5 text-gold" />
        <span><span x-text="totals.sets - totals.done"></span> {{ __('sets are unchecked and won\'t be saved.') }}</span>
    </p>
    <div class="mt-5 flex gap-2">
        <button type="button" class="btn-ghost flex-1" @click="sheet = null">{{ __('Keep training') }}</button>
        <button type="button" class="btn-ember flex-1" @click="finish()" :disabled="finishing">
            <x-icon name="refresh" class="size-4 animate-spin" x-show="finishing" /> {{ __('Finish') }}
        </button>
    </div>
</x-sheet>

{{-- Offline summary --}}
<div x-show="sheet === 'summary'" x-cloak class="fixed inset-0 z-50 flex justify-center bg-surface">
    <div class="flex w-full max-w-[480px] flex-col px-4 pt-[max(3rem,env(safe-area-inset-top))] pb-[max(1.25rem,env(safe-area-inset-bottom))]" role="dialog" aria-modal="true" aria-label="{{ __('Workout complete!') }}" x-trap.noscroll="sheet === 'summary'">
        <span class="mb-4 flex size-14 items-center justify-center rounded-full bg-ember/25 text-accent"><x-icon name="medal" class="size-7 animate-[trophy_700ms_var(--ease-out)]" :duo="true" /></span>
        <p class="flex items-center gap-1.5 px-1 text-sm font-medium text-accent"><x-icon name="check" class="size-4" :stroke="2.4" /> {{ __('Saved on this device') }}</p>
        <h2 class="mt-2 px-1 text-[28px] leading-[34px] font-semibold">{{ __('Workout complete!') }}</h2>
        <p class="mt-2 px-1 text-muted">{{ __('You\'re offline. Your data is saved and will sync automatically; new records are calculated afterwards.') }}</p>
        <template x-if="summary">
            <dl class="card mt-6 grid grid-cols-3 divide-x divide-line py-4 text-center">
                <div><dt class="text-xs text-muted">{{ __('Duration') }}</dt><dd class="stat" x-text="summary.duration"></dd></div>
                <div><dt class="text-xs text-muted">{{ __('Set') }}</dt><dd class="stat" x-text="summary.done"></dd></div>
                <div><dt class="text-xs text-muted">{{ __('Volume') }}</dt><dd class="stat" x-text="fmt(summary.volume) + ' kg'"></dd></div>
            </dl>
        </template>
        <a href="{{ route('training') }}" class="btn-ember mt-auto w-full">{{ __('Back to Training') }}</a>
    </div>
</div>

{{-- First-run guide --}}
<div x-show="guideStep >= 0" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center bg-black/50 p-3 pb-28">
    @php
        $steps = [
            [__('Check off sets'), __('Tap the checkbox on the right to mark a set done. Tap the set number to make it a warm-up, drop set or failure set.')],
            [__('Log next set'), __('One button logs the next set and starts the rest timer. The screen stays on during the session.')],
            [__('Pause anytime'), __('The pause button at the top left: leave for a while, restart, or discard. Everything is saved even without signal.')],
        ];
    @endphp
    <div class="card w-full max-w-[456px] p-5" role="dialog" aria-modal="true" aria-label="{{ __('Guide') }}" x-trap="guideStep >= 0">
        @foreach ($steps as $i => [$title, $text])
            <div x-show="guideStep === {{ $i }}">
                <p class="text-[13px] text-muted tabular-nums">{{ $i + 1 }} / {{ count($steps) }}</p>
                <h3 class="mt-1 text-lg font-semibold">{{ $title }}</h3>
                <p class="mt-1 text-muted">{{ $text }}</p>
            </div>
        @endforeach
        <div class="mt-5 flex items-center justify-between">
            <button type="button" class="h-11 text-sm font-medium text-muted" @click="endGuide()">{{ __('Skip guide') }}</button>
            <button type="button" class="btn-ember btn-sm" @click="nextGuide()" x-text="guideStep < 2 ? @js(__('Next')) : @js(__('Start'))"></button>
        </div>
    </div>
</div>
