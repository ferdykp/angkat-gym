{{-- Routine card for Training (plan) and Custom tabs. $highlight = suggested next workout. --}}
@php
    $items = $routine->items;
    $sets = $items->sum('target_sets');
@endphp
<article x-data="{ open: false, menu: false }" @class(['card overflow-hidden', 'ring-2 ring-primary/70' => $highlight ?? false])>
    <div class="flex items-start gap-3 p-4 pb-3">
        <a href="{{ route('routines.show', $routine) }}" @class(['tile text-sm font-bold', 'grad text-white shadow-[var(--app-glow)]' => $highlight ?? false, 'bg-primary-soft text-primary' => ! ($highlight ?? false)])>
            @if ($routine->day_index !== null){{ $routine->day_index + 1 }}@else<x-icon name="pencil" class="size-5" />@endif
        </a>
        <a href="{{ route('routines.show', $routine) }}" class="min-w-0 flex-1">
            <div class="flex items-center gap-2">
                <h3 class="truncate text-[17px] font-semibold">{{ $routine->day_index !== null ? \Illuminate\Support\Str::after($routine->name, '· ') : $routine->name }}</h3>
                @if ($highlight ?? false)<span class="shrink-0 rounded-full bg-primary-soft px-2 py-0.5 text-[10px] font-bold tracking-wide text-primary uppercase">{{ __('Berikutnya') }}</span>@endif
            </div>
            <p class="mt-0.5 text-[13px] text-muted">
                {{ trans_choice(':count gerakan|:count gerakan', $items->count()) }} · {{ $sets }} set · ≈ {{ $routine->estimatedMinutes() }} {{ __('mnt') }}
            </p>
        </a>
        <button type="button" class="icon-btn -mt-1 -mr-2 size-9 text-muted" @click="menu = true" aria-label="{{ __('Opsi') }}"><x-icon name="more" class="size-5" /></button>
    </div>

    <ul class="space-y-1.5 px-4">
        @foreach ($items as $i => $item)
            <li @if ($i >= 3) x-show="open" x-cloak @endif class="flex items-center gap-3 text-[14px]">
                <span class="w-14 shrink-0 rounded-lg bg-field py-0.5 text-center text-[12px] font-semibold text-ink tabular-nums">{{ $item->summary() }}</span>
                <span class="truncate text-ink/90">{{ $item->exercise->name }}</span>
            </li>
        @endforeach
    </ul>

    <div class="mt-3 flex items-center justify-between gap-3 border-t border-line px-4 py-3">
        @if ($items->count() > 3)
            <button type="button" class="text-[13px] font-semibold text-primary" @click="open = !open"
                    x-text="open ? @js(__('Sembunyikan')) : @js(__('Lihat semua (:n)', ['n' => $items->count()]))"></button>
        @else
            <p class="text-[12px] text-muted">
                {{ $routine->last_performed_at ? __('Terakhir: :when', ['when' => $routine->last_performed_at->diffForHumans()]) : __('Belum pernah dikerjakan') }}
            </p>
        @endif
        <button type="button" class="btn-primary h-10 rounded-xl px-5 text-[13px]" @click="startWorkout(@js($routine->sessionTemplate()))" @disabled($items->isEmpty())>
            <x-icon name="play" class="size-4" /> {{ __('MULAI') }}
        </button>
    </div>

    <x-sheet show="menu" :title="$routine->name">
        <div class="space-y-1">
            @foreach ([[route('routines.show', $routine), 'list', __('Lihat detail')], [route('custom.edit', $routine), 'pencil', __('Ubah')]] as [$href, $icon, $label])
                <a href="{{ $href }}" class="flex items-center gap-3 rounded-2xl p-3 font-medium hover:bg-field"><span class="tile size-10 bg-field"><x-icon :name="$icon" class="size-5 text-muted" /></span> {{ $label }}</a>
            @endforeach
            <form method="POST" action="{{ route('routines.duplicate', $routine) }}">@csrf
                <button class="flex w-full items-center gap-3 rounded-2xl p-3 font-medium hover:bg-field"><span class="tile size-10 bg-field"><x-icon name="copy" class="size-5 text-muted" /></span> {{ __('Duplikat ke Custom') }}</button>
            </form>
            <form method="POST" action="{{ route('routines.destroy', $routine) }}" onsubmit="return confirm(@js(__('Hapus workout ini?')))">@csrf @method('DELETE')
                <button class="flex w-full items-center gap-3 rounded-2xl p-3 font-medium text-danger hover:bg-field"><span class="tile size-10 bg-danger/10"><x-icon name="trash" class="size-5" /></span> {{ __('Hapus') }}</button>
            </form>
        </div>
    </x-sheet>
</article>
