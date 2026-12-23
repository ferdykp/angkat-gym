{{-- Fire with: window.dispatchEvent(new CustomEvent('toast', {detail: 'text'})) or session('toast') --}}
{{-- Fortify flashes status keys such as "password-updated"; lang/*.json translate them. --}}
<div x-data="{ msg: @js(session('toast') ?? (session('status') ? __(session('status')) : null)), t: null }"
     x-init="if (msg) t = setTimeout(() => msg = null, 3200)"
     @toast.window="msg = $event.detail; clearTimeout(t); t = setTimeout(() => msg = null, 3200)"
     class="pointer-events-none fixed inset-x-0 top-[max(0.75rem,env(safe-area-inset-top))] z-[70] flex justify-center px-4" aria-live="polite">
    <div x-show="msg" x-cloak
         x-transition:enter="transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="-translate-y-4 opacity-0 scale-95"
         x-transition:leave="transition duration-200" x-transition:leave-end="-translate-y-2 opacity-0"
         class="max-w-[440px] rounded-2xl bg-ink px-4 py-3 text-sm font-medium text-surface shadow-2xl" x-text="msg"></div>
</div>
