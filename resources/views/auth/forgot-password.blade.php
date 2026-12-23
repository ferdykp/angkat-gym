@extends('layouts.focus', ['title' => __('Lupa password'), 'padded' => false])

@section('content')
    <x-auth-card :title="__('Lupa password')" :subtitle="__('Masukkan email, kami kirim link untuk reset password.')">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" required autofocus autocomplete="email" />
            <button type="submit" class="btn-primary mt-2 w-full">{{ __('KIRIM LINK') }}</button>
        </form>
        <x-slot:footer>
            <a href="{{ route('login') }}" class="font-semibold text-primary">{{ __('Kembali ke halaman masuk') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
