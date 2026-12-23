@extends('layouts.app', ['title' => __('Profil saya')])

@php
    use App\Enums\{EquipmentLevel, Experience, Goal};
    $lbs = $profile->weight_unit === 'lbs';
    $ft = $profile->length_unit === 'ft';
    $w = fn ($kg) => $kg === null ? null : ($lbs ? round($kg * 2.20462) : $kg);
    $focus = \App\Http\Requests\ProfileRequest::focusOptions();
    $days = [1 => __('Sen'), 2 => __('Sel'), 3 => __('Rab'), 4 => __('Kam'), 5 => __('Jum'), 6 => __('Sab'), 0 => __('Min')];
    $seg = 'seg h-10 text-center leading-tight peer-checked:bg-card peer-checked:text-ink peer-checked:ring-1 peer-checked:ring-line peer-focus-visible:outline-2 peer-focus-visible:outline-primary';
    $chip = 'chip peer-checked:bg-primary peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-primary';
@endphp

@section('content')
    <x-page-header :title="__('Profil saya')" :back="route('me')" />

    <form method="POST" action="{{ route('me.profile.update') }}" class="space-y-6 pb-4">
        @csrf @method('PUT')
        <input type="hidden" name="display_weight_unit" value="{{ $profile->weight_unit }}">
        <input type="hidden" name="display_length_unit" value="{{ $profile->length_unit }}">
        @foreach ($profile->motivations ?? [] as $m)<input type="hidden" name="motivations[]" value="{{ $m }}">@endforeach

        @if ($errors->any())
            <div class="rounded-xl bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">{{ $errors->first() }}</div>
        @endif

        @foreach (['gender' => [__('Jenis kelamin'), ['male' => __('Pria'), 'female' => __('Wanita'), 'other' => __('Lainnya')]], 'goal' => [__('Tujuan'), Goal::options()], 'experience' => [__('Pengalaman'), Experience::options()], 'equipment_level' => [__('Peralatan'), EquipmentLevel::options()], 'session_minutes' => [__('Durasi sesi (menit)'), [30 => '30', 45 => '45', 60 => '60', 90 => '90']]] as $field => [$label, $options])
            <fieldset>
                <legend class="section-title">{{ $label }}</legend>
                <div class="segmented grid-flow-row" style="grid-template-columns: repeat({{ min(count($options), 4) }}, minmax(0, 1fr))">
                    @foreach ($options as $value => $text)
                        <label class="cursor-pointer"><input type="radio" name="{{ $field }}" value="{{ $value }}" class="peer sr-only" @checked((string) old($field, $profile->{$field} instanceof \BackedEnum ? $profile->{$field}->value : $profile->{$field}) === (string) $value)><span class="{{ $seg }}">{{ $text }}</span></label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        <section class="card grid grid-cols-2 gap-3 p-4" aria-label="{{ __('Tubuh') }}">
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

        <fieldset x-data="{ n: {{ count($profile->training_days ?? []) ?: $profile->days_per_week }} }">
            <legend class="section-title">{{ __('Hari latihan') }}</legend>
            <input type="hidden" name="days_per_week" :value="Math.min(6, Math.max(1, n))">
            <div class="grid grid-cols-7 gap-1.5" @change="n = $el.querySelectorAll('input:checked').length">
                @foreach ($days as $value => $label)
                    <label class="cursor-pointer"><input type="checkbox" name="training_days[]" value="{{ $value }}" class="peer sr-only" @checked(in_array($value, $profile->training_days ?? []))><span class="flex h-11 items-center justify-center rounded-xl bg-card text-sm font-medium ring-1 ring-line ring-inset peer-checked:bg-primary peer-checked:text-white peer-checked:ring-primary peer-focus-visible:outline-2 peer-focus-visible:outline-primary">{{ $label }}</span></label>
                @endforeach
            </div>
            <p class="mt-2 px-1 text-sm text-muted"><span class="font-medium text-ink" x-text="n"></span> {{ __('hari per minggu') }} <span x-show="n > 6" class="text-danger">· {{ __('maksimal 6, sisakan satu hari istirahat') }}</span></p>
        </fieldset>

        <fieldset>
            <legend class="section-title">{{ __('Area fokus') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach ($focus as $value => $label)
                    <label class="cursor-pointer"><input type="checkbox" name="focus_areas[]" value="{{ $value }}" class="peer sr-only" @checked(in_array($value, $profile->focus_areas ?? []))><span class="{{ $chip }}">{{ $label }}</span></label>
                @endforeach
            </div>
        </fieldset>
        <fieldset>
            <legend class="section-title">{{ __('Kendala') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['knee' => __('Lutut'), 'lower_back' => __('Punggung bawah'), 'shoulder' => __('Bahu')] as $value => $label)
                    <label class="cursor-pointer"><input type="checkbox" name="limitations[]" value="{{ $value }}" class="peer sr-only" @checked(in_array($value, $profile->limitations ?? []))><span class="{{ $chip }}">{{ $label }}</span></label>
                @endforeach
            </div>
        </fieldset>

        <section>
            <h2 class="section-title">{{ __('Estimasi 1RM sekarang') }}</h2>
            <div class="card p-4">
            <p class="mb-3 text-sm tabular-nums">
                @foreach (['bench' => 'Bench', 'squat' => 'Squat', 'deadlift' => 'Deadlift'] as $lift => $label)
                    {{ $label }} <span class="font-semibold">{{ \App\Support\Units::weight($profile->{$lift.'_1rm'}) }}</span>@if (! $loop->last) · @endif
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
            </div>
        </section>

        <label class="card flex cursor-pointer items-center gap-3 p-4">
            <input type="checkbox" name="regenerate" value="1" class="size-5 shrink-0 accent-[var(--app-primary)]">
            <span><span class="block font-medium">{{ __('Buat ulang plan setelah disimpan') }}</span><span class="block text-sm text-muted">{{ __('Plan lama diarsipkan.') }}</span></span>
        </label>

        <button class="btn-primary w-full">{{ __('Simpan') }}</button>
    </form>
@endsection
