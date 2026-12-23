@extends('layouts.focus', ['title' => $routine->name, 'padded' => false])

@section('content')
    <div x-data="routineBuilder(@js(['id' => $routine->id, 'name' => $routine->name, 'items' => $items]))" class="flex min-h-dvh flex-col">
        <header class="sticky top-0 z-20 flex items-center gap-2 bg-surface/90 px-4 pt-4 pb-3 backdrop-blur">
            <a href="{{ $routine->exists ? route('routines.show', $routine) : route('custom') }}" class="icon-btn -ml-2" aria-label="{{ __('Kembali') }}"><x-icon name="chevron-left" /></a>
            <div class="min-w-0 flex-1">
                <input x-show="editingName" x-ref="name" x-model="name" @blur="editingName = false" @keydown.enter="editingName = false"
                       class="input py-2 text-lg font-bold" maxlength="80" aria-label="{{ __('Nama workout') }}">
                <button x-show="!editingName" type="button" class="flex max-w-full items-center gap-2 text-left" @click="editingName = true; $nextTick(() => $refs.name.select())">
                    <span class="truncate text-xl font-bold" x-text="name"></span><x-icon name="pencil" class="size-4 shrink-0 text-muted" />
                </button>
                <p x-show="items.length" class="text-xs text-muted" x-text="summary.exercises + ' ' + @js(__('gerakan')) + ' · ' + summary.sets + ' set · ≈ ' + summary.minutes + ' ' + @js(__('mnt'))"></p>
            </div>
            <button type="button" class="btn-primary px-5 py-2 text-sm" @click="save()" :disabled="saving">{{ __('SIMPAN') }}</button>
        </header>

        <div class="flex-1 px-4 pb-32">
            <template x-if="!items.length">
                <x-empty-state icon="dumbbell" :title="__('Belum ada gerakan')" :text="__('Tambahkan gerakan dari daftar, lalu atur set dan bebannya.')" />
            </template>

            <ul x-sort="reorder($item, $position)" class="space-y-3">
                <template x-for="(item, index) in items" :key="item.key">
                    <li x-sort:item="item.key" class="card overflow-hidden" :class="item.superset_group && 'border-l-4 border-warn'">
                        <div class="flex items-center gap-3 p-3 pb-2">
                            <button type="button" x-sort:handle class="cursor-grab touch-none text-muted active:cursor-grabbing" aria-label="{{ __('Geser untuk mengurutkan') }}"><x-icon name="grip" class="size-5" /></button>
                            <div class="size-11 shrink-0 overflow-hidden rounded-lg bg-field"><img x-show="item.exercise.image" :src="item.exercise.image" alt="" class="size-full object-cover"></div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold" x-text="item.exercise.name"></p>
                                <p class="text-xs font-semibold text-warn" x-show="item.superset_group" x-text="'Superset ' + item.superset_group"></p>
                            </div>
                            <button type="button" class="icon-btn -mr-2" @click="menu = index" aria-label="{{ __('Opsi') }}"><x-icon name="more" /></button>
                        </div>
                        <div class="grid grid-cols-4 gap-2 px-3 pb-3 text-center">
                            <label class="text-[11px] font-medium text-muted">{{ __('Set') }}
                                <input type="number" inputmode="numeric" min="1" max="20" class="num-input mt-1" x-model.number="item.target_sets">
                            </label>
                            <label class="text-[11px] font-medium text-muted" x-show="item.exercise.tracking_type !== 'duration'">{{ __('Reps') }}
                                <input type="number" inputmode="numeric" min="1" max="200" class="num-input mt-1" x-model.number="item.target_reps">
                            </label>
                            <label class="text-[11px] font-medium text-muted" x-show="item.exercise.tracking_type === 'duration'">{{ __('Detik') }}
                                <input type="number" inputmode="numeric" min="1" class="num-input mt-1" x-model.number="item.target_seconds">
                            </label>
                            <label class="text-[11px] font-medium text-muted"><span x-text="item.exercise.tracking_type === 'weight_reps' ? window.Angkat.unit : '+' + window.Angkat.unit"></span>
                                <input type="number" inputmode="decimal" step="0.5" min="0" class="num-input mt-1" placeholder="—"
                                       :value="weight(item)" @change="setWeight(item, $event.target.value)">
                            </label>
                            <label class="text-[11px] font-medium text-muted">{{ __('Istirahat') }}
                                <select class="num-input mt-1 appearance-none px-1" x-model.number="item.rest_seconds">
                                    @foreach ([0, 30, 45, 60, 75, 90, 120, 150, 180, 240, 300] as $s)
                                        <option value="{{ $s }}">{{ $s >= 60 ? floor($s / 60).':'.str_pad($s % 60, 2, '0') : $s.'s' }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </li>
                </template>
            </ul>

            <button type="button" class="btn-soft mt-4 w-full border-2 border-dashed border-primary/30 py-4" @click="$dispatch('open-picker', { multiple: true, context: 'routine' })">
                <x-icon name="plus" class="size-5" /> {{ __('Tambah gerakan') }}
            </button>
        </div>

        <x-sheet show="menu !== null" close="menu = null" :title="__('Opsi gerakan')">
            <div class="space-y-1" x-show="menu !== null">
                <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" x-show="menu < items.length - 1" @click="supersetWithNext(menu)"><x-icon name="link" class="size-5 text-muted" /> {{ __('Superset dengan gerakan berikutnya') }}</button>
                <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" x-show="items[menu]?.superset_group" @click="unlinkSuperset(menu)"><x-icon name="x" class="size-5 text-muted" /> {{ __('Lepas dari superset') }}</button>
                <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" x-show="menu > 0" @click="reorder(items[menu].key, menu - 1); menu = null"><x-icon name="arrow-up" class="size-5 text-muted" /> {{ __('Pindah ke atas') }}</button>
                <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium hover:bg-field" x-show="menu < items.length - 1" @click="reorder(items[menu].key, menu + 1); menu = null"><x-icon name="arrow-down" class="size-5 text-muted" /> {{ __('Pindah ke bawah') }}</button>
                <button type="button" class="flex w-full items-center gap-3 rounded-xl p-3 font-medium text-danger hover:bg-field" @click="remove(menu)"><x-icon name="trash" class="size-5" /> {{ __('Hapus dari workout') }}</button>
            </div>
        </x-sheet>
    </div>
    <x-exercise-picker />
@endsection
