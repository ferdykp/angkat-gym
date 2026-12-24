@extends('layouts.app', ['title' => $exercise->exists ? __('Edit exercise') : __('New exercise')])

@php
    $primaryIds = old('primary_muscles', $exercise->muscles?->where('pivot.role', 'primary')->pluck('id')->all() ?? []);
    $secondaryIds = old('secondary_muscles', $exercise->muscles?->where('pivot.role', 'secondary')->pluck('id')->all() ?? []);
@endphp

@section('content')
    <x-page-header :title="$exercise->exists ? __('Edit exercise') : __('New exercise')"
                   :back="$exercise->exists ? route('exercises.show', $exercise) : route('exercises')" />

    <form method="POST" enctype="multipart/form-data" class="space-y-5"
          action="{{ $exercise->exists ? route('exercises.update', $exercise) : route('exercises.store') }}"
          x-data="{ preview: @js($exercise->photo_path ? $exercise->thumbnailUrl() : null), remove: false }">
        @csrf
        @if ($exercise->exists) @method('PUT') @endif

        <div class="card space-y-4 p-4">
            <label class="mx-auto flex size-28 cursor-pointer items-center justify-center overflow-hidden rounded-2xl bg-field text-muted ring-1 ring-line ring-inset">
                <img x-show="preview && !remove" :src="preview" alt="" class="size-full object-cover">
                <span x-show="!preview || remove" class="flex flex-col items-center gap-1 text-xs"><x-icon name="camera" class="size-6" />{{ __('Photo (optional)') }}</span>
                <input type="file" name="photo" accept="image/*" class="sr-only" @change="preview = URL.createObjectURL($event.target.files[0]); remove = false">
            </label>
            @if ($exercise->photo_path)
                <label class="flex items-center justify-center gap-2 text-sm text-muted"><input type="checkbox" name="remove_photo" value="1" x-model="remove" class="accent-primary"> {{ __('Remove photo') }}</label>
            @endif
            @error('photo')<p class="text-center text-sm text-danger">{{ $message }}</p>@enderror

            <x-input name="name" :label="__('Exercise name')" :value="$exercise->name" required maxlength="120" />

            <div>
                <label for="equipment" class="label">{{ __('Equipment') }}</label>
                <select id="equipment" name="equipment" class="input">
                    <option value="">—</option>
                    @foreach (\App\Enums\Equipment::options() as $value => $label)
                        <option value="{{ $value }}" @selected(old('equipment', $exercise->equipment?->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <span class="label">{{ __('Tracking type') }}</span>
                <div class="segmented max-sm:grid-flow-row max-sm:grid-cols-2 max-sm:rounded-[22px]">
                    @foreach (\App\Enums\TrackingType::cases() as $type)
                        <label class="cursor-pointer">
                            <input type="radio" name="tracking_type" value="{{ $type->value }}" class="peer sr-only"
                                   @checked(old('tracking_type', $exercise->tracking_type?->value ?? 'weight_reps') === $type->value)>
                            <span class="seg peer-checked:bg-ink peer-checked:text-surface peer-checked:ring-1 peer-checked:ring-0 peer-focus-visible:outline-2 peer-focus-visible:outline-ink">{{ $type->label() }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <span class="label">{{ __('Mechanic') }}</span>
                <div class="segmented">
                    @foreach (['compound' => __('Compound'), 'isolation' => __('Isolation')] as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="mechanic" value="{{ $value }}" class="peer sr-only" @checked(old('mechanic', $exercise->mechanic) === $value)>
                            <span class="seg peer-checked:bg-ink peer-checked:text-surface peer-checked:ring-1 peer-checked:ring-0 peer-focus-visible:outline-2 peer-focus-visible:outline-ink">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        @foreach (['primary_muscles' => [__('Primary muscles'), $primaryIds], 'secondary_muscles' => [__('Secondary muscles'), $secondaryIds]] as $field => [$label, $selected])
            <fieldset>
                <legend class="section-title">{{ $label }}</legend>
                <div class="card p-4">
                <div class="flex flex-wrap gap-2">
                    @foreach ($muscles as $muscle)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="{{ $field }}[]" value="{{ $muscle->id }}" class="peer sr-only" @checked(in_array($muscle->id, $selected))>
                            <span class="chip peer-checked:bg-ink peer-checked:text-surface peer-focus-visible:outline-2 peer-focus-visible:outline-ink">{{ $muscle->label() }}</span>
                        </label>
                    @endforeach
                </div>
                </div>
                @error($field)<p class="mt-2 px-1 text-sm text-danger">{{ $message }}</p>@enderror
            </fieldset>
        @endforeach

        <div class="card p-4">
            <label for="instructions" class="label">{{ __('Steps (one per line, optional)') }}</label>
            <textarea id="instructions" name="instructions" rows="4" class="input">{{ old('instructions', implode("\n", $exercise->instructions ?? [])) }}</textarea>
        </div>

        <button class="btn-ember w-full">{{ __('Save') }}</button>
    </form>
@endsection
