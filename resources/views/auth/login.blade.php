@extends('layouts.focus', ['title' => __('Masuk'), 'padded' => false])

@section('content')
    <x-auth-card :title="__('Masuk')" :subtitle="__('Lanjutkan latihanmu.')">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" required autofocus autocomplete="email" />
            <x-input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="remember" class="size-4 rounded accent-[var(--app-primary)]"> {{ __('Ingat saya') }}
                </label>
                <a href="{{ route('password.request') }}" class="font-medium text-primary">{{ __('Lupa password?') }}</a>
            </div>
            <button type="submit" class="btn-primary mt-2 w-full">{{ __('MASUK') }}</button>
        </form>
        <x-slot:footer>
            {{ __('Belum punya akun?') }} <a href="{{ route('register') }}" class="font-semibold text-primary">{{ __('Buat akun') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
