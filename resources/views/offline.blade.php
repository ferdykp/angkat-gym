@extends('layouts.focus', ['title' => __('Offline')])

@section('content')
    <div class="flex flex-1 flex-col justify-center">
        <x-empty-state icon="wifi-off" :title="__('You\'re offline')" :text="__('This page isn\'t saved on your device yet. A running workout can still be continued and will sync when you\'re back online.')">
            <div class="space-y-2" x-data="{ s: null }" x-init="s = (await window.openSessions?.())?.[0]">
                <a x-show="s" :href="'/session?id=' + s?.uuid" class="btn-ember w-full">{{ __('Resume session') }}</a>
                <button type="button" class="btn-ghost w-full" onclick="location.reload()">{{ __('Try again') }}</button>
            </div>
        </x-empty-state>
    </div>
@endsection
