<div x-data="installPrompt" x-show="showBanner" x-cloak x-transition class="mx-4 mt-3 flex items-center gap-3 rounded-2xl bg-card p-3 shadow-sm">
    <img src="/icons/icon-192.png" alt="" class="size-10 rounded-xl">
    <div class="min-w-0 flex-1 text-sm">
        <p class="font-semibold">{{ __('Pasang Angkat di layar utama') }}</p>
        <p class="text-muted" x-show="!ios">{{ __('Buka lebih cepat dan pakai tanpa sinyal.') }}</p>
        <p class="text-muted" x-show="ios">{{ __('Ketuk Bagikan lalu “Tambah ke Layar Utama”.') }}</p>
    </div>
    <button type="button" x-show="canInstall" class="btn-primary px-3 py-2 text-xs" @click="install()">{{ __('PASANG') }}</button>
    <button type="button" class="icon-btn size-8" @click="dismiss()" aria-label="{{ __('Tutup') }}"><x-icon name="x" class="size-4" /></button>
</div>
