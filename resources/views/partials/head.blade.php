@php
    $profile = auth()->user()?->profile;
    $client = [
        'user' => auth()->id(),
        'unit' => $profile->weight_unit ?? 'kg',
        'distUnit' => \App\Support\Units::distanceUnit(),
        'sound' => $profile->sound_enabled ?? true,
        'vibrate' => $profile->vibration_enabled ?? true,
        'voice' => $profile->voice_enabled ?? false,
        // Body weight for the live kcal estimate in the session (EnergyCalculator::bodyWeight).
        'bodyKg' => auth()->user() ? app(\App\Services\EnergyCalculator::class)->bodyWeight(auth()->user()) : null,
        'vapid' => config('services.webpush.public_key'),
        'restDefault' => $profile->default_rest_seconds ?? 90,
        'locale' => app()->getLocale(),
        // Only once a profile exists; app.js keeps it in step with the device zone.
        'timezone' => $profile ? ($profile->timezone ?? '') : null,
        'i18n' => [
            'replaceSession' => __('You have an unfinished session. Discard it and start a new one? (Cancel = resume the old one)'),
            'freeWorkout' => __('Free workout'),
            'addExerciseFirst' => __('Add at least one exercise.'),
            'allDone' => __('All sets done! Tap FINISH to save.'),
            'removeExercise' => __('Remove this exercise from the session?'),
            'renameWorkout' => __('Workout name'),
            'editTimer' => __('Correct duration (minutes)'),
            'restartConfirm' => __('Restart session? All checks and the timer are reset.'),
            'quitConfirm' => __('Discard this session? Logged sets will not be saved.'),
            'noSetsDone' => __('No sets checked yet.'),
            'bmiUnder' => __('Underweight'),
            'bmiNormal' => __('Normal'),
            'bmiOver' => __('Overweight'),
            'bmiObese' => __('Obese'),
            'recent' => __('Recently used'),
            'newRecord' => __('New record'),
            'restOver' => __('Rest is over'),
            'set' => __('Set'),
            'rest' => __('Rest'),
            'skip' => __('Skip'),
            'next' => __('Next'),
            'setsDone' => __('sets done'),
            'logSet' => __('Log set'),
            'needWorkWeight' => __('Enter a working weight first.'),
            'noWarmupNeeded' => __('This weight is light enough to skip a warm-up.'),
            'syncFailed' => __('This workout couldn\'t be synced and is kept on this device.'),
        ],
    ];
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0E0E0F" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#F4F1EC" media="(prefers-color-scheme: light)">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/favicon.svg?v=3" type="image/svg+xml">
<link rel="icon" href="/icons/icon-192.png?v=3" sizes="192x192">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png?v=3">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
<script>
    (() => {
        const theme = @json($profile->theme ?? 'system');
        const dark = theme === 'dark' || (theme === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
    // Skipped cross-document view transitions (e.g. POST + redirect) are fine; keep their promises quiet.
    ['pageswap', 'pagereveal'].forEach((type) => addEventListener(type, (e) =>
        ['ready', 'finished', 'updateCallbackDone'].forEach((k) => e.viewTransition?.[k]?.catch(() => {}))));
    window.Angkat = {{ \Illuminate\Support\Js::from($client) }};
</script>
{{-- Prefetch same-origin pages on hover/touch so tab switches feel instant. Only over HTTPS:
     Safari rejects every prefetch on plain http (local dev) and logs an error per link. --}}
<script>
    if (location.protocol === 'https:' && HTMLScriptElement.supports?.('speculationrules')) {
        const rules = document.createElement('script');
        rules.type = 'speculationrules';
        rules.textContent = JSON.stringify({ prefetch: [{ where: { and: [{ href_matches: '/*' }, { not: { href_matches: ['/me/export*', '/sw.js', '/logout'] } }] }, eagerness: 'moderate' }] });
        document.head.append(rules);
    }
</script>
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
