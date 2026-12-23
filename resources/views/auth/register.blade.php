@extends('layouts.focus', ['title' => __('Buat akun'), 'padded' => false])

@section('content')
    <x-auth-card :title="__('Buat akun')" :subtitle="__('Gratis. Plan latihan disusun setelah kamu menjawab beberapa pertanyaan.')">
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <x-input name="name" :label="__('Nama')" required autofocus autocomplete="name" />
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" required autocomplete="email" />
            <x-input name="password" type="password" :label="__('Password')" required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" :label="__('Ulangi password')" required autocomplete="new-password" />
            <button type="submit" class="btn-primary w-full">{{ __('Buat akun') }}</button>
        </form>
        <x-slot:footer>
            {{ __('Sudah punya akun?') }} <a href="{{ route('login') }}" class="font-medium text-primary-ink">{{ __('Masuk') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
