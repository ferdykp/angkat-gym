@extends('layouts.focus', ['title' => __('Reset password'), 'padded' => false, 'wide' => true])

@section('content')
    <x-auth-card :compact="true" :title="__('Reset password')">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" :value="$request->email" required autocomplete="email" />
            <x-input name="password" type="password" :label="__('Password')" required autofocus autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
            <button type="submit" class="btn-ember w-full">{{ __('Save new password') }}</button>
        </form>
    </x-auth-card>
@endsection
