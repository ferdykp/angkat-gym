@php
    $profile = auth()->user()?->profile;
    $client = [
        'user' => auth()->id(),
        'unit' => $profile->weight_unit ?? 'kg',
        'sound' => $profile->sound_enabled ?? true,
        'vibrate' => $profile->vibration_enabled ?? true,
        'restDefault' => $profile->default_rest_seconds ?? 90,
        'locale' => app()->getLocale(),
        'i18n' => [
            'replaceSession' => __('Ada sesi yang belum selesai. Buang sesi itu dan mulai yang baru? (Batal = lanjutkan sesi lama)'),
            'freeWorkout' => __('Latihan bebas'),
            'addExerciseFirst' => __('Tambahkan minimal satu gerakan.'),
            'allDone' => __('Semua set selesai! Ketuk SELESAI untuk menyimpan.'),
            'removeExercise' => __('Hapus gerakan ini dari sesi?'),
            'renameWorkout' => __('Nama workout'),
            'editTimer' => __('Koreksi durasi (menit)'),
            'restartConfirm' => __('Ulangi sesi? Semua centang dan timer direset.'),
            'quitConfirm' => __('Keluar dan hapus sesi ini? Data sesi tidak disimpan.'),
            'noSetsDone' => __('Belum ada set yang dicentang.'),
            'bmiUnder' => __('Berat kurang'),
            'bmiNormal' => __('Normal'),
            'bmiOver' => __('Berat berlebih'),
            'bmiObese' => __('Obesitas'),
            'freqLight' => __('Ringan'),
            'freqBalanced' => __('Seimbang'),
            'freqIntense' => __('Intens'),
            'recent' => __('Terakhir dipakai'),
            'newRecord' => __('Rekor baru'),
            'restOver' => __('Istirahat selesai'),
            'set' => __('Set'),
            'syncFailed' => __('Workout gagal disinkronkan dan tetap disimpan di perangkat ini.'),
        ],
    ];
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#07080C" media="(prefers-color-scheme: dark)">
<meta name="theme-color" content="#F2F2F7" media="(prefers-color-scheme: light)">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/icons/icon-192.png">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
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
{{-- Prefetch same-origin pages on hover/touch so tab switches feel instant (Chromium; ignored elsewhere). --}}
<script type="speculationrules">
    {"prefetch": [{"where": {"and": [{"href_matches": "/*"}, {"not": {"href_matches": ["/me/export*", "/sw.js", "/logout"]}}]}, "eagerness": "moderate"}]}
</script>
@fonts
@vite(['resources/css/app.css', 'resources/js/app.js'])
