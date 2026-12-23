@props(['title', 'subtitle' => null])
{{-- Auth screens: wordmark, title, form. Nothing else competes with the form. --}}
<div class="flex min-h-dvh flex-col px-5 pt-[max(1.25rem,env(safe-area-inset-top))] pb-[max(1.5rem,env(safe-area-inset-bottom))]">
    <a href="{{ route('login') }}" class="self-start py-2"><x-logo size="size-9" /></a>
    <ul class="mt-8 flex gap-4 text-[13px] text-muted" aria-label="{{ __('Fitur') }}">
        <li class="flex items-center gap-1.5"><x-icon name="calendar" class="size-4 text-primary-ink" :duo="true" /> {{ __('Plan') }}</li>
        <li class="flex items-center gap-1.5"><x-icon name="timer" class="size-4 text-primary-ink" :duo="true" /> {{ __('Catat') }}</li>
        <li class="flex items-center gap-1.5"><x-icon name="trending-up" class="size-4 text-primary-ink" /> {{ __('Progres') }}</li>
    </ul>
    <div class="mt-6 mb-8">
        <h1 class="text-[28px] leading-[34px] font-semibold">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-2 text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if (session('status'))
        <div class="mb-5 rounded-xl bg-done-soft px-4 py-3 text-sm font-medium text-done-ink" role="status">{{ __(session('status')) }}</div>
    @endif
    {{ $slot }}
    @isset($footer)
        <p class="mt-auto pt-10 text-center text-sm text-muted">{{ $footer }}</p>
    @endisset
</div>
