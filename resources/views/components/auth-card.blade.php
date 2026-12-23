@props(['title', 'subtitle' => null, 'compact' => false])
{{-- Auth: dark scoreboard hero (brand moment) + form. Phone: form sheet overlaps the hero. Desktop: split screen. --}}
<div class="flex min-h-dvh flex-col bg-night lg:flex-row">
    <section @class(['relative shrink-0 overflow-hidden px-6 pt-[max(1.25rem,env(safe-area-inset-top))] text-[#F5F2EC] md:px-12 lg:sticky lg:top-0 lg:flex lg:h-dvh lg:w-1/2 lg:flex-col lg:justify-between lg:p-14', 'pb-16' => ! $compact, 'pb-12' => $compact])>
        <span class="plate -top-24 -right-24 size-72 text-ember opacity-[0.16] lg:size-[28rem]" aria-hidden="true"></span>
        <x-logo class="relative text-[#F5F2EC]" />
        <div @class(['relative', 'hidden lg:block' => $compact])>
            <div class="mt-10" aria-hidden="true">
                <p class="kicker text-white/60">{{ __('New record · Bench press') }}</p>
                <p class="display text-mega mt-2 flex items-end gap-2 text-ember lg:text-[9rem]">{{ \App\Support\Units::number(102.5, 1) }}<span class="mb-3 text-3xl text-white">kg</span></p>
                <div class="mt-3 flex items-center gap-2 text-sm text-white/60">
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#F2B705] px-2.5 py-1 text-xs font-semibold tracking-wider text-night uppercase "><x-icon name="trophy" class="size-3.5" :stroke="2.4" /> PR</span>
                    {{ __('+2.5 kg from last week') }}
                </div>
            </div>
            <p class="display text-d2 mt-8 text-[#F5F2EC] lg:text-[64px]">{{ __('Lift heavier.') }}<br><span class="text-white/60">{{ __('Log every set.') }}</span></p>
        </div>
    </section>
    <div class="relative -mt-8 flex flex-1 flex-col rounded-t-[34px] bg-surface px-5 pt-8 pb-[max(1.5rem,env(safe-area-inset-bottom))] md:px-12 lg:mt-0 lg:justify-center lg:rounded-none lg:px-16">
        <div class="mx-auto flex w-full max-w-md flex-1 flex-col lg:flex-none">
            <div class="mb-6">
                <h1 class="display text-d2">{{ $title }}</h1>
                @if ($subtitle)<p class="mt-2 text-[15px] text-muted">{{ $subtitle }}</p>@endif
            </div>
            @if (session('status'))
                <div class="mb-5 flex items-center gap-2 rounded-2xl bg-ember px-4 py-3 text-sm font-medium text-on-ember" role="status"><x-icon name="check" class="size-4" :stroke="2.4" /> {{ __(session('status')) }}</div>
            @endif
            {{ $slot }}
            @isset($footer)
                <p class="mt-auto pt-8 text-center text-[15px] text-muted lg:mt-10">{{ $footer }}</p>
            @endisset
        </div>
    </div>
</div>
