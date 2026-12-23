@extends('layouts.focus', ['title' => __('Log in'), 'padded' => false, 'wide' => true])

@section('content')
    <x-auth-card :title="__('Log in')" :subtitle="__('Pick up where you left off.')">
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" required autofocus autocomplete="email" />
            <x-input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
            <div class="flex items-center justify-between text-sm">
                <label class="flex min-h-11 items-center gap-2">
                    <input type="checkbox" name="remember" class="size-[18px] rounded accent-[var(--app-ink)]"> {{ __('Remember me') }}
                </label>
                <a href="{{ route('password.request') }}" class="flex min-h-11 items-center font-semibold text-ink underline decoration-ember decoration-2 underline-offset-4">{{ __('Forgot password?') }}</a>
            </div>
            <button type="submit" class="btn-ember w-full">{{ __('Log in') }}</button>
        </form>
        <x-slot:footer>
            {{ __('No account yet?') }} <a href="{{ route('register') }}" class="font-semibold text-ink underline decoration-ember decoration-2 underline-offset-4">{{ __('Create account') }}</a>
        </x-slot:footer>
    </x-auth-card>
@endsection
