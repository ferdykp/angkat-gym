{{-- Fire with toast(msg, icon) from resources/js/lib/api.js, or flash session('toast'). --}}
{{-- Fortify flashes status keys such as "password-updated"; lang/*.json translate them. --}}
@php
    $flash = session('toast') ?? (session('status') ? __(session('status')) : null);
    $icons = ['trophy' => 'text-[#F2B705]', 'check' => 'text-ember', 'alert' => 'text-[#F2B705]', 'wifi-off' => 'text-white/70'];
@endphp
<div x-data="{ msg: @js($flash), icon: @js($flash ? 'check' : null), t: null }"
     x-init="if (msg) t = setTimeout(() => msg = null, 3200)"
     @toast.window="const d = $event.detail; msg = d?.msg ?? d; icon = d?.icon ?? null; clearTimeout(t); t = setTimeout(() => msg = null, icon === 'trophy' ? 4200 : 3200)"
     class="pointer-events-none fixed inset-x-0 top-[max(0.75rem,env(safe-area-inset-top))] z-[70] flex justify-center px-4" role="status" aria-live="polite">
    <div x-show="msg" x-cloak
         x-transition:enter="transition duration-300 ease-[cubic-bezier(0.2,0.8,0.2,1)]" x-transition:enter-start="-translate-y-3 scale-95 opacity-0"
         x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0"
         class="flex max-w-[440px] items-center gap-3 rounded-full bg-night py-3 pr-5 pl-4 text-[15px] font-medium text-[#F5F2EC] shadow-[0_16px_36px_-16px_rgb(0_0_0/0.7)] ring-1 ring-white/10">
        @foreach ($icons as $name => $color)
            <span x-show="icon === '{{ $name }}'" class="shrink-0 {{ $color }} {{ $name === 'trophy' ? 'animate-[trophy_700ms_var(--ease-out)]' : '' }}"><x-icon :name="$name" class="size-5" :duo="true" :stroke="2" /></span>
        @endforeach
        <span x-text="msg"></span>
    </div>
</div>
