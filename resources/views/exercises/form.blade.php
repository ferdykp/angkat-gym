@extends('layouts.app', ['title' => $exercise->exists ? __('Ubah gerakan') : __('Gerakan baru')])

@php
    $primaryIds = old('primary_muscles', $exercise->muscles?->where('pivot.role', 'primary')->pluck('id')->all() ?? []);
    $secondaryIds = old('secondary_muscles', $exercise->muscles?->where('pivot.role', 'secondary')->pluck('id')->all() ?? []);
@endphp

@section('content')
    <x-page-header :title="$exercise->exists ? __('Ubah gerakan') : __('Gerakan baru')"
                   :back="$exercise->exists ? route('exercises.show', $exercise) : route('exercises')" />

    <form method="POST" enctype="multipart/form-data" class="space-y-5"
          action="{{ $exercise->exists ? route('exercises.update', $exercise) : route('exercises.store') }}"
          x-data="{ preview: @js($exercise->photo_path ? $exercise->thumbnailUrl() : null), remove: false }">
        @csrf
        @if ($exercise->exists) @method('PUT') @endif

        <div class="card space-y-4 p-4">
            <label class="mx-auto flex size-28 cursor-pointer items-center justify-center overflow-hidden rounded-2xl bg-field text-muted">
                <img x-show="preview && !remove" :src="preview" alt="" class="size-full object-cover">
                <span x-show="!preview || remove" class="flex flex-col items-center gap-1 text-xs"><x-icon name="camera" class="size-7" />{{ __('Foto (opsional)') }}</span>
                <input type="file" name="photo" accept="image/*" class="sr-only" @change="preview = URL.createObjectURL($event.target.files[0]); remove = false">
            </label>
            @if ($exercise->photo_path)
                <label class="flex items-center justify-center gap-2 text-sm text-muted"><input type="checkbox" name="remove_photo" value="1" x-model="remove" class="accent-primary"> {{ __('Hapus foto') }}</label>
            @endif
            @error('photo')<p class="text-center text-sm text-danger">{{ $message }}</p>@enderror

            <x-input name="name" :label="__('Nama gerakan')" :value="$exercise->name" required maxlength="120" />

            <div>
                <label for="equipment" class="label">{{ __('Alat') }}</label>
                <select id="equipment" name="equipment" class="input">
                    <option value="">—</option>
                    @foreach (\App\Enums\Equipment::options() as $value => $label)
                        <option value="{{ $value }}" @selected(old('equipment', $exercise->equipment?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <span class="label">{{ __('Jenis pencatatan') }}</span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (\App\Enums\TrackingType::cases() as $type)
                        <label class="cursor-pointer">
                            <input type="radio" name="tracking_type" value="{{ $type->value }}" class="peer sr-only"
                                   @checked(old('tracking_type', $exercise->tracking_type?->value ?? 'weight_reps') === $type->value)>
                            <span class="block rounded-xl border-2 border-transparent bg-field p-2.5 text-center text-sm font-medium peer-checked:border-primary peer-checked:bg-primary-soft peer-checked:text-primary">{{ $type->label() }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <span class="label">{{ __('Mekanik') }}</span>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['compound' => __('Compound'), 'isolation' => __('Isolasi')] as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="mechanic" value="{{ $value }}" class="peer sr-only" @checked(old('mechanic', $exercise->mechanic) === $value)>
                            <span class="block rounded-xl border-2 border-transparent bg-field p-2.5 text-center text-sm font-medium peer-checked:border-primary peer-checked:bg-primary-soft peer-checked:text-primary">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        @foreach (['primary_muscles' => [__('Otot utama'), $primaryIds], 'secondary_muscles' => [__('Otot pendukung'), $secondaryIds]] as $field => [$label, $selected])
            <fieldset class="card p-4">
                <legend class="sr-only">{{ $label }}</legend>
                <p class="section-title">{{ $label }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($muscles as $muscle)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="{{ $field }}[]" value="{{ $muscle->id }}" class="peer sr-only" @checked(in_array($muscle->id, $selected))>
                            <span class="chip peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white">{{ $muscle->label() }}</span>
                        </label>
                    @endforeach
                </div>
                @error($field)<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror
            </fieldset>
        @endforeach

        <div class="card p-4">
            <label for="instructions" class="label">{{ __('Langkah (satu per baris, opsional)') }}</label>
            <textarea id="instructions" name="instructions" rows="4" class="input">{{ old('instructions', implode("\n", $exercise->instructions ?? [])) }}</textarea>
        </div>

        <button class="btn-primary w-full">{{ __('SIMPAN') }}</button>
    </form>
@endsection
