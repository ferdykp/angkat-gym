@props(['title', 'back' => null, 'subtitle' => null])
<header class="mb-4 flex items-center gap-2">
    @if ($back)
        <a href="{{ $back }}" class="icon-btn -ml-2" aria-label="{{ __('Kembali') }}"><x-icon name="chevron-left" /></a>
    @endif
    <div class="min-w-0 flex-1">
        <h1 class="truncate {{ $back ? 'text-xl' : 'text-[28px]' }} leading-tight font-bold">{{ $title }}</h1>
        @if ($subtitle)<p class="text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    {{ $slot }}
</header>
