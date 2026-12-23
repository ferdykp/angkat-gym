@extends('layouts.focus', ['title' => __('Offline')])

@section('content')
    <div class="flex flex-1 flex-col justify-center">
        <x-empty-state icon="wifi-off" :title="__('Kamu sedang offline')" :text="__('Halaman ini belum tersimpan di perangkat. Sesi workout yang berjalan tetap bisa dilanjutkan dan akan disinkronkan saat online.')">
            <div class="space-y-2" x-data="{ s: null }" x-init="s = (await window.openSessions?.())?.[0]">
                <a x-show="s" :href="'/session?id=' + s?.uuid" class="btn-primary w-full">{{ __('Lanjutkan sesi') }}</a>
                <button type="button" class="btn-secondary w-full" onclick="location.reload()">{{ __('Coba lagi') }}</button>
            </div>
        </x-empty-state>
    </div>
@endsection
