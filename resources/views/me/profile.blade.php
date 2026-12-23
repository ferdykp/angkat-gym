@extends('layouts.app', ['title' => __('Profil saya')])

@php
    use App\Enums\{EquipmentLevel, Experience, Goal};
    $lbs = $profile->weight_unit === 'lbs';
    $ft = $profile->length_unit === 'ft';
    $w = fn ($kg) => $kg === null ? null : ($lbs ? round($kg * 2.20462) : $kg);
    $focus = \App\Http\Requests\ProfileRequest::focusOptions();
    $days = [1 => __('Sen'), 2 => __('Sel'), 3 => __('Rab'), 4 => __('Kam'), 5 => __('Jum'), 6 => __('Sab'), 0 => __('Min')];
    $seg = 'block rounded-xl border-2 border-transparent bg-field px-3 py-2.5 text-center text-sm font-medium peer-checked:border-primary peer-checked:bg-primary-soft peer-checked:text-primary';
@endphp

@section('content')
    <x-page-header :title="__('Profil saya')" :back="route('me')" />

    <form method="POST" action="{{ route('me.profile.update') }}" class="space-y-4">
        @csrf @method('PUT')
        <input type="hidden" name="display_weight_unit" value="{{ $profile->weight_unit }}">
        <input type="hidden" name="display_length_unit" value="{{ $profile->length_unit }}">
        @foreach ($profile->motivations ?? [] as $m)<input type="hidden" name="motivations[]" value="{{ $m }}">@endforeach

        @if ($errors->any())
            <div class="rounded-xl bg-danger/10 p-3 text-sm text-danger">{{ $errors->first() }}</div>
        @endif

        @foreach (['gender' => [__('Jenis kelamin'), ['male' => __('Pria'), 'female' => __('Wanita'), 'other' => __('Lainnya')]], 'goal' => [__('Tujuan'), Goal::options()], 'experience' => [__('Pengalaman'), Experience::options()], 'equipment_level' => [__('Peralatan'), EquipmentLevel::options()], 'session_minutes' => [__('Durasi sesi (menit)'), [30 => '30', 45 => '45', 60 => '60', 90 => '90']]] as $field => [$label, $options])
            <fieldset class="card p-4">
                <legend class="sr-only">{{ $label }}</legend>
                <p class="label">{{ $label }}</p>
                <div class="grid gap-2" style="grid-template-columns: repeat({{ min(count($options), 4) }}, minmax(0, 1fr))">
                    @foreach ($options as $value => $text)
                        <label class="cursor-pointer"><input type="radio" name="{{ $field }}" value="{{ $value }}" class="peer sr-only" @checked((string) old($field, $profile->{$field} instanceof \BackedEnum ? $profile->{$field}->value : $profile->{$field}) === (string) $value)><span class="{{ $seg }}">{{ $text }}</span></label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        <section class="card grid grid-cols-2 gap-3 p-4">
            <x-input name="birth_year" type="number" :label="__('Tahun lahir')" :value="$profile->birth_year" required min="1920" max="{{ now()->year - 10 }}" />
            @if ($ft)
                <x-input name="height_in" type="number" :label="__('Tinggi (inci)')" :value="round($profile->height_cm / 2.54)" required />
                <input type="hidden" name="height_cm" value="{{ $profile->height_cm }}">
            @else
                <x-input name="height_cm" type="number" step="0.1" :label="__('Tinggi (cm)')" :value="$profile->height_cm" required />
            @endif
            <x-input name="weight_kg" type="number" step="0.1" :label="__('Berat').' ('.$profile->weight_unit.')'" :value="$w($profile->weight_kg)" required />
            <x-input name="target_weight_kg" type="number" step="0.1" :label="__('Target berat').' ('.$profile->weight_unit.')'" :value="$w($profile->target_weight_kg)" />
        </section>

        <section class="card p-4" x-data="{ n: {{ $profile->days_per_week }} }">
            <label class="label">{{ __('Hari per minggu') }}: <b class="text-ink" x-text="n"></b></label>
            <input type="range" name="days_per_week" min="1" max="6" x-model.number="n" class="w-full accent-primary">
            <p class="label mt-3">{{ __('Hari latihan') }}</p>
            <div class="grid grid-cols-7 gap-1.5">
                @foreach ($days as $value => $label)
                    <label class="cursor-pointer"><input type="checkbox" name="training_days[]" value="{{ $value }}" class="peer sr-only" @checked(in_array($value, $profile->training_days ?? []))><span class="block rounded-xl bg-field py-2.5 text-center text-sm font-bold peer-checked:bg-primary peer-checked:text-white">{{ $label }}</span></label>
                @endforeach
            </div>
        </section>

        <section class="card p-4">
            <p class="label">{{ __('Area fokus') }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($focus as $value => $label)
                    <label class="cursor-pointer"><input type="checkbox" name="focus_areas[]" value="{{ $value }}" class="peer sr-only" @checked(in_array($value, $profile->focus_areas ?? []))><span class="chip peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white">{{ $label }}</span></label>
                @endforeach
            </div>
            <p class="label mt-4">{{ __('Kendala') }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach (['knee' => __('Lutut'), 'lower_back' => __('Punggung bawah'), 'shoulder' => __('Bahu')] as $value => $label)
                    <label class="cursor-pointer"><input type="checkbox" name="limitations[]" value="{{ $value }}" class="peer sr-only" @checked(in_array($value, $profile->limitations ?? []))><span class="chip peer-checked:border-danger peer-checked:bg-danger peer-checked:text-white">{{ $label }}</span></label>
                @endforeach
            </div>
        </section>

        <section class="card p-4">
            <p class="label">{{ __('Estimasi 1RM sekarang') }}</p>
            <p class="mb-3 text-sm">
                @foreach (['bench' => 'Bench', 'squat' => 'Squat', 'deadlift' => 'Deadlift'] as $lift => $label)
                    {{ $label }} <b>{{ \App\Support\Units::weight($profile->{$lift.'_1rm'}) }}</b>@if (! $loop->last) · @endif
                @endforeach
            </p>
            <p class="mb-2 text-xs text-muted">{{ __('Isi untuk memperbarui (beban × repetisi). Kosongkan untuk mempertahankan.') }}</p>
            @foreach (['bench' => 'Bench', 'squat' => 'Squat', 'deadlift' => 'Deadlift'] as $lift => $label)
                <div class="mb-2 grid grid-cols-[5rem_1fr_1fr] items-center gap-2">
                    <span class="text-sm font-medium">{{ $label }}</span>
                    <input type="number" step="0.5" min="0" name="lifts[{{ $lift }}][weight]" class="num-input" placeholder="{{ $profile->weight_unit }}" aria-label="{{ $label }} {{ __('beban') }}">
                    <input type="number" min="1" max="30" name="lifts[{{ $lift }}][reps]" class="num-input" placeholder="reps" aria-label="{{ $label }} reps">
                </div>
            @endforeach
        </section>

        <label class="card flex cursor-pointer items-center gap-3 p-4">
            <input type="checkbox" name="regenerate" value="1" class="size-5 accent-primary">
            <span><span class="block font-semibold">{{ __('Buat ulang plan setelah disimpan') }}</span><span class="block text-sm text-muted">{{ __('Plan lama diarsipkan.') }}</span></span>
        </label>

        <button class="btn-primary w-full">{{ __('SIMPAN') }}</button>
    </form>
@endsection
