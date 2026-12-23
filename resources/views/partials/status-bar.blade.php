{{-- Offline / sync indicator; state comes from the sync module (window events). --}}
<div x-data="syncStatus" x-cloak x-show="!online || pending > 0"
     class="sticky top-0 z-30 flex items-center justify-center gap-2 px-4 py-1.5 text-xs font-medium"
     :class="online ? 'bg-primary-soft text-primary' : 'bg-warn/15 text-warn'">
    <template x-if="!online"><span class="flex items-center gap-1.5"><x-icon name="wifi-off" class="size-3.5" /> {{ __('Offline — data tersimpan di perangkat') }}</span></template>
    <template x-if="online && pending > 0"><span class="flex items-center gap-1.5"><x-icon name="refresh" class="size-3.5 animate-spin" /> {{ __('Menyinkronkan') }} (<span x-text="pending"></span>)</span></template>
</div>
