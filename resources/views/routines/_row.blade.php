{{-- One routine as a list row: tap opens detail, play button starts it. $next = suggested next workout. --}}
@php
    $items = $routine->items;
    $plan = $routine->day_index !== null;
@endphp
<div class="flex items-center" x-data>
    <a href="{{ route('routines.show', $routine) }}" class="list-row min-w-0 flex-1 pr-2">
        @if ($plan)
            <span class="w-5 shrink-0 text-center text-[15px] font-semibold text-muted tabular-nums">{{ $routine->day_index + 1 }}</span>
        @endif
        <span class="min-w-0 flex-1">
            <span class="flex items-center gap-2">
                <span class="truncate font-medium">{{ $plan ? \Illuminate\Support\Str::after($routine->name, '· ') : $routine->name }}</span>
                @if ($next ?? false)<span class="shrink-0 rounded-md bg-primary-soft px-1.5 py-px text-[11px] font-medium text-primary-ink">{{ __('Berikutnya') }}</span>@endif
            </span>
            <span class="mt-0.5 block truncate text-[13px] text-muted">
                @if ($plan)
                    {{ trans_choice(':count gerakan|:count gerakan', $items->count()) }} · ≈ {{ $routine->estimatedMinutes() }} {{ __('mnt') }}
                    @if ($routine->last_performed_at) · {{ $routine->last_performed_at->diffForHumans() }} @endif
                @else
                    {{ $items->pluck('exercise.name')->take(4)->join(', ') ?: __('Belum ada gerakan') }}
                @endif
            </span>
        </span>
    </a>
    <button type="button" class="icon-btn mr-2 shrink-0 text-primary-ink" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($items->isEmpty())
            aria-label="{{ __('Mulai :name', ['name' => $routine->name]) }}"><x-icon name="play" class="size-5" /></button>
</div>
