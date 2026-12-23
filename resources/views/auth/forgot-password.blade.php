@extends('layouts.focus', ['title' => __('Forgot password'), 'padded' => false, 'wide' => true])

@section('content')
    <x-auth-card :compact="true" :title="__('Forgot password')" :subtitle="__('Enter your email and we\'ll send you a reset link.')">
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" required autofocus autocomplete="email" />
            <button type="submit" class="btn-ember w-full">{{ __('Send link') }}</button>
        </form>
        <x-slot:footer>
            <a href="{{ route('login') }}" class="font-semibold text-ink underline decoration-ember decoration-2 underline-offset-4">{{ __('Back to log in') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
