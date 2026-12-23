@props(['title', 'back' => null, 'subtitle' => null])
{{-- Large title for tab roots; compact back-row title for nested pages. --}}
<header @class(['flex items-center gap-2', 'mb-6 pt-2' => ! $back, 'mb-4 -ml-2' => $back])>
    @if ($back)
        <a href="{{ $back }}" class="icon-btn shrink-0" aria-label="{{ __('Kembali') }}"><x-icon name="chevron-left" /></a>
    @endif
    <div class="min-w-0 flex-1">
        <h1 @class(['font-semibold', 'truncate text-[28px] leading-[34px]' => ! $back, 'line-clamp-2 text-xl leading-tight' => $back])>{{ $title }}</h1>
        @if ($subtitle)<p class="mt-0.5 truncate text-sm text-muted">{{ $subtitle }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="flex shrink-0 items-center gap-1">{{ $slot }}</div>@endif
</header>
