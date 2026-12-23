{{-- Routine card for Training (plan) and Custom tabs. $highlight = suggested next workout. --}}
@php
    $items = $routine->items;
    $map = $withMap ?? false ? $routine->muscleMap() : [];
@endphp
<article x-data="{ open: false, menu: false }" @class(['card overflow-hidden', 'ring-2 ring-primary' => $highlight ?? false])>
    @if ($highlight ?? false)
        <div class="flex items-center gap-1.5 bg-primary px-4 py-1.5 text-xs font-semibold text-white"><x-icon name="sparkle" class="size-3.5" /> {{ __('Workout berikutnya') }}</div>
    @endif
    <div class="p-4">
        <div class="flex items-start gap-3">
            <a href="{{ route('routines.show', $routine) }}" class="min-w-0 flex-1">
                <h3 class="truncate text-lg font-bold">{{ $routine->name }}</h3>
                <p class="text-sm text-muted">
                    {{ trans_choice(':count gerakan|:count gerakan', $items->count()) }} · ≈ {{ $routine->estimatedMinutes() }} {{ __('mnt') }}
                </p>
            </a>
            @if ($map)
                <x-body-map :values="$map" class="w-16 shrink-0" />
            @endif
            <button type="button" class="icon-btn -mt-1 -mr-2" @click="menu = true" aria-label="{{ __('Opsi') }}"><x-icon name="more" /></button>
        </div>

        <ul class="mt-3 space-y-1.5">
            @foreach ($items as $i => $item)
                <li @if ($i >= 3) x-show="open" x-cloak @endif class="flex items-center gap-3 text-[15px]">
                    <span class="w-16 shrink-0 font-semibold text-primary tabular-nums">{{ $item->summary() }}</span>
                    <span class="truncate">{{ $item->exercise->name }}</span>
                </li>
            @endforeach
        </ul>
        @if ($items->count() > 3)
            <button type="button" class="mt-2 text-sm font-semibold text-primary" @click="open = !open"
                    x-text="open ? @js(__('Sembunyikan')) : @js(__('Lihat semua (:n)', ['n' => $items->count()]))"></button>
        @endif

        <div class="mt-4 flex items-center justify-between gap-3">
            <p class="text-xs text-muted">
                @if ($routine->last_performed_at)
                    {{ __('Terakhir: :when', ['when' => $routine->last_performed_at->diffForHumans()]) }}
                @else
                    {{ __('Belum pernah dikerjakan') }}
                @endif
            </p>
            <button type="button" class="btn-primary px-6 py-2.5 text-sm" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($items->isEmpty())>
                <x-icon name="play" class="size-4" /> {{ __('MULAI') }}
            </button>
        </div>
    </div>

    <x-sheet show="menu" :title="$routine->name">
        <div class="space-y-1">
            <a href="{{ route('routines.show', $routine) }}" class="flex items-center gap-3 rounded-xl p-3 font-medium hover:bg-field"><x-icon name="list" class="size-5 text-muted" /> {{ __('Lihat detail') }}</a>
            <a href="{{ route('custom.edit', $routine) }}" class="flex items-center gap-3 rounded-xl p-3 font-medium hover:bg-field"><x-icon name="pencil" class="size-5 text-muted" /> {{ __('Ubah') }}</a>
            <form method="POST" action="{{ route('routines.duplicate', $routine) }}">@csrf
                <button class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field"><x-icon name="copy" class="size-5 text-muted" /> {{ __('Duplikat ke Custom') }}</button>
            </form>
            <form method="POST" action="{{ route('routines.destroy', $routine) }}" onsubmit="return confirm(@js(__('Hapus workout ini?')))">@csrf @method('DELETE')
                <button class="flex w-full items-center gap-3 rounded-xl p-3 font-medium text-danger hover:bg-field"><x-icon name="trash" class="size-5" /> {{ __('Hapus') }}</button>
            </form>
        </div>
    </x-sheet>
</article>
