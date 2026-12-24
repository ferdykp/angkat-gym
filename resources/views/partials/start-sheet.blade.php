{{-- Global Start sheet, opened by the ember button in the tab bar. Data: AppServiceProvider view composer. --}}
<div x-data="{ open: false, local: null, busy: null }" @start-open.window="open = true; local = (await openSessions())[0] ?? null"
     x-init="new URLSearchParams(location.search).has('start') && $nextTick(() => $dispatch('start-open'))">
    <x-sheet show="open" :title="__('Start training')">
        @php($resume = $startOpen ? ['href' => route('workouts.session', ['id' => $startOpen->client_uuid]), 'name' => $startOpen->name] : null)
        <template x-if="{{ $resume ? 'true' : 'local' }}">
            <a :href="{{ $resume ? \Illuminate\Support\Js::from($resume['href']) : "'/session?id=' + local.uuid" }}" class="card-night mb-4 flex items-center gap-4 p-4">
                <span class="relative flex size-12 shrink-0 items-center justify-center rounded-full bg-ember text-night">
                    <span class="pulse-ring absolute inset-0 rounded-full bg-ember"></span><x-icon name="play" class="relative size-5" :duo="true" :stroke="2.2" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="kicker block text-ember">{{ __('In progress') }}</span>
                    <span class="block display mt-1 text-2xl break-words" x-text="{{ $resume ? \Illuminate\Support\Js::from($resume['name']) : 'local.name' }}"></span>
                </span>
                <x-icon name="arrow-right" class="size-5" />
            </a>
        </template>

        @if ($startRoutines->isNotEmpty())
            <p class="section-title mt-1">{{ __('Plans') }}</p>
            <div class="list-group -mx-1 bg-field">
                @foreach ($startRoutines as $r)
                    @php($plan = $r->day_index !== null)
                    <button type="button" class="list-row" :disabled="busy !== null" @click="busy = {{ $r->id }}; startWorkout({ routine_id: {{ $r->id }}, name: @js($r->name), exercises: [] }).finally(() => busy = null)">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-card">
                            @if ($plan)<span class="display text-xl">{{ str_pad($r->day_index + 1, 2, '0', STR_PAD_LEFT) }}</span>@else<x-icon name="pencil" class="size-5" />@endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold break-words">{{ $plan ? \Illuminate\Support\Str::after($r->name, '· ') : $r->name }}</span>
                            <span class="block text-[13px] text-muted">{{ $plan ? __('Day :n', ['n' => $r->day_index + 1]) : __('Custom') }} · {{ trans_choice(':count exercise|:count exercises', $r->items_count) }}</span>
                        </span>
                        <x-icon name="refresh" class="size-5 animate-spin text-muted" x-show="busy === {{ $r->id }}" x-cloak />
                        <x-icon name="play" class="size-5 text-accent" :duo="true" x-show="busy !== {{ $r->id }}" />
                    </button>
                @endforeach
            </div>
        @endif
        <button type="button" class="btn-ghost mt-4 w-full" @click="startWorkout(null)"><x-icon name="plus" class="size-5" :stroke="2.2" /> {{ __('Free workout') }}</button>
    </x-sheet>
</div>
