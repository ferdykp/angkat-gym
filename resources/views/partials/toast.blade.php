{{-- Fire with: window.dispatchEvent(new CustomEvent('toast', {detail: 'text'})) or session('toast') --}}
{{-- Fortify flashes status keys such as "password-updated"; lang/*.json translate them. --}}
<div x-data="{ msg: @js(session('toast') ?? (session('status') ? __(session('status')) : null)), t: null }"
     x-init="if (msg) t = setTimeout(() => msg = null, 3000)"
     @toast.window="msg = $event.detail; clearTimeout(t); t = setTimeout(() => msg = null, 3000)"
     class="pointer-events-none fixed inset-x-0 top-4 z-[70] flex justify-center px-4" aria-live="polite">
    <div x-show="msg" x-cloak x-transition.opacity.duration.200ms
         class="rounded-full bg-ink px-4 py-2.5 text-sm font-medium text-card shadow-lg" x-text="msg"></div>
</div>
