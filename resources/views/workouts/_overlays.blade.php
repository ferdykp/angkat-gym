{{-- Rest timer --}}
<div x-show="restActive" x-cloak x-transition.opacity.duration.300ms class="fixed inset-0 z-40 flex items-end justify-center bg-black/40 backdrop-blur-sm" @click.self="skipRest()">
    <div x-show="restActive" x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="translate-y-full"
         class="mesh w-full max-w-[480px] rounded-t-[32px] px-6 pt-7 pb-[max(1.5rem,env(safe-area-inset-bottom))] text-center text-white shadow-2xl" role="timer" aria-live="off">
        <p class="text-[11px] font-semibold tracking-[0.2em] text-white/60 uppercase">{{ __('Istirahat') }}</p>
        <div class="relative mx-auto my-5 size-56">
            <svg viewBox="0 0 100 100" class="size-full -rotate-90">
                <defs><linearGradient id="rest-grad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8A9BFF"/><stop offset="1" stop-color="#B49CFF"/></linearGradient></defs>
                <circle cx="50" cy="50" r="44" fill="none" stroke="rgb(255 255 255 / 0.1)" stroke-width="6" />
                <circle cx="50" cy="50" r="44" fill="none" stroke="url(#rest-grad)" stroke-width="6" stroke-linecap="round"
                        stroke-dasharray="276.46" :stroke-dashoffset="276.46 * (1 - restRemaining / (s.rest_total || 1))" class="transition-[stroke-dashoffset] duration-500 ease-linear" />
            </svg>
            <span class="absolute inset-0 flex items-center justify-center text-[64px] font-bold tracking-tight tabular-nums" x-text="Math.floor(restRemaining / 60) + ':' + String(restRemaining % 60).padStart(2, '0')"></span>
        </div>
        <p x-show="nextUp" class="mx-auto mb-6 max-w-full truncate rounded-full bg-white/10 px-4 py-2 text-sm text-white/70">{{ __('Berikutnya') }}: <b class="text-white" x-text="nextUp"></b></p>
        <div class="grid grid-cols-3 gap-3">
            <button type="button" class="btn bg-white/10 text-white" @click="adjustRest(-15)">−15</button>
            <button type="button" class="btn bg-white text-[#1B1F5E]" @click="skipRest()">{{ __('LEWATI') }}</button>
            <button type="button" class="btn bg-white/10 text-white" @click="adjustRest(15)">+15</button>
        </div>
    </div>
</div>

{{-- Pause menu --}}
<div x-show="pauseMenu" x-cloak x-transition.opacity.duration.300ms class="mesh fixed inset-0 z-50 flex justify-center text-white">
    <div class="flex w-full max-w-[480px] flex-col px-6 pt-16 pb-[max(2rem,env(safe-area-inset-bottom))]" role="dialog" aria-modal="true" aria-label="{{ __('Menu jeda') }}">
        <p class="text-sm font-semibold tracking-widest uppercase opacity-80">{{ __('Dijeda') }}</p>
        <h2 class="mt-1 text-3xl font-bold" x-text="s.name"></h2>
        <p class="mt-2 text-5xl font-bold tabular-nums" x-text="clock"></p>
        <p class="mt-2 text-white/80"><span x-text="totals.done"></span>/<span x-text="totals.sets"></span> {{ __('set selesai') }}</p>
        <div class="mt-auto space-y-3">
            <button type="button" class="btn h-14 w-full justify-start bg-white/10 px-5 text-white ring-1 ring-white/10 backdrop-blur" @click="leaveForNow()"><x-icon name="clock" class="size-5" /> {{ __('Tinggalkan sebentar') }}</button>
            <button type="button" class="btn h-14 w-full justify-start bg-white/10 px-5 text-white ring-1 ring-white/10 backdrop-blur" @click="restart()"><x-icon name="refresh" class="size-5" /> {{ __('Ulangi') }}</button>
            <button type="button" class="btn h-14 w-full justify-start bg-white/10 px-5 text-white ring-1 ring-white/10 backdrop-blur" @click="quit()"><x-icon name="x" class="size-5" /> {{ __('Keluar') }}</button>
            <button type="button" class="btn h-14 w-full bg-white text-[#1B1F5E]" @click="pauseMenu = false"><x-icon name="play" class="size-5" /> {{ __('LANJUTKAN') }}</button>
        </div>
    </div>
</div>

{{-- Exercise menu --}}
<x-sheet show="menu !== null" close="menu = null" :title="__('Opsi gerakan')">
    <div class="space-y-1" x-show="menu !== null">
        <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" @click="ti = menu; menu = null; $dispatch('open-picker', { multiple: false, context: 'session-replace' })"><x-icon name="swap" class="size-5 text-muted" /> {{ __('Ganti gerakan') }}</button>
        <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" @click="ti = menu; menu = null; sheet = 'note'"><x-icon name="note" class="size-5 text-muted" /> {{ __('Catatan') }}</button>
        <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" @click="ti = menu; menu = null; sheet = 'rest'"><x-icon name="timer" class="size-5 text-muted" /> {{ __('Ubah waktu istirahat') }}</button>
        <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" x-show="menu > 0" @click="moveExercise(menu, -1)"><x-icon name="arrow-up" class="size-5 text-muted" /> {{ __('Pindah ke atas') }}</button>
        <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" x-show="menu < s.exercises.length - 1" @click="moveExercise(menu, 1)"><x-icon name="arrow-down" class="size-5 text-muted" /> {{ __('Pindah ke bawah') }}</button>
        <a class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" :href="'/exercises/' + s.exercises[menu]?.exercise_id + '?tab=history'"><x-icon name="history" class="size-5 text-muted" /> {{ __('Lihat riwayat') }}</a>
        <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium text-danger hover:bg-field" @click="removeExercise(menu)"><x-icon name="trash" class="size-5" /> {{ __('Hapus gerakan') }}</button>
    </div>
</x-sheet>

{{-- Note --}}
<x-sheet show="sheet === 'note'" close="sheet = null; save()" :title="__('Catatan')">
    <template x-if="ti !== null && s.exercises[ti]">
        <div>
            <textarea class="input" rows="4" maxlength="500" x-model="s.exercises[ti].note" placeholder="{{ __('mis. jok di posisi 4, grip lebar') }}"></textarea>
            <button type="button" class="btn-primary mt-4 w-full" @click="sheet = null; save()">{{ __('SIMPAN') }}</button>
        </div>
    </template>
</x-sheet>

{{-- Rest per exercise --}}
<x-sheet show="sheet === 'rest'" close="sheet = null" :title="__('Waktu istirahat')">
    <template x-if="ti !== null && s.exercises[ti]">
        <div class="grid grid-cols-4 gap-2">
            @foreach ([0, 30, 45, 60, 75, 90, 120, 150, 180, 240, 300, 420] as $sec)
                <button type="button" class="rounded-xl py-3 font-semibold" :class="s.exercises[ti].rest_seconds === {{ $sec }} ? 'bg-primary text-white' : 'bg-field'"
                        @click="s.exercises[ti].rest_seconds = {{ $sec }}; sheet = null; save()">{{ $sec >= 60 ? floor($sec / 60).':'.str_pad($sec % 60, 2, '0') : ($sec ? $sec.'s' : __('Off')) }}</button>
            @endforeach
        </div>
    </template>
</x-sheet>

{{-- Set type --}}
<x-sheet show="sheet === 'setType'" close="sheet = null" :title="__('Jenis set')">
    <div class="space-y-1">
        @foreach (['normal' => ['1', 'text-ink'], 'warmup' => ['W', 'text-warn'], 'drop' => ['D', 'text-danger'], 'failure' => ['F', 'text-danger']] as $type => [$badge, $color])
            <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" @click="applySetType('{{ $type }}')">
                <span class="flex size-7 items-center justify-center rounded-lg bg-field text-sm font-bold {{ $color }}">{{ $badge }}</span> {{ \App\Enums\SetType::from($type)->label() }}
            </button>
        @endforeach
        <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium text-danger hover:bg-field" @click="applySetType('delete')"><x-icon name="trash" class="size-5" /> {{ __('Hapus set') }}</button>
    </div>
</x-sheet>

{{-- Finish confirm --}}
<x-sheet show="sheet === 'finish'" close="sheet = null" :title="__('Selesaikan workout?')">
    <div class="grid grid-cols-3 gap-2 text-center">
        <div class="rounded-2xl bg-field p-3"><p class="text-xs text-muted">{{ __('Durasi') }}</p><p class="text-lg font-bold tabular-nums" x-text="clock"></p></div>
        <div class="rounded-2xl bg-field p-3"><p class="text-xs text-muted">{{ __('Set') }}</p><p class="text-lg font-bold" x-text="totals.done"></p></div>
        <div class="rounded-2xl bg-field p-3"><p class="text-xs text-muted">{{ __('Volume') }}</p><p class="text-lg font-bold" x-text="fmt(Math.round(unit === 'lbs' ? totals.volume * 2.20462 : totals.volume)) + ' ' + unit"></p></div>
    </div>
    <p x-show="totals.done < totals.sets" class="mt-4 rounded-xl bg-warn/10 p-3 text-sm text-warn">
        <span x-text="totals.sets - totals.done"></span> {{ __('set belum dicentang dan tidak akan disimpan.') }}
    </p>
    <div class="mt-5 flex gap-3">
        <button type="button" class="btn-ghost flex-1" @click="sheet = null">{{ __('Lanjut latihan') }}</button>
        <button type="button" class="btn flex-1 bg-done text-white" @click="finish()" :disabled="finishing">
            <x-icon name="refresh" class="size-4 animate-spin" x-show="finishing" /> {{ __('SELESAI') }}
        </button>
    </div>
</x-sheet>

{{-- Offline summary --}}
<div x-show="sheet === 'summary'" x-cloak class="fixed inset-0 z-50 flex justify-center bg-surface">
    <div class="flex w-full max-w-[480px] flex-col items-center px-6 pt-20 pb-8 text-center">
        <div class="flex size-20 items-center justify-center rounded-full bg-done text-white"><x-icon name="check" class="size-10" /></div>
        <h2 class="mt-5 text-3xl font-bold">{{ __('Workout selesai!') }}</h2>
        <p class="mt-2 text-muted">{{ __('Kamu sedang offline. Data tersimpan dan akan disinkronkan otomatis; rekor baru dihitung setelahnya.') }}</p>
        <template x-if="summary">
            <div class="mt-8 grid w-full grid-cols-3 gap-2">
                <div class="card p-3"><p class="text-xs text-muted">{{ __('Durasi') }}</p><p class="text-lg font-bold" x-text="summary.duration"></p></div>
                <div class="card p-3"><p class="text-xs text-muted">{{ __('Set') }}</p><p class="text-lg font-bold" x-text="summary.done"></p></div>
                <div class="card p-3"><p class="text-xs text-muted">{{ __('Volume') }}</p><p class="text-lg font-bold" x-text="fmt(summary.volume) + ' kg'"></p></div>
            </div>
        </template>
        <a href="{{ route('training') }}" class="btn-primary mt-auto w-full">{{ __('Kembali ke Latihan') }}</a>
    </div>
</div>

{{-- First-run guide --}}
<div x-show="guideStep >= 0" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center bg-black/60 p-4 pb-32">
    @php
        $steps = [
            ['check', __('Centang set'), __('Ketuk kotak centang di kanan untuk menandai set selesai. Ketuk angka set untuk mengubahnya jadi pemanasan, drop set, atau sampai gagal.')],
            ['play', __('Catat set berikutnya'), __('Satu tombol untuk mencatat set berikutnya dan memulai timer istirahat. Layar tetap menyala selama sesi.')],
            ['pause', __('Jeda kapan saja'), __('Tombol kembali membuka menu jeda: tinggalkan sebentar, ulangi, atau keluar. Semua tersimpan walau tanpa sinyal.')],
        ];
    @endphp
    <div class="card w-full max-w-[440px] p-5">
        @foreach ($steps as $i => [$icon, $title, $text])
            <div x-show="guideStep === {{ $i }}">
                <div class="mb-3 flex size-11 items-center justify-center rounded-xl bg-primary-soft text-primary"><x-icon :name="$icon" /></div>
                <h3 class="text-lg font-bold">{{ $title }}</h3>
                <p class="mt-1 text-muted">{{ $text }}</p>
            </div>
        @endforeach
        <div class="mt-5 flex items-center justify-between">
            <button type="button" class="text-sm font-semibold text-muted" @click="endGuide()">{{ __('Lewati panduan') }}</button>
            <div class="flex items-center gap-3">
                <span class="text-xs text-muted" x-text="(guideStep + 1) + '/3'"></span>
                <button type="button" class="btn-primary px-5 py-2 text-sm" @click="nextGuide()" x-text="guideStep < 2 ? @js(__('Lanjut')) : @js(__('Mulai'))"></button>
            </div>
        </div>
    </div>
</div>
