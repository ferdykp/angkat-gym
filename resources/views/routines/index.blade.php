@extends('layouts.app', ['title' => __('Plans')])

@section('content')
    <div x-data="{ tab: new URLSearchParams(location.search).get('tab') || @js($plan->isEmpty() ? 'custom' : 'plan') }">
        <x-page-header :kicker="__('Plans & your own workouts')" :title="__('Plans')" :avatar="true" />

        <div class="segmented mb-5 md:max-w-sm" role="tablist">
            <button role="tab" class="seg" :class="tab === 'plan' && 'seg-on'" :aria-selected="tab === 'plan'" @click="tab = 'plan'">{{ __('Plan') }} <span class="num ml-1.5 opacity-60">{{ $plan->count() }}</span></button>
            <button role="tab" class="seg" :class="tab === 'custom' && 'seg-on'" :aria-selected="tab === 'custom'" @click="tab = 'custom'">{{ __('Custom') }} <span class="num ml-1.5 opacity-60">{{ $routines->count() }}</span></button>
        </div>

        <div x-show="tab === 'plan'" role="tabpanel" class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($plan as $routine)
                @include('routines._card', ['routine' => $routine])
            @empty
                <x-empty-state icon="calendar" :title="__('No active plan')" :text="__('Regenerate a plan from your profile.')">
                    <form method="POST" action="{{ route('me.plan.regenerate') }}">@csrf<button class="btn-ember w-full">{{ __('Create plan') }}</button></form>
                </x-empty-state>
            @endforelse
        </div>

        <div x-show="tab === 'custom'" x-cloak role="tabpanel" class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <a href="{{ route('custom.create') }}" class="flex items-center gap-4 rounded-[26px] border-2 border-dashed border-line p-4 transition active:scale-[0.99]">
                <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-ember text-on-ember"><x-icon name="plus" class="size-7" :stroke="2.4" /></span>
                <span><span class="display block text-[26px]">{{ __('Create workout') }}</span><span class="text-[13px] text-muted">{{ __('Pick exercises, sets, reps, weight and rest.') }}</span></span>
            </a>
            @foreach ($routines as $routine)
                @include('routines._card', ['routine' => $routine])
            @endforeach
        </div>
    </div>
@endsection
