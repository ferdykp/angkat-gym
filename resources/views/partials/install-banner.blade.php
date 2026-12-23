<div x-data="installPrompt" x-show="showBanner" x-cloak class="card mb-5 flex items-start gap-3 p-4">
    <x-logo :wordmark="false" size="size-11" />
    <div class="min-w-0 flex-1 text-sm">
        <p class="font-semibold">{{ __('Install Angkat on your home screen') }}</p>
        <p class="mt-0.5 text-muted" x-show="!ios">{{ __('Opens faster and works without signal.') }}</p>
        <p class="mt-0.5 text-muted" x-show="ios">{{ __('Tap Share, then “Add to Home Screen”.') }}</p>
        <button type="button" x-show="canInstall" class="btn-ember btn-sm mt-3" @click="install()">{{ __('Install') }}</button>
    </div>
    <button type="button" class="icon-btn -mt-2 -mr-2 size-10 shrink-0 text-muted" @click="dismiss()" aria-label="{{ __('Close') }}"><x-icon name="x" class="size-4" /></button>
</div>
