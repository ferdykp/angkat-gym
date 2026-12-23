{{-- Rest timer --}}
<div x-show="restActive" x-cloak x-transition.opacity.duration.200ms class="fixed inset-0 z-40 flex items-end justify-center bg-black/40" @click.self="skipRest()">
    <div x-show="restActive" x-transition:enter="transition duration-300 ease-[cubic-bezier(0.2,0.8,0.2,1)]" x-transition:enter-start="translate-y-full"
         class="w-full max-w-[480px] rounded-t-[20px] bg-card px-5 pt-5 pb-[max(1.25rem,env(safe-area-inset-bottom))]" role="timer" aria-live="off" aria-label="{{ __('Istirahat') }}">
        <p class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="timer" class="size-4 text-primary-ink" :duo="true" /> {{ __('Istirahat') }}</p>
        <p class="mt-1 text-[72px] leading-none font-semibold tracking-tight tabular-nums" x-text="Math.floor(restRemaining / 60) + ':' + String(restRemaining % 60).padStart(2, '0')"></p>
        <div class="mt-4 h-1 overflow-hidden rounded-full bg-field">
            <div class="h-full rounded-full bg-primary transition-[width] duration-1000 ease-linear" :style="`width: ${100 * restRemaining / (s.rest_total || 1)}%`"></div>
        </div>
        <p x-show="nextUp" class="mt-4 flex items-center gap-1.5 text-sm text-muted"><x-icon name="arrow-right" class="size-4 shrink-0" /><span class="truncate">{{ __('Berikutnya') }}: <span class="font-medium text-ink" x-text="nextUp"></span></span></p>
        <div class="mt-5 grid grid-cols-[1fr_1.6fr_1fr] gap-2">
            <button type="button" class="btn-ghost tabular-nums" @click="adjustRest(-15)" aria-label="{{ __('Kurangi 15 detik') }}">−15</button>
            <button type="button" class="btn-primary" @click="skipRest()">{{ __('Lewati') }}</button>
            <button type="button" class="btn-ghost tabular-nums" @click="adjustRest(15)" aria-label="{{ __('Tambah 15 detik') }}">+15</button>
        </div>
    </div>
</div>

{{-- Pause menu --}}
<div x-show="pauseMenu" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-50 flex justify-center bg-surface" x-trap.noscroll="pauseMenu" @keydown.escape.window="pauseMenu = false">
    <div class="flex w-full max-w-[480px] flex-col px-4 pt-[max(3rem,env(safe-area-inset-top))] pb-[max(1.25rem,env(safe-area-inset-bottom))]" role="dialog" aria-modal="true" aria-label="{{ __('Menu jeda') }}">
        <span class="mb-4 flex size-14 items-center justify-center rounded-full bg-primary-soft text-primary-ink"><x-icon name="pause" class="size-6" /></span>
        <p class="px-1 text-[13px] font-medium text-muted">{{ __('Dijeda') }}</p>
        <h2 class="mt-1 px-1 text-[26px] leading-8 font-semibold" x-text="s.name"></h2>
        <dl class="card mt-6 grid grid-cols-2 divide-x divide-line py-4 text-center">
            <div><dt class="text-[13px] text-muted">{{ __('Durasi') }}</dt><dd class="stat" x-text="clock"></dd></div>
            <div><dt class="text-[13px] text-muted">{{ __('Set selesai') }}</dt><dd class="stat"><span x-text="totals.done"></span><span class="text-muted">/<span x-text="totals.sets"></span></span></dd></div>
        </dl>
        <div class="list-group mt-6">
            <button type="button" class="list-row" @click="leaveForNow()"><x-icon name="clock" class="size-5 text-muted" /><span class="flex-1"><span class="block font-medium">{{ __('Tinggalkan sebentar') }}</span><span class="block text-[13px] text-muted">{{ __('Lanjutkan nanti dari tab Latihan') }}</span></span></button>
            <button type="button" class="list-row" @click="restart()"><x-icon name="refresh" class="size-5 text-muted" /><span class="flex-1 font-medium">{{ __('Ulangi dari awal') }}</span></button>
            <button type="button" class="list-row text-danger" @click="quit()"><x-icon name="trash" class="size-5" /><span class="flex-1 font-medium">{{ __('Buang sesi') }}</span></button>
        </div>
        <button type="button" class="btn-primary mt-auto w-full" @click="pauseMenu = false"><x-icon name="play" class="size-4" /> {{ __('Lanjutkan') }}</button>
    </div>
</div>

{{-- Exercise menu --}}
<x-sheet show="menu !== null" close="menu = null" :title="__('Opsi gerakan')">
    <div class="list-group -mx-4 rounded-none" x-show="menu !== null">
        <button type="button" class="list-row" @click="ti = menu; menu = null; $dispatch('open-picker', { multiple: false, context: 'session-replace' })"><x-icon name="swap" class="size-5 text-muted" /> {{ __('Ganti gerakan') }}</button>
        <button type="button" class="list-row" @click="ti = menu; menu = null; sheet = 'note'"><x-icon name="note" class="size-5 text-muted" /> {{ __('Catatan') }}</button>
        <button type="button" class="list-row" @click="ti = menu; menu = null; sheet = 'rest'"><x-icon name="timer" class="size-5 text-muted" /> {{ __('Ubah waktu istirahat') }}</button>
        <button type="button" class="list-row" x-show="menu > 0" @click="moveExercise(menu, -1)"><x-icon name="arrow-up" class="size-5 text-muted" /> {{ __('Pindah ke atas') }}</button>
        <button type="button" class="list-row" x-show="menu < s.exercises.length - 1" @click="moveExercise(menu, 1)"><x-icon name="arrow-down" class="size-5 text-muted" /> {{ __('Pindah ke bawah') }}</button>
        <a class="list-row" :href="'/exercises/' + s.exercises[menu]?.exercise_id + '?tab=history'"><x-icon name="history" class="size-5 text-muted" /> {{ __('Lihat riwayat') }}</a>
        <button type="button" class="list-row text-danger" @click="removeExercise(menu)"><x-icon name="trash" class="size-5" /> {{ __('Hapus gerakan') }}</button>
    </div>
</x-sheet>

{{-- Note --}}
<x-sheet show="sheet === 'note'" close="sheet = null; save()" :title="__('Catatan')">
    <template x-if="ti !== null && s.exercises[ti]">
        <div>
            <textarea class="input h-auto py-3" rows="4" maxlength="500" x-model="s.exercises[ti].note" placeholder="{{ __('mis. jok di posisi 4, grip lebar') }}" aria-label="{{ __('Catatan') }}"></textarea>
            <button type="button" class="btn-primary mt-3 w-full" @click="sheet = null; save()">{{ __('Simpan') }}</button>
        </div>
    </template>
</x-sheet>

{{-- Rest per exercise --}}
<x-sheet show="sheet === 'rest'" close="sheet = null" :title="__('Waktu istirahat')">
    <template x-if="ti !== null && s.exercises[ti]">
        <div class="grid grid-cols-4 gap-2">
            @foreach ([0, 30, 45, 60, 75, 90, 120, 150, 180, 240, 300, 420] as $sec)
                <button type="button" class="h-12 rounded-xl font-medium tabular-nums" :class="s.exercises[ti].rest_seconds === {{ $sec }} ? 'bg-primary text-white' : 'bg-field'"
                        :aria-pressed="s.exercises[ti].rest_seconds === {{ $sec }}" @click="s.exercises[ti].rest_seconds = {{ $sec }}; sheet = null; save()">{{ $sec >= 60 ? floor($sec / 60).':'.str_pad($sec % 60, 2, '0') : ($sec ? $sec.'s' : __('Off')) }}</button>
            @endforeach
        </div>
    </template>
</x-sheet>

{{-- Set type --}}
<x-sheet show="sheet === 'setType'" close="sheet = null" :title="__('Jenis set')">
    <div class="list-group -mx-4 rounded-none">
        @foreach (['normal' => ['1', 'text-ink'], 'warmup' => ['W', 'text-warn'], 'drop' => ['D', 'text-danger'], 'failure' => ['F', 'text-danger']] as $type => [$badge, $color])
            <button type="button" class="list-row" @click="applySetType('{{ $type }}')">
                <span class="flex size-7 items-center justify-center rounded-lg bg-field text-sm font-semibold {{ $color }}">{{ $badge }}</span> {{ \App\Enums\SetType::from($type)->label() }}
            </button>
        @endforeach
        <button type="button" class="list-row text-danger" @click="applySetType('delete')"><x-icon name="trash" class="size-5" /> {{ __('Hapus set') }}</button>
    </div>
</x-sheet>

{{-- Finish confirm --}}
<x-sheet show="sheet === 'finish'" close="sheet = null" :title="__('Selesaikan workout?')">
    <dl class="grid grid-cols-3 divide-x divide-line rounded-2xl bg-field py-3 text-center">
        <div><dt class="text-xs text-muted">{{ __('Durasi') }}</dt><dd class="text-lg font-semibold tabular-nums" x-text="clock"></dd></div>
        <div><dt class="text-xs text-muted">{{ __('Set') }}</dt><dd class="text-lg font-semibold tabular-nums" x-text="totals.done"></dd></div>
        <div><dt class="text-xs text-muted">{{ __('Volume') }}</dt><dd class="text-lg font-semibold tabular-nums" x-text="fmt(Math.round(unit === 'lbs' ? totals.volume * 2.20462 : totals.volume)) + ' ' + unit"></dd></div>
    </dl>
    <p x-show="totals.done < totals.sets" class="mt-3 flex gap-2 text-sm text-muted">
        <x-icon name="alert" class="size-4 shrink-0 translate-y-0.5 text-warn" />
        <span><span x-text="totals.sets - totals.done"></span> {{ __('set belum dicentang dan tidak akan disimpan.') }}</span>
    </p>
    <div class="mt-5 flex gap-2">
        <button type="button" class="btn-ghost flex-1" @click="sheet = null">{{ __('Lanjut latihan') }}</button>
        <button type="button" class="btn flex-1 bg-done text-white" @click="finish()" :disabled="finishing">
            <x-icon name="refresh" class="size-4 animate-spin" x-show="finishing" /> {{ __('Selesai') }}
        </button>
    </div>
</x-sheet>

{{-- Offline summary --}}
<div x-show="sheet === 'summary'" x-cloak class="fixed inset-0 z-50 flex justify-center bg-surface">
    <div class="flex w-full max-w-[480px] flex-col px-4 pt-[max(3rem,env(safe-area-inset-top))] pb-[max(1.25rem,env(safe-area-inset-bottom))]" role="dialog" aria-modal="true" aria-label="{{ __('Workout selesai!') }}" x-trap.noscroll="sheet === 'summary'">
        <span class="mb-4 flex size-14 items-center justify-center rounded-full bg-done-soft text-done-ink"><x-icon name="medal" class="size-7 animate-[trophy_700ms_var(--ease-out)]" :duo="true" /></span>
        <p class="flex items-center gap-1.5 px-1 text-sm font-medium text-done-ink"><x-icon name="check" class="size-4" :stroke="2.4" /> {{ __('Tersimpan di perangkat') }}</p>
        <h2 class="mt-2 px-1 text-[28px] leading-[34px] font-semibold">{{ __('Workout selesai!') }}</h2>
        <p class="mt-2 px-1 text-muted">{{ __('Kamu sedang offline. Data tersimpan dan akan disinkronkan otomatis; rekor baru dihitung setelahnya.') }}</p>
        <template x-if="summary">
            <dl class="card mt-6 grid grid-cols-3 divide-x divide-line py-4 text-center">
                <div><dt class="text-xs text-muted">{{ __('Durasi') }}</dt><dd class="stat" x-text="summary.duration"></dd></div>
                <div><dt class="text-xs text-muted">{{ __('Set') }}</dt><dd class="stat" x-text="summary.done"></dd></div>
                <div><dt class="text-xs text-muted">{{ __('Volume') }}</dt><dd class="stat" x-text="fmt(summary.volume) + ' kg'"></dd></div>
            </dl>
        </template>
        <a href="{{ route('training') }}" class="btn-primary mt-auto w-full">{{ __('Kembali ke Latihan') }}</a>
    </div>
</div>

{{-- First-run guide --}}
<div x-show="guideStep >= 0" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center bg-black/50 p-3 pb-28">
    @php
        $steps = [
            [__('Centang set'), __('Ketuk kotak centang di kanan untuk menandai set selesai. Ketuk angka set untuk mengubahnya jadi pemanasan, drop set, atau sampai gagal.')],
            [__('Catat set berikutnya'), __('Satu tombol untuk mencatat set berikutnya dan memulai timer istirahat. Layar tetap menyala selama sesi.')],
            [__('Jeda kapan saja'), __('Tombol jeda di kiri atas: tinggalkan sebentar, ulangi, atau buang sesi. Semua tersimpan walau tanpa sinyal.')],
        ];
    @endphp
    <div class="card w-full max-w-[456px] p-5" role="dialog" aria-modal="true" aria-label="{{ __('Panduan') }}" x-trap="guideStep >= 0">
        @foreach ($steps as $i => [$title, $text])
            <div x-show="guideStep === {{ $i }}">
                <p class="text-[13px] text-muted tabular-nums">{{ $i + 1 }} / {{ count($steps) }}</p>
                <h3 class="mt-1 text-lg font-semibold">{{ $title }}</h3>
                <p class="mt-1 text-muted">{{ $text }}</p>
            </div>
        @endforeach
        <div class="mt-5 flex items-center justify-between">
            <button type="button" class="h-11 text-sm font-medium text-muted" @click="endGuide()">{{ __('Lewati panduan') }}</button>
            <button type="button" class="btn-primary btn-sm" @click="nextGuide()" x-text="guideStep < 2 ? @js(__('Lanjut')) : @js(__('Mulai'))"></button>
        </div>
    </div>
</div>
