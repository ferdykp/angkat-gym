@extends('layouts.focus', ['title' => __('Kenalan dulu'), 'padded' => false])

@php
    $year = now()->year;
    $days = [1 => __('Sen'), 2 => __('Sel'), 3 => __('Rab'), 4 => __('Kam'), 5 => __('Jum'), 6 => __('Sab'), 0 => __('Min')];
    $focus = \App\Http\Requests\ProfileRequest::focusOptions();
    $enter = 'x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1"';
    // Auto-advance after a single choice; the short delay lets the selection register visually.
    $advance = 'setTimeout(() => next(), 160)';
@endphp

@section('content')
<div x-data="onboarding" class="flex min-h-dvh flex-col">
    {{-- Building the plan --}}
    <div x-show="phase === 'loading'" x-cloak class="flex flex-1 flex-col justify-center px-6" role="status">
        <x-logo :wordmark="false" size="size-16" class="logo-lift mb-8" />
        <p class="text-[56px] leading-none font-semibold tabular-nums" x-text="Math.round(percent) + '%'"></p>
        <div class="mt-5 h-1 overflow-hidden rounded-full bg-field"><div class="h-full bg-primary transition-[width] duration-100" :style="`width: ${percent}%`"></div></div>
        <h1 class="mt-6 text-xl font-semibold">{{ __('Menyusun plan untukmu') }}</h1>
        <p class="mt-1 text-muted" x-text="percent < 30 ? @js(__('Menganalisis profilmu…')) : percent < 60 ? @js(__('Memilih gerakan terbaik…')) : percent < 85 ? @js(__('Menghitung beban awal…')) : @js(__('Menyusun jadwal mingguan…'))"></p>
    </div>

    <div x-show="phase === 'form'" class="flex flex-1 flex-col">
        <header class="sticky top-0 z-20 bg-surface px-2 pt-[max(0.5rem,env(safe-area-inset-top))]">
            <div class="flex h-12 items-center gap-2">
                <button type="button" class="icon-btn" @click="back()" :class="i === 0 && 'invisible'" aria-label="{{ __('Kembali') }}"><x-icon name="chevron-left" /></button>
                <div class="flex flex-1 gap-1" role="progressbar" :aria-valuenow="i + 1" aria-valuemin="1" :aria-valuemax="steps.length" :aria-valuetext="(i + 1) + ' / ' + steps.length">
                    <template x-for="(s, n) in steps" :key="s">
                        <span class="h-1 flex-1 rounded-full transition-colors duration-300" :class="n <= i ? 'bg-primary' : 'bg-line'"></span>
                    </template>
                </div>
                <span class="w-11 text-center text-[13px] text-muted tabular-nums" x-text="(i + 1) + '/' + steps.length"></span>
            </div>
        </header>

        <div class="flex-1 px-5 pt-6 pb-32">
            {{-- 1 Goal --}}
            <section {!! $enter !!} x-show="step === 'goal'">
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Apa tujuan utamamu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Menentukan set, repetisi, dan waktu istirahat.') }}</p>
                <div class="space-y-2">
                    @foreach (['build_muscle' => ['dumbbell', __('Hipertrofi: 4 × 10, istirahat sedang')], 'lose_fat' => ['flame', __('Repetisi tinggi, istirahat singkat')], 'get_stronger' => ['trophy', __('Beban berat: 5 × 5, istirahat panjang')], 'stay_fit' => ['heart', __('Seimbang dan berkelanjutan')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\Goal::from($value)->label(), 'hint' => $hint, 'active' => "a.goal === '$value'", 'click' => "a.goal = '$value'; $advance"])
                    @endforeach
                </div>
            </section>

            {{-- 2 Experience --}}
            <section {!! $enter !!} x-show="step === 'experience'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Seberapa berpengalaman kamu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Kami sesuaikan volume dan pilihan gerakan.') }}</p>
                <div class="space-y-2">
                    @foreach (['beginner' => ['sprout', __('Kurang dari 6 bulan latihan rutin')], 'intermediate' => ['bolt', __('6 bulan – 2 tahun')], 'advanced' => ['crown', __('Lebih dari 2 tahun, paham teknik')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\Experience::from($value)->label(), 'hint' => $hint, 'active' => "a.experience === '$value'", 'click' => "a.experience = '$value'; a.beginner = ".($value === 'beginner' ? 'true' : 'false')."; $advance"])
                    @endforeach
                </div>
            </section>

            {{-- 3 About: gender + birth year --}}
            <section {!! $enter !!} x-show="step === 'about'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Tentang kamu') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Dipakai untuk memperkirakan kekuatan awal dan pemulihan.') }}</p>
                <p class="section-title">{{ __('Jenis kelamin') }}</p>
                <div class="segmented mb-8 h-12" role="radiogroup" aria-label="{{ __('Jenis kelamin') }}">
                    @foreach (['male' => ['mars', __('Pria')], 'female' => ['venus', __('Wanita')], 'other' => ['smile', __('Lainnya')]] as $value => [$icon, $label])
                        <button type="button" role="radio" class="seg h-11 gap-1.5 text-[15px]" :class="a.gender === '{{ $value }}' && 'seg-active'" :aria-checked="a.gender === '{{ $value }}'" @click="a.gender = '{{ $value }}'"><x-icon :name="$icon" class="size-[18px]" />{{ $label }}</button>
                    @endforeach
                </div>
                <p class="section-title">{{ __('Tahun lahir') }}</p>
                <div class="card p-4">
                    @include('onboarding._stepper', ['field' => 'birth_year', 'label' => __('Tahun lahir'), 'display' => 'a.birth_year', 'input' => 'setBirthYear(v)', 'unit' => "($year - a.birth_year) + ' ".__('tahun')."'"])
                </div>
            </section>

            {{-- 4 Body: height + weight + live BMI --}}
            <section {!! $enter !!} x-show="step === 'body'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Tinggi dan berat badan') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Untuk BMI dan titik awal grafik berat badanmu.') }}</p>
                <div class="mb-2 flex items-center justify-between px-1"><p class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="ruler" class="size-4" />{{ __('Tinggi') }}</p>@include('onboarding._units', ['field' => 'length_unit', 'options' => ['cm', 'ft']])</div>
                <div class="card mb-6 p-4">
                    <template x-if="a.length_unit === 'cm'">
                        <div>@include('onboarding._stepper', ['field' => 'height_cm', 'label' => __('Tinggi'), 'display' => 'Math.round(a.height_cm)', 'input' => 'setHeight(v)', 'unit' => "'cm'"])</div>
                    </template>
                    <template x-if="a.length_unit === 'ft'">
                        <div>@include('onboarding._stepper', ['field' => 'height_cm', 'label' => __('Tinggi'), 'display' => 'heightDisplay', 'unit' => "'ft / in'"])</div>
                    </template>
                </div>
                <div class="mb-2 flex items-center justify-between px-1"><p class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="scale" class="size-4" />{{ __('Berat') }}</p>@include('onboarding._units', ['field' => 'weight_unit', 'options' => ['kg', 'lbs']])</div>
                <div class="card mb-6 p-4">
                    @include('onboarding._stepper', ['field' => 'weight_kg', 'label' => __('Berat'), 'display' => 'weightIn(a.weight_kg)', 'input' => "setWeight('weight_kg', v)", 'unit' => 'a.weight_unit'])
                </div>
                <div class="card p-4">
                    <div class="flex items-baseline justify-between">
                        <p class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="scale" class="size-4" />BMI</p>
                        <p><span class="text-xl font-semibold tabular-nums" x-text="bmi.toFixed(1)"></span> <span class="text-sm font-medium" :style="`color: ${bmiInfo.color}`" x-text="bmiInfo.label"></span></p>
                    </div>
                    <div class="relative mt-3 grid h-1.5 grid-cols-4 gap-0.5" aria-hidden="true">
                        <span class="rounded-l-full bg-primary/40"></span><span class="bg-done"></span><span class="bg-warn/70"></span><span class="rounded-r-full bg-danger/70"></span>
                        <span class="absolute -top-1 size-3.5 -translate-x-1/2 rounded-full border-2 border-card bg-ink transition-[left] duration-300" :style="`left: ${bmiInfo.pos}%`"></span>
                    </div>
                    <p class="mt-3 text-sm text-muted">{{ __('Berat sehat untuk tinggimu') }}: <span class="font-medium text-ink" x-text="weightIn(healthyRange[0]) + '–' + weightIn(healthyRange[1]) + ' ' + a.weight_unit"></span></p>
                </div>
            </section>

            {{-- 5 Target (BMI-based suggestion, customizable) --}}
            <section {!! $enter !!} x-show="step === 'target'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Target berat badan') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Kami sarankan dari BMI-mu. Ubah kalau punya target sendiri.') }}</p>
                <div class="card mb-3 p-4">
                    @include('onboarding._stepper', ['field' => 'target', 'label' => __('Target berat'), 'display' => 'weightIn(a.target_weight_kg ?? a.weight_kg)', 'input' => 'setTargetDisplay(v)', 'unit' => 'a.weight_unit'])
                    <p class="mt-4 text-center text-sm font-medium tabular-nums" :class="a.target_weight_kg < a.weight_kg ? 'text-done-ink' : 'text-muted'"
                       x-text="(Math.abs(a.target_weight_kg - a.weight_kg) < 0.25 ? @js(__('Pertahankan')) : (a.target_weight_kg < a.weight_kg ? '−' : '+') + weightIn(Math.abs(a.target_weight_kg - a.weight_kg)) + ' ' + a.weight_unit) + ' · BMI ' + targetBmi.toFixed(1)"></p>
                </div>
                <div class="rounded-2xl px-4 py-3.5 ring-1 ring-line ring-inset">
                    <div class="flex items-center justify-between gap-3">
                        <p class="flex items-center gap-1.5 text-sm"><x-icon name="sparkle" class="size-4 text-primary-ink" :duo="true" /><span class="text-muted">{{ __('Saran') }}</span> <span class="font-semibold tabular-nums" x-text="weightIn(suggestedTarget) + ' ' + a.weight_unit"></span></p>
                        <span x-show="a.target_auto" class="text-xs font-medium text-primary-ink">{{ __('Dipakai') }}</span>
                        <button type="button" x-show="!a.target_auto" class="btn-sm btn-ghost -my-1 text-primary-ink" @click="useSuggestion()">{{ __('Pakai saran') }}</button>
                    </div>
                    <p class="mt-1 text-[13px] text-muted" x-text="bmi < 18.5 ? @js(__('Naik bertahap ke BMI 20, sedikit di atas batas bawah rentang sehat.'))
                        : bmi > 24.9 ? @js(__('Turun ke batas atas rentang sehat (BMI 24,9).'))
                        : a.goal === 'lose_fat' ? @js(__('BMI-mu sudah sehat; turun ±5% untuk membakar lemak.'))
                        : a.goal === 'build_muscle' ? @js(__('BMI-mu sudah sehat; naik ±3% untuk ruang membangun otot.'))
                        : @js(__('BMI-mu sudah sehat; pertahankan berat sekarang.'))"></p>
                </div>
            </section>

            {{-- 6 Focus --}}
            <section {!! $enter !!} x-show="step === 'focus'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Area yang ingin difokuskan') }}</h1>
                <p class="mt-2 mb-5 text-muted">{{ __('Pilih Seluruh tubuh untuk latihan seimbang, atau ketuk otot di gambar.') }}</p>
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($focus as $value => $label)
                        <button type="button" class="chip" :class="a.focus_areas.includes('{{ $value }}') && 'chip-active'" :aria-pressed="a.focus_areas.includes('{{ $value }}')" @click="toggleFocus('{{ $value }}')">{{ $label }}</button>
                    @endforeach
                </div>
                <div x-ref="map" x-effect="a.focus_areas.length; paintMap($refs.map)" @click="clickMap($event)" class="card px-8 py-5">
                    <x-body-map :interactive="true" />
                </div>
            </section>

            {{-- 7 Equipment --}}
            <section {!! $enter !!} x-show="step === 'equipment'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Peralatan yang tersedia') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Plan hanya memakai gerakan yang bisa kamu lakukan.') }}</p>
                <div class="space-y-2">
                    @foreach (['gym' => ['building', __('Barbel, mesin, kabel, dumbbell')], 'dumbbell' => ['home', __('Dumbbell, kettlebell, band')], 'bodyweight' => ['body', __('Hanya berat badan')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\EquipmentLevel::from($value)->label(), 'hint' => $hint, 'active' => "a.equipment_level === '$value'", 'click' => "a.equipment_level = '$value'; $advance"])
                    @endforeach
                </div>
            </section>

            {{-- 8 Schedule: days (= frequency) + session length --}}
            <section {!! $enter !!} x-show="step === 'schedule'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Jadwal latihan') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Jumlah hari menentukan pembagian latihan (split).') }}</p>
                <p class="section-title flex items-center gap-1.5"><x-icon name="calendar" class="size-4" />{{ __('Hari latihan') }}</p>
                <div class="grid grid-cols-7 gap-1.5">
                    @foreach ($days as $value => $label)
                        <button type="button" class="h-12 rounded-xl text-sm font-medium transition-colors disabled:opacity-40" :class="a.training_days.includes({{ $value }}) ? 'bg-primary text-white' : 'bg-card ring-1 ring-line ring-inset'"
                                :aria-pressed="a.training_days.includes({{ $value }})" :disabled="maxDaysReached && !a.training_days.includes({{ $value }})" @click="toggleDay({{ $value }})">{{ $label }}</button>
                    @endforeach
                </div>
                <p class="mt-2 mb-8 px-1 text-sm text-muted">
                    <span class="font-medium text-ink" x-text="a.training_days.length"></span> {{ __('hari per minggu') }}
                    <span x-show="maxDaysReached">· {{ __('maksimal 6, sisakan satu hari istirahat') }}</span>
                </p>
                <p class="section-title flex items-center gap-1.5"><x-icon name="clock" class="size-4" />{{ __('Durasi per sesi') }}</p>
                <div class="segmented h-14" role="radiogroup" aria-label="{{ __('Durasi per sesi') }}">
                    @foreach ([30 => 4, 45 => 5, 60 => 6, 90 => 7] as $value => $n)
                        <button type="button" role="radio" class="seg h-[52px] flex-col gap-0 leading-tight" :class="a.session_minutes === {{ $value }} && 'seg-active'" :aria-checked="a.session_minutes === {{ $value }}" @click="a.session_minutes = {{ $value }}">
                            <span class="text-[15px] font-semibold text-ink">{{ $value }} {{ __('mnt') }}</span><span class="text-[11px]">{{ __(':n gerakan', ['n' => $n]) }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- 9 Strength (1RM) --}}
            <section {!! $enter !!} x-show="step === 'strength'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Seberapa kuat kamu sekarang?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Isi beban dan repetisi terbaikmu. Kami hitung estimasi 1RM (Epley) untuk beban awal.') }}</p>
                <label class="choice mb-5 cursor-pointer" :class="a.beginner && 'choice-active'">
                    <input type="checkbox" class="size-5 shrink-0 accent-[var(--app-primary)]" x-model="a.beginner">
                    <span><span class="block font-medium">{{ __('Saya pemula / belum tahu') }}</span><span class="block text-sm text-muted">{{ __('Beban awal dikosongkan, isi saat latihan pertama.') }}</span></span>
                </label>
                <div class="list-group" x-show="!a.beginner">
                    <div class="grid grid-cols-[1fr_5rem_4rem] gap-2 px-4 py-2 text-xs text-muted">
                        <span>{{ __('Gerakan') }}</span><span class="text-center" x-text="@js(__('Beban')) + ' (' + a.weight_unit + ')'"></span><span class="text-center">{{ __('Reps') }}</span>
                    </div>
                    @foreach (['bench' => __('Bench press'), 'squat' => __('Squat'), 'deadlift' => __('Deadlift')] as $lift => $label)
                        <div class="grid grid-cols-[1fr_5rem_4rem] items-center gap-2 px-4 py-2.5">
                            <div class="min-w-0"><p class="font-medium">{{ $label }}</p><p class="text-xs text-muted tabular-nums">1RM ≈ <span x-text="oneRmDisplay('{{ $lift }}')"></span></p></div>
                            <input type="number" inputmode="decimal" min="0" step="0.5" class="num-input" x-model.number="a.lifts.{{ $lift }}.weight" placeholder="—" aria-label="{{ $label }} {{ __('beban') }}">
                            <input type="number" inputmode="numeric" min="1" max="30" class="num-input" x-model.number="a.lifts.{{ $lift }}.reps" aria-label="{{ $label }} reps">
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- 10 Limitations + motivation --}}
            <section {!! $enter !!} x-show="step === 'limits'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Hal yang perlu kami tahu') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Gerakan yang membebani area bermasalah kami hindari.') }}</p>
                <p class="section-title flex items-center gap-1.5"><x-icon name="shield" class="size-4" />{{ __('Keluhan atau cedera') }}</p>
                <div class="mb-8 flex flex-wrap gap-2">
                    <button type="button" class="chip" :class="a.limitations.length === 0 && 'chip-active'" :aria-pressed="a.limitations.length === 0" @click="a.limitations = []">{{ __('Tidak ada') }}</button>
                    @foreach (['knee' => __('Lutut'), 'lower_back' => __('Punggung bawah'), 'shoulder' => __('Bahu')] as $value => $label)
                        <button type="button" class="chip" :class="a.limitations.includes('{{ $value }}') && 'chip-active'" :aria-pressed="a.limitations.includes('{{ $value }}')" @click="toggle('limitations', '{{ $value }}')">{{ $label }}</button>
                    @endforeach
                </div>
                <p class="section-title flex items-center gap-1.5"><x-icon name="heart" class="size-4" />{{ __('Motivasi (opsional)') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (['look_better' => __('Tampil lebih baik'), 'health' => __('Kesehatan'), 'strength' => __('Lebih kuat'), 'confidence' => __('Percaya diri'), 'energy' => __('Lebih berenergi'), 'sport' => __('Performa olahraga')] as $value => $label)
                        <button type="button" class="chip" :class="a.motivations.includes('{{ $value }}') && 'chip-active'" :aria-pressed="a.motivations.includes('{{ $value }}')" @click="toggle('motivations', '{{ $value }}')">{{ $label }}</button>
                    @endforeach
                </div>
            </section>

            {{-- 11 Summary --}}
            <section {!! $enter !!} x-show="step === 'summary'" x-cloak>
                <h1 class="text-[26px] leading-8 font-semibold">{{ __('Cek sekali lagi') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Ketuk baris untuk mengubah.') }}</p>
                @php
                    $rows = [
                        'goal' => [__('Tujuan'), "{build_muscle: '".\App\Enums\Goal::BuildMuscle->label()."', lose_fat: '".\App\Enums\Goal::LoseFat->label()."', get_stronger: '".\App\Enums\Goal::GetStronger->label()."', stay_fit: '".\App\Enums\Goal::StayFit->label()."'}[a.goal]"],
                        'experience' => [__('Pengalaman'), "{beginner: '".\App\Enums\Experience::Beginner->label()."', intermediate: '".\App\Enums\Experience::Intermediate->label()."', advanced: '".\App\Enums\Experience::Advanced->label()."'}[a.experience]"],
                        'body' => [__('Tinggi / berat'), "heightDisplay + (a.length_unit === 'cm' ? ' cm' : '') + ' · ' + weightIn(a.weight_kg) + ' ' + a.weight_unit"],
                        'target' => [__('Target berat'), "weightIn(a.target_weight_kg ?? a.weight_kg) + ' ' + a.weight_unit"],
                        'focus' => [__('Fokus'), "a.focus_areas.length ? a.focus_areas.map(f => (".json_encode($focus).")[f]).join(', ') : '".__('Seimbang')."'"],
                        'equipment' => [__('Peralatan'), "{gym: '".\App\Enums\EquipmentLevel::Gym->label()."', dumbbell: '".\App\Enums\EquipmentLevel::Dumbbell->label()."', bodyweight: '".\App\Enums\EquipmentLevel::Bodyweight->label()."'}[a.equipment_level]"],
                        'schedule' => [__('Jadwal'), "a.training_days.length + ' ".__('hari')." × ' + a.session_minutes + ' ".__('mnt')."'"],
                        'strength' => [__('1RM'), "a.beginner ? '".__('Pemula')."' : ['bench','squat','deadlift'].map(l => oneRmDisplay(l)).join(' · ')"],
                    ];
                @endphp
                <dl class="list-group">
                    @foreach ($rows as $stepKey => [$label, $expr])
                        <button type="button" class="list-row justify-between gap-4" @click="goTo('{{ $stepKey }}')">
                            <dt class="text-muted">{{ $label }}</dt>
                            <dd class="flex min-w-0 items-center gap-1 font-medium"><span class="truncate" x-text="{{ $expr }}"></span><x-icon name="chevron-right" class="size-4 shrink-0 text-muted" /></dd>
                        </button>
                    @endforeach
                </dl>
            </section>
        </div>

        <footer class="fixed inset-x-0 bottom-0 z-20 mx-auto max-w-[480px] border-t border-line bg-surface px-5 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))]">
            <button type="button" class="btn-primary w-full" :disabled="!valid" @click="next()"
                    x-text="i === steps.length - 1 ? @js(__('Buat plan saya')) : @js(__('Lanjut'))"></button>
        </footer>
    </div>
</div>
@endsection
