{{-- Offline / sync indicator; state comes from the sync module (window events). --}}
<div x-data="syncStatus" x-cloak x-show="!online || pending > 0" role="status"
     class="sticky top-0 z-30 flex items-center justify-center gap-1.5 px-4 pt-[env(safe-area-inset-top)] text-xs font-medium"
     :class="online ? 'bg-ember text-on-ember' : 'bg-night text-[#F5F2EC]'">
    <span class="flex h-7 items-center gap-1.5" x-show="!online"><x-icon name="wifi-off" class="size-3.5" /> {{ __('Offline — data saved on device') }}</span>
    <span class="flex h-7 items-center gap-1.5" x-show="online && pending > 0"><x-icon name="refresh" class="size-3.5 animate-spin" /> {{ __('Syncing') }} (<span x-text="pending"></span>)</span>
</div>
