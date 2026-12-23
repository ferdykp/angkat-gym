{{-- Full-screen exercise picker. Open: $dispatch('open-picker', {multiple, context}); result: window event 'exercises-picked'. --}}
@php($filters = \App\Http\Controllers\ExerciseController::filterOptions())
<div x-data="exerciseBrowser({ mode: 'pick' })" @open-picker.window="show($event.detail)">
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex justify-center bg-black/40" @keydown.escape.window="open = false">
            <div x-show="open" x-transition:enter="transition duration-250 ease-out" x-transition:enter-start="translate-y-6 opacity-0"
                 class="relative flex h-dvh w-full max-w-[480px] flex-col bg-surface" x-trap.noscroll="open" role="dialog" aria-modal="true" aria-label="{{ __('Pilih gerakan') }}">
                <header class="flex items-center gap-1 px-2 pt-[max(0.5rem,env(safe-area-inset-top))] pb-2">
                    <button type="button" class="icon-btn" @click="open = false" aria-label="{{ __('Tutup') }}"><x-icon name="x" /></button>
                    <h2 class="flex-1 text-[17px] font-semibold" x-text="multiple ? @js(__('Tambah gerakan')) : @js(__('Ganti gerakan'))"></h2>
                </header>
                <div class="px-4">@include('exercises._toolbar')</div>
                <div class="flex-1 overflow-y-auto px-4 pb-28">@include('exercises._list', ['picking' => true])</div>
                <div x-show="multiple" class="absolute inset-x-0 bottom-0 z-20 border-t border-line bg-surface px-4 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))]">
                    <button type="button" class="btn-primary w-full" :disabled="!selected.length" @click="confirm()">
                        {{ __('Tambah') }} <span x-show="selected.length" class="tabular-nums" x-text="selected.length"></span>
                    </button>
                </div>
            </div>
        </div>
    </template>
    @include('exercises._filters')
</div>
