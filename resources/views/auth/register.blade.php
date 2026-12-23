@extends('layouts.focus', ['title' => __('Create account'), 'padded' => false, 'wide' => true])

@section('content')
    <x-auth-card :title="__('Create account')" :subtitle="__('Free. Your training program is built from your answers in 2 minutes.')">
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <x-input name="name" :label="__('Name')" required autofocus autocomplete="name" />
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" required autocomplete="email" />
            <x-input name="password" type="password" :label="__('Password')" required autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
            <button type="submit" class="btn-ember w-full">{{ __('Create account') }}</button>
        </form>
        <x-slot:footer>
            {{ __('Already have an account?') }} <a href="{{ route('login') }}" class="font-semibold text-ink underline decoration-ember decoration-2 underline-offset-4">{{ __('Log in') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
