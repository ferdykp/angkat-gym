# Angkat — Gym Workout Planner & Log

Web app (PWA) untuk merencanakan dan mencatat latihan gym. Alurnya meniru app
"Gym Workout Planner & Gym Log", tapi semua fitur terbuka (tanpa premium).
Tujuan: pemakaian pribadi → portfolio → bisa dikomersialkan, jadi semua data
selalu terikat `user_id` (siap multi-user).

Spesifikasi lengkap: `docs/SPEC.md`. Kontrak desain (token, pola, alur): `docs/DESIGN.md`.
Screenshot referensi UI: `docs/referensi/`.
Baca keduanya sebelum mengerjakan fitur baru.

## Stack

- Laravel 13, PHP 8.3+, MySQL 8
- Blade + Tailwind CSS v4 + Alpine.js (tanpa Livewire, React, Vue, Bootstrap)
- Auth: Laravel Fortify (headless) dengan view Blade buatan sendiri
- Chart: Chart.js
- Offline: IndexedDB lewat Dexie.js, service worker lewat vite-plugin-pwa (Workbox)
- Test: Pest

## Konvensi

- Teks UI dalam **bahasa Inggris** (bahasa sumber: `__('English text')`, default locale `en`).
  Bahasa Indonesia opsional lewat `lang/id.json` (+ `lang/id/*.php`), dipilih di Profil.
  Kode, nama tabel, kolom, dan komentar dalam bahasa Inggris. Format angka ikut locale
  (`App\Support\Units::number`).
- Mobile-first tapi responsif penuh (uji 320–1440 px). HP & tablet: tab bar kapsul
  mengambang — Beranda (training), Program (custom), tombol **Mulai** di tengah, Library
  (exercises), Stats (report); Profile (me) lewat avatar. Desktop ≥1024 px: sidebar kiri
  + konten multi-kolom. Lebar kolom lewat utility `page`, `page-bar`, `focus-col`.
- Desain "Iron & Ember" (detail: `docs/DESIGN.md`): latar grafit/kertas, aksen bara
  `#FF5A1F` (teks di atasnya hitam), rekor emas, judul & angka Big Shoulders Display,
  teks Archivo (variable font, self-host via `laravel-vite-plugin/fonts`).
- Controller tipis; logika domain di `app/Services` (PlanGenerator,
  PersonalRecordDetector, WorkoutStats). Validasi lewat Form Request.
- Setiap query data user harus di-scope ke user yang login (Policy atau
  global scope). Jangan pernah percaya `user_id` dari request.
- Satuan disimpan dalam metrik (kg, cm). Konversi ke lbs/ft hanya di tampilan.

## Aturan domain

- Estimasi 1RM (Epley): `weight * (1 + reps / 30)`, dibulatkan 0,5 kg.
- BMI: `weight_kg / (height_m ^ 2)`, 1 desimal.
- Kalori workout (`EnergyCalculator`): MET × berat badan × jam. MET kekuatan dari kepadatan
  (set kerja/menit ≥ 0,3 → 6,0; ≥ 0,15 → 5,0; lainnya 3,5); set dengan jarak = kardio MET 7,0.
  Disimpan di `workouts.calories_kcal` saat FINISH (tidak dihitung ulang).
- Target harian: BMR Mifflin-St Jeor × faktor aktivitas (hari latihan/minggu) + penyesuaian
  tujuan; minimum aman 1200 (perempuan) / 1500 kkal. Protein 1,6–2,2 g/kg sesuai tujuan.
- Volume: jumlah `weight * reps` dari set yang `is_completed` dan
  `set_type != warmup`; beban negatif (bantuan/assisted) dihitung 0.
- Jenis PR: `max_weight`, `e1rm` (hanya set ≤ 12 reps), `set_volume`, `max_reps`,
  `max_duration`, `max_distance`. Dihitung saat
  workout di-FINISH, disimpan di `personal_records` (unik per user, exercise,
  type).
- Status workout: `active` → `paused` (Away for a while) → `active` →
  `finished`. Quit = hapus workout. Restart = reset set & timer.
- Exercise bawaan punya `user_id = null`; custom exercise punya `user_id`.
- Plan dari onboarding disimpan sebagai `routines` dengan `source = 'plan'`;
  buatan user `source = 'custom'`.

## Tabel

users, user_profiles, muscles, exercises, exercise_muscle, routines,
routine_items, workouts, workout_sets, personal_records, body_measurements,
push_subscriptions.
Detail kolom ada di `docs/SPEC.md` bagian "Skema database".

## Offline & sync

- Sesi workout yang berjalan disimpan di IndexedDB setiap kali set berubah.
- Setiap workout punya `client_uuid` dari browser. Endpoint sync bersifat
  idempotent: kirim ulang dengan `client_uuid` yang sama tidak membuat duplikat.
- Rest timer memakai Screen Wake Lock API + `navigator.vibrate`, dengan
  fallback suara (+ hitung mundur suara opsional). Saat halaman tersembunyi: satu notifikasi
  `tag: 'workout'` (tombol Skip/+30s), dan server juga mengirim Web Push di akhir rest
  (`POST /push/rest`, job `SendRestOverPush`) karena timer JS dibekukan saat HP terkunci.
- Pengingat latihan: `push:reminders` dijadwalkan tiap menit (butuh `schedule:run` di cron).

## Aset

- Data exercise dari free-exercise-db (public domain) di
  `database/data/exercises.json`, gambar di `public/exercise-images/` (bukan `public/exercises/`:
  folder itu akan bentrok dengan route `/exercises`).
- Setiap gambar `.webp` punya pasangan `.thumb.webp` (lebar 200 px) untuk daftar
  (`App\Support\Images`). Dibuat oleh `exercises:import` dan saat upload foto custom
  (foto juga dikecilkan ke WebP 960 px). Gambar non-WebP tidak punya thumbnail.
- Body map otot = SVG buatan sendiri (`resources/svg/body-front.svg`,
  `body-back.svg`), satu `<path id="muscle-{slug}">` per otot (+ lapisan serat
  `.body-fibers`). Dibuat oleh `node scripts/body-map.mjs`: ubah titik di sana, bukan SVG-nya.
- Jangan pakai gambar, foto, atau ikon dari app referensi.

## Perintah

- `composer dev` — server, queue, Vite sekaligus
- `php artisan migrate:fresh --seed` — reset DB + seed exercise
- `./vendor/bin/pest` — jalankan test
- `./vendor/bin/pint` — format kode

## Cara kerja

- Kerjakan per tahap sesuai `docs/PROMPTS.md`. Selesaikan satu tahap,
  pastikan test lulus, baru lanjut.
- Tulis test Pest untuk setiap service domain dan endpoint.
- Jangan menambah package baru tanpa menyebut alasannya.
