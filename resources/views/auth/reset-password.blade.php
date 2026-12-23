@extends('layouts.focus', ['title' => __('Reset password'), 'padded' => false])

@section('content')
    <x-auth-card :title="__('Reset password')">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-input name="email" type="email" placeholder="nama@email.com" :label="__('Email')" :value="$request->email" required autocomplete="email" />
            <x-input name="password" type="password" :label="__('Password')" required autofocus autocomplete="new-password" />
            <x-input name="password_confirmation" type="password" :label="__('Ulangi password')" required autocomplete="new-password" />
            <button type="submit" class="btn-primary w-full">{{ __('Simpan password baru') }}</button>
        </form>
    </x-auth-card>
@endsection
