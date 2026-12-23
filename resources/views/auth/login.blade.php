@extends('layouts.focus', ['title' => __('Masuk'), 'padded' => false])

@section('content')
    <x-auth-card :title="__('Masuk')" :subtitle="__('Lanjutkan latihanmu.')">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" required autofocus autocomplete="email" />
            <x-input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
            <div class="flex items-center justify-between text-sm">
                <label class="flex min-h-11 items-center gap-2">
                    <input type="checkbox" name="remember" class="size-[18px] rounded accent-[var(--app-primary)]"> {{ __('Ingat saya') }}
                </label>
                <a href="{{ route('password.request') }}" class="flex min-h-11 items-center font-medium text-primary-ink">{{ __('Lupa password?') }}</a>
            </div>
            <button type="submit" class="btn-primary w-full">{{ __('Masuk') }}</button>
        </form>
        <x-slot:footer>
            {{ __('Belum punya akun?') }} <a href="{{ route('register') }}" class="font-medium text-primary-ink">{{ __('Buat akun') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
