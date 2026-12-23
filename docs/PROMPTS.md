# Angkat — Panduan build dengan Claude Code

## A. Yang perlu disiapkan

| Kebutuhan | Versi | Kegunaan |
| --- | --- | --- |
| PHP | 8.3+ | Laravel 13 |
| Composer | 2.x | dependency PHP |
| Node.js | 20.19+ atau 22.12+ | Vite, Tailwind v4 |
| MySQL | 8.x | database |
| Git + GitHub repo | — | versioning |
| Claude Code | terbaru | agent yang mengerjakan prompt di bawah |

Bahan referensi:

1. Export dokumen "Spesifikasi fitur gym workout planner & log" ke Markdown,
   simpan sebagai `docs/SPEC.md`.
2. Salin screenshot referensi ke `docs/referensi/`.
3. Salin `CLAUDE.md` ke root project, dan file ini ke `docs/PROMPTS.md`.

## B. Setup awal (jalankan sendiri di terminal)

```bash
composer global require laravel/installer
laravel new angkat          # pilih: No starter kit, Pest, MySQL
cd angkat
mkdir -p docs/referensi database/data
# taruh CLAUDE.md, docs/SPEC.md, docs/PROMPTS.md, screenshot di tempatnya
git init && git add . && git commit -m "chore: init Laravel 13"
claude                      # buka Claude Code di folder project
```

Cara pakai: tempel satu prompt per tahap. Review hasilnya, jalankan test,
commit, baru lanjut ke tahap berikutnya.

---

## Tahap 0 — Fondasi teknis

```
Baca CLAUDE.md dan docs/SPEC.md dulu.

Siapkan fondasi project:
1. Install dan konfigurasi: laravel/fortify (registration, login, reset
   password, tanpa 2FA), alpinejs, chart.js, dexie, vite-plugin-pwa.
   Tailwind v4 sudah bawaan Laravel 13, cukup set tema (warna & font Outfit
   sesuai CLAUDE.md).
2. Buat view Blade untuk login, register, lupa password dengan gaya mobile-first.
3. Buat layout utama `layouts/app.blade.php`: kolom tengah maks 480px,
   bottom nav 5 tab (Training, Custom, Exercises, Report, Me) dengan ikon
   SVG inline dan state aktif biru. Buat layout `layouts/focus.blade.php`
   tanpa bottom nav untuk onboarding dan sesi workout.
4. Buat route dan halaman kosong untuk kelima tab, semua di balik middleware auth.
5. Siapkan file bahasa lang/id dan lang/en, default id.
Tulis test Pest: guest diarahkan ke login, user login bisa membuka kelima tab.
```

## Tahap 1 — Database & data exercise

```
Ikuti bagian "Skema database" di docs/SPEC.md.

1. Buat migration, model, factory, dan relasi Eloquent untuk: user_profiles,
   muscles, exercises, exercise_muscle, routines, routine_items, workouts,
   workout_sets, personal_records, body_measurements. Pakai enum PHP untuk
   kolom bertipe pilihan (Goal, EquipmentLevel, SetType, WorkoutStatus,
   PrType, TrackingType, RoutineSource). Tambahkan indeks dari SPEC.
2. Tambahkan global scope / policy supaya data user hanya bisa diakses
   pemiliknya. Exercise dengan user_id null terlihat oleh semua user.
3. Buat seeder MuscleSeeder (daftar otot + body_side front/back).
4. Buat command `php artisan exercises:import` yang membaca
   database/data/exercises.json (format free-exercise-db: name, force, level,
   mechanic, equipment, primaryMuscles, secondaryMuscles, instructions,
   category, images), memetakan equipment & otot ke skema kita, menentukan
   tracking_type, menyalin gambar ke public/exercises, dan idempotent bila
   dijalankan ulang. Nama tampilan pakai format "Nama · Alat".
5. DatabaseSeeder memanggil seeder otot lalu import exercise.
Tulis test untuk import (pakai fixture JSON kecil) dan untuk scope kepemilikan.
```

Sebelum tahap ini, download `dist/exercises.json` dan folder `exercises/`
(gambar) dari github.com/yuhonas/free-exercise-db, taruh di
`database/data/`.

## Tahap 2 — Tab Exercises

```
Bangun tab Exercises sesuai docs/SPEC.md dan screenshot di docs/referensi.

1. Daftar alfabet dengan header huruf, tiap baris: thumbnail, nama, otot target.
2. Ikon cari di header membuka input pencarian (debounce, Alpine + endpoint JSON).
3. Chip filter "Semua (N)" membuka bottom sheet: otot, equipment, mekanik,
   sumber (bawaan/custom). Angka N ikut filter.
4. FAB "+" untuk membuat custom exercise (nama, otot utama, otot sekunder,
   equipment, tracking_type, foto opsional). Bisa edit/hapus custom milik sendiri.
5. Halaman detail exercise: gambar, langkah, otot, dan tab Riwayat (kosong
   dulu, diisi di tahap 6).
6. Buat komponen Blade `<x-exercise-picker>` (modal multi-pilih dengan cari +
   filter) yang nanti dipakai di builder routine dan sesi workout.
Tulis test untuk pencarian, filter, dan CRUD custom exercise.
```

## Tahap 3 — Tab Custom (routine builder)

```
Bangun tab Custom sesuai SPEC.

1. Empty state "Buat workout custom pertamamu" + tombol MULAI.
2. Builder (mode edit): nama default "Latihan Baru N" bisa di-rename,
   tombol "+ Tambah exercise" membuka <x-exercise-picker>.
3. Per exercise: target set, reps atau detik, beban, waktu istirahat,
   urutan (drag & drop dengan Alpine, simpan sort_order), superset_group,
   hapus.
4. Daftar routine custom berupa kartu (nama, jumlah exercise, 3 exercise
   pertama "3 × 12", Lihat semua), aksi duplikat & hapus, tombol Mulai.
Tulis test CRUD routine dan routine_items.
```

## Tahap 4 — Sesi workout (inti app)

```
Bangun layar sesi workout sesuai bagian "Sesi workout berjalan" di SPEC dan
screenshot sesi + menu Pause di docs/referensi. Pakai layout focus.

1. POST /workouts membuat workout dari routine (atau kosong), status active,
   dengan client_uuid dari browser. Set awal diisi dari target routine, atau
   dari sesi terakhir exercise yang sama bila ada.
2. Header: tombol kembali (buka menu Pause), nama workout, timer berjalan
   (bisa dikoreksi via ikon pensil), tombol SELESAI.
3. Akordion per exercise: thumbnail + ikon ?, nama, "x/y Selesai", menu ⋯
   (ganti exercise, hapus, pindah urutan, catatan, ubah rest, lihat riwayat).
   Baris set: checkbox, nomor, input kg, input reps; selesai = hijau.
   Penanda set berikutnya di kiri. "+ Tambah set".
4. Footer: tombol SEMUA (centang semua set exercise aktif) dan
   CATAT SET BERIKUTNYA (centang set berikutnya, mulai rest timer).
5. Rest timer overlay: hitung mundur, +15/-15 detik, lewati; Wake Lock,
   getar, suara saat habis.
6. Menu Pause overlay biru: Tinggalkan sebentar (status paused, kembali ke
   Training, tombol "Lanjutkan" muncul di sana), Ulangi, Keluar (konfirmasi,
   hapus), Lanjutkan.
7. State sesi dikelola satu komponen Alpine; setiap perubahan disimpan ke
   IndexedDB (Dexie) dan di-sync ke PUT /workouts/{client_uuid}/sync secara
   idempotent bila online.
8. SELESAI: hitung durasi & volume, jalankan PersonalRecordDetector, tampilkan
   ringkasan (durasi, volume, jumlah set, PR baru).
9. Guide pertama kali dengan tooltip + "Lewati panduan", disimpan di
   user_profiles.has_seen_workout_guide.
Tulis test untuk sync idempotent, perhitungan volume, dan semua jenis PR.
```

## Tahap 5 — Onboarding, plan, tab Training

```
Bangun onboarding 17 langkah sesuai tabel "Onboarding" di SPEC dan
screenshot di docs/referensi.

1. Satu halaman Alpine multi-step dengan progress bar, tombol kembali, Next
   aktif bila valid. Jawaban disimpan di localStorage selama proses, dikirim
   sekali di akhir. User yang belum punya user_profiles diarahkan ke sini
   setelah login.
2. Komponen: kartu pilihan (single & multi), chip, ruler picker tinggi/berat
   dengan toggle unit, kartu BMI live, slider frekuensi dengan gauge SVG,
   form estimasi 1RM (Epley) dengan opsi "Saya pemula".
3. Body map SVG depan & belakang (resources/svg) yang menyala sesuai area fokus.
4. App\Services\PlanGenerator: aturan di bagian "Generate plan" SPEC
   (goal → set×reps, equipment → filter, fokus → template, durasi → jumlah
   exercise, 1RM → beban awal). Compound dulu baru isolation. Simpan sebagai
   routines source=plan. Deterministik untuk input yang sama (pakai seed).
5. Layar loading persen lalu layar hasil plan (nama, goal, 1RM, fokus,
   equipment, body map, grafik proyeksi 1RM 8 minggu dengan Chart.js), tombol
   Mulai Sekarang.
6. Tab Training: kartu workout plan (nama, jumlah exercise, ikon body map,
   3 exercise pertama, Lihat semua), detail workout, tombol Mulai, tombol
   Lanjutkan untuk sesi paused, label terakhir dikerjakan.
Tulis test PlanGenerator untuk setiap kombinasi goal × equipment.
```

## Tahap 6 — Tab Report & progres

```
Bangun tab Report sesuai tabel "Tab Report" di SPEC.

1. App\Services\WorkoutStats untuk semua angka di bawah (dengan cache per user,
   di-invalidate saat workout selesai).
2. Kartu Total: jumlah workout, waktu (menit), volume (kg).
3. Minggu ini: kalender 7 hari (hari latihan ditandai), menit hari ini,
   rata-rata menit per minggu.
4. Frekuensi latihan: body map depan-belakang, intensitas warna per otot dari
   jumlah set 7/30 hari (toggle), dengan legenda.
5. Grafik berat badan + BMI (input berat baru dari sini), grafik e1RM &
   volume per exercise terpilih, daftar PR 30 hari, kalender riwayat bulanan
   dengan detail sesi.
6. Isi tab Riwayat di detail exercise (tahap 2) dengan grafik & PR.
Tulis test untuk WorkoutStats.
```

## Tahap 7 — PWA & offline

```
Jadikan app PWA yang bisa dipakai di gym tanpa sinyal.

1. Manifest (nama Angkat, ikon 192/512/maskable, theme biru, display standalone).
2. Service worker (vite-plugin-pwa/Workbox): precache aset build, cache
   gambar exercise (CacheFirst), halaman shell, fallback offline.
3. Sesi workout bisa dimulai dan diselesaikan sepenuhnya offline; antrian
   sync di IndexedDB dikirim saat kembali online (event online + background
   retry). Tampilkan indikator status sync.
4. Banner "Pasang ke layar utama" yang sopan (sekali, bisa ditutup).
Uji manual dengan DevTools offline, dokumentasikan langkahnya di docs/OFFLINE.md.
```

## Tahap 8 — Tab Me & polish

```
Bangun tab Me sesuai SPEC.

1. Header avatar + sapaan.
2. Profil saya: ubah jawaban onboarding, tombol "Buat ulang plan" (konfirmasi,
   routine plan lama diarsipkan).
3. Pengaturan umum: unit kg/lbs & cm/ft, rest default, suara & getar, hari
   mulai minggu, tema terang/gelap.
4. Bahasa: Indonesia / English.
5. Data: export CSV (workout + set), import CSV format Hevy/Strong
   (dengan pratinjau sebelum simpan).
6. Akun: ganti password, logout, hapus akun + semua data (konfirmasi ketik).
Lalu audit: aksesibilitas dasar, empty state di semua halaman, loading state,
N+1 query (pakai preventLazyLoading di local), dan jalankan pint + pest.
```
