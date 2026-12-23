@props(['title', 'back' => null, 'kicker' => null, 'avatar' => false])
{{-- Tab roots: kicker + big scoreboard title (+ avatar to Profile). Nested pages: round back button + title. --}}
<header @class(['flex gap-3', 'mb-6 items-end pt-1' => ! $back, 'mb-5 items-center' => $back])>
    @if ($back)
        <a href="{{ $back }}" class="icon-btn shrink-0 bg-card" aria-label="{{ __('Go back') }}"><x-icon name="chevron-left" class="size-5" :stroke="2.2" /></a>
    @endif
    <div class="min-w-0 flex-1">
        @if ($kicker)<p class="kicker mb-1.5">{{ $kicker }}</p>@endif
        <h1 @class(['display', 'text-d2 lg:text-[56px]' => ! $back, 'text-[28px] lg:text-[40px]' => $back])>{{ $title }}</h1>
    </div>
    @if ($slot->isNotEmpty())<div class="flex shrink-0 items-center gap-2">{{ $slot }}</div>@endif
    @if ($avatar && auth()->check())
        <a href="{{ route('me') }}" class="flex size-11 shrink-0 lg:hidden items-center justify-center rounded-full bg-ember font-display text-lg font-extrabold text-on-ember " aria-label="{{ __('Profile') }}"
           @if (request()->routeIs('me', 'me.*')) aria-current="page" @endif>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</a>
    @endif
</header>
