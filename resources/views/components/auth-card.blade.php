@props(['title', 'subtitle' => null])
{{-- Auth screens: dark gradient hero with the anatomy figure, form card rising over it. --}}
<div class="flex min-h-dvh flex-col bg-surface">
    <section class="mesh relative h-[300px] shrink-0 overflow-hidden text-white">
        <div class="absolute inset-x-0 top-0 flex items-center gap-2.5 px-6 pt-[max(1.5rem,env(safe-area-inset-top))]">
            <span class="grad flex size-9 items-center justify-center rounded-xl shadow-[var(--app-glow)]"><x-icon name="dumbbell" class="size-5" /></span>
            <span class="text-lg font-bold tracking-tight">Angkat</span>
        </div>
        <div class="pointer-events-none absolute top-10 -right-4 w-[170px] [--app-primary:#9AA6FF] [--map-gap:#0E0F1C] [--map-muscle:#2A2E42] [--map-skin:#181A2A] [--map-detail:#20233A] [&_svg]:drop-shadow-[0_0_30px_rgba(91,108,255,0.35)]">
            <x-body-map :sides="['front']" :values="['chest' => 1, 'shoulders' => 0.8, 'abdominals' => 0.9, 'quadriceps' => 0.7, 'biceps' => 0.6]" />
        </div>
        <div class="absolute bottom-14 left-6 max-w-[205px]">
            <p class="text-[13px] font-medium text-white/60">{{ __('Rencanakan · Catat · Berkembang') }}</p>
            <p class="mt-1 text-[26px] leading-[1.1] font-bold">{{ __('Latihan lebih terarah, progres lebih nyata.') }}</p>
        </div>
    </section>
    <div class="relative -mt-8 flex flex-1 flex-col rounded-t-[32px] bg-surface px-5 pt-7 pb-8">
        <div class="mb-6">
            <h1 class="text-[28px] font-bold">{{ $title }}</h1>
            @if ($subtitle)<p class="mt-1 text-muted">{{ $subtitle }}</p>@endif
        </div>
        @if (session('status'))
            <div class="mb-4 rounded-2xl bg-done-soft p-3 text-sm font-medium text-done" role="status">{{ __(session('status')) }}</div>
        @endif
        {{ $slot }}
        @isset($footer)
            <p class="mt-auto pt-8 text-center text-sm text-muted">{{ $footer }}</p>
        @endisset
    </div>
</div>
