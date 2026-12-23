<div x-data="installPrompt" x-show="showBanner" x-cloak class="card mb-6 flex items-center gap-3 p-3 pl-4">
    <x-icon name="smartphone" class="size-5 shrink-0 text-muted" />
    <div class="min-w-0 flex-1 text-sm">
        <p class="font-medium">{{ __('Pasang Angkat di layar utama') }}</p>
        <p class="text-muted" x-show="!ios">{{ __('Buka lebih cepat dan pakai tanpa sinyal.') }}</p>
        <p class="text-muted" x-show="ios">{{ __('Ketuk Bagikan lalu “Tambah ke Layar Utama”.') }}</p>
    </div>
    <button type="button" x-show="canInstall" class="btn-sm btn-ghost text-primary-ink" @click="install()">{{ __('Pasang') }}</button>
    <button type="button" class="icon-btn -mr-1 size-9 text-muted" @click="dismiss()" aria-label="{{ __('Tutup') }}"><x-icon name="x" class="size-4" /></button>
</div>
