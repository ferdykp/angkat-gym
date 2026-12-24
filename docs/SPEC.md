# Angkat — Spesifikasi

Dokumen ini ditulis ulang dari nol (dokumen referensi asli tidak tersedia) dan
menjadi sumber kebenaran untuk fitur, skema, dan aturan domain.

## Prinsip produk

- **Cepat di gym**: satu tangan, satu ketukan per set ("CATAT SET BERIKUTNYA").
- **Offline-first**: sesi workout jalan penuh tanpa sinyal, sync saat online.
- **Progres terlihat**: PR otomatis, e1RM, volume, heatmap otot.
- **Semua fitur terbuka**: tanpa premium.

## Navigasi

HP & tablet: tab bar kapsul mengambang — Home (`/training`), Plans (`/custom`),
tombol **Start** di tengah (sheet: routine aktif + sesi terbuka), Library
(`/exercises`), Stats (`/report`). Profile (`/me`) lewat avatar di header.
Desktop ≥1024 px: sidebar kiri dengan menu yang sama. Onboarding dan sesi
workout memakai layout fokus tanpa nav.

## Onboarding (11 langkah)

| # | Langkah | Input | Disimpan |
|---|---|---|---|
| 1 | Tujuan | pilihan tunggal: build_muscle, lose_fat, get_stronger, stay_fit | `goal` |
| 2 | Pengalaman | pilihan tunggal: beginner, intermediate, advanced (pemula → centang "pemula" di langkah 9) | `experience` |
| 3 | Tentang kamu | segmen jenis kelamin + stepper tahun lahir | `gender`, `birth_year` |
| 4 | Tubuh | stepper tinggi (cm/ft) + berat (kg/lbs), BMI langsung + rentang berat sehat | `height_cm`, `weight_kg` (+ body_measurements) |
| 5 | Target berat | stepper, default saran dari BMI, tombol "Pakai saran" | `target_weight_kg` |
| 6 | Area fokus | chip "Seluruh tubuh"/area atau body map multi | `focus_areas[]` (`full` eksklusif) |
| 7 | Peralatan | pilihan tunggal: gym, dumbbell, bodyweight | `equipment_level` |
| 8 | Jadwal | chip hari Sen–Min (maks. 6; jumlahnya = frekuensi) + segmen durasi 30/45/60/90 | `training_days[]`, `days_per_week`, `session_minutes` |
| 9 | Kekuatan | bench/squat/deadlift: beban × reps (Epley), opsi "Saya pemula" | `bench_1rm`, `squat_1rm`, `deadlift_1rm` |
| 10 | Kendala & motivasi | chip multi | `limitations[]`, `motivations[]` |
| 11 | Ringkasan | review semua jawaban, ketuk baris untuk mengubah | — |

Saran target berat (`resources/js/lib/body.js`): BMI < 18,5 → berat di BMI 20;
BMI > 24,9 → batas atas sehat (BMI 24,9); di rentang sehat → lose_fat −5 %,
build_muscle +3 %, lainnya tetap; selalu dijepit ke rentang sehat, dibulatkan 0,5 kg.

Lalu layar loading persen → layar hasil plan → "Mulai Sekarang".

## Generate plan (`App\Services\PlanGenerator`)

- **Split dari frekuensi**: 1–2 = Full Body; 3 = Full Body (pemula atau fokus
  "Seluruh tubuh") atau Push/Pull/Legs; 4 = Upper/Lower ×2; 5 = PPL + Upper + Lower; 6 = PPL ×2.
- **Tujuan → set × reps × rest** (compound / isolation):
  build_muscle 4×10 / 3×12, 90 dtk; lose_fat 3×15 / 3×15, 45 dtk;
  get_stronger 5×5 / 3×10, 150 dtk; stay_fit 3×12 / 3×12, 60 dtk.
  Pemula: −1 set (min 2).
- **Peralatan → filter**: gym = semua; dumbbell = dumbbell, kettlebell,
  band, bodyweight; bodyweight = bodyweight.
- **Durasi → jumlah exercise**: 30 = 4, 45 = 5, 60 = 6, 90 = 7.
- **Fokus → prioritas**: slot yang melatih area fokus dinaikkan sebelum dipotong.
- **Kendala → eksklusi** exercise berisiko (mis. lutut: lunge/jump).
- **1RM → beban awal**: `e1rm_lift × rasio_exercise / (1 + reps/30) × 0.9`,
  dibulatkan 2,5 kg (dumbbell 1 kg). Pemula: beban kosong.
- Compound selalu sebelum isolation. Deterministik: seed dari user + jawaban.
- Disimpan sebagai `routines` `source = plan` dengan `day_index`.

## Sesi workout berjalan

- Header: kembali (menu Pause), nama, timer (bisa dikoreksi), SELESAI.
- Akordion per exercise: thumbnail, nama, "x/y Selesai", menu ⋯ (ganti,
  hapus, pindah, catatan, ubah rest, riwayat). Baris set: checkbox, nomor,
  "sebelumnya", lalu input sesuai `tracking_type`:
  `weight_reps` kg + reps · `bodyweight_reps` ±kg + reps (negatif = bantuan, mis. assisted
  pull-up; tidak menambah volume / PR beban) · `duration` menit + detik ·
  `distance_duration` km/mi + menit desimal (cardio). Waktu tampil `m:ss` di mana pun.
  Set selesai hijau, penanda set berikutnya.
- **Timer set** (gerakan berwaktu): "Mulai timer" untuk set berikutnya, hitung naik,
  bunyi + getar saat mencapai target, "Stop & catat" mengisi durasi dan mencentang set.
- Tipe set: normal, warmup (W), drop (D), failure (F) — ketuk nomor untuk ganti.
- Footer: SEMUA dan CATAT SET BERIKUTNYA (+ rest timer).
- Rest timer: hitung mundur, ±15 dtk, lewati, Wake Lock, getar, bunyi.
- Menu Pause: Tinggalkan sebentar (paused), Ulangi (reset), Keluar (hapus), Lanjutkan.
- State disimpan ke IndexedDB setiap berubah; sync `PUT /workouts/{uuid}/sync`.
- SELESAI → durasi, volume, PR → ringkasan.
- **Progresi otomatis** (double progression): kalau semua set kerja sesi lalu
  mencapai target reps, beban awal naik satu langkah (dumbbell/kettlebell +1 kg,
  lainnya +2,5 kg) dan reps kembali ke target. Ditandai badge "naik beban".
- **PR langsung**: saat set dicentang dan melampaui beban terberat, e1RM, waktu
  terlama, atau jarak terjauh tersimpan → trofi di baris set + toast (hanya jika sudah ada riwayat).
- Timer istirahat menampilkan "Berikutnya" (gerakan, set, beban × reps) dan
  mengirim notifikasi saat selesai bila app di background (izin diminta saat
  timer pertama).
- Ringkasan membandingkan volume, set, dan durasi dengan sesi sebelumnya dari
  routine yang sama.
- Picker/daftar gerakan menampilkan grup "Terakhir dipakai" (8 gerakan) saat
  tidak ada pencarian atau filter.

## Tab Report (`App\Services\WorkoutStats`)

| Kartu | Isi |
|---|---|
| Total | jumlah workout, menit, volume kg |
| Minggu ini | 7 hari (ditandai), menit hari ini, rata-rata menit/minggu, streak |
| Frekuensi otot | body map depan/belakang, intensitas dari jumlah set 7/30 hari |
| Berat & BMI | grafik + input berat baru |
| Exercise | grafik e1RM & volume per sesi untuk exercise terpilih |
| PR | daftar PR 30 hari |
| Riwayat | kalender bulanan, ketuk hari → sesi |

## Skema database

| Tabel | Kolom utama |
|---|---|
| user_profiles | user_id (unik), gender, birth_year, height_cm, weight_kg, target_weight_kg, goal, experience, equipment_level, focus_areas (json), days_per_week, training_days (json), session_minutes, bench_1rm, squat_1rm, deadlift_1rm, limitations (json), motivations (json), weight_unit, length_unit, default_rest_seconds, sound_enabled, vibration_enabled, voice_enabled, week_starts_on, theme, locale, timezone (IANA, dari browser), has_seen_workout_guide, reminder_time (lokal), reminded_on |
| muscles | slug (unik), name, name_id, body_side (front/back/both), group |
| exercises | user_id null = bawaan, source_id (unik), name, equipment, mechanic, force, level, category, tracking_type, instructions (json), images (json), photo_path, archived_at |
| exercise_muscle | exercise_id, muscle_id, role (primary/secondary) |
| routines | user_id, name, source (plan/custom), day_index, notes, last_performed_at, archived_at |
| routine_items | routine_id, exercise_id, sort_order, target_sets, target_reps, target_seconds, target_distance_m, target_weight_kg, rest_seconds, superset_group |
| workouts | user_id, routine_id, client_uuid (unik), name, status, started_at, finished_at, duration_seconds, total_volume_kg, total_sets, calories_kcal (perkiraan, dihitung saat FINISH), meta (json: timer + catatan/rest per exercise) |
| workout_sets | workout_id, exercise_id, exercise_position, position, set_type, weight_kg (negatif = bantuan), reps, duration_seconds, distance_m, is_completed, completed_at |
| personal_records | user_id, exercise_id, workout_id, type (max_weight, e1rm, set_volume, max_reps, max_duration, max_distance), value, weight_kg, reps, achieved_at — unik (user_id, exercise_id, type) |
| body_measurements | user_id, measured_on, weight_kg — unik (user_id, measured_on) |
| personal_record_history | user_id, exercise_id, workout_id, type, value, achieved_at — setiap rekor yang pernah dibuat (rekap) |
| push_subscriptions | user_id, endpoint (unik, satu per browser), p256dh, auth — Web Push (`PushNotifier`), mati tanpa kunci VAPID (`php artisan webpush:keys`) |

Indeks: `workouts (user_id, status)`, `workouts (user_id, finished_at)`,
`workout_sets (exercise_id, workout_id)`, `exercises (user_id, name)`.

- Hapus exercise custom yang sudah punya set tercatat = **arsip** (`archived_at`):
  hilang dari Library, picker, dan routine, tapi riwayat & PR tetap. Tanpa set = hapus permanen.
- Waktu disimpan di `app.timezone`; "hari ini", minggu, streak, kalender, dan jam
  tampil memakai `user_profiles.timezone` (`App\Support\Clock`).
- Cardio bawaan yang berpindah tempat (lari, treadmill, rowing, sepeda, renang…) =
  `distance_duration`; gerakan di tempat (burpee, jumping jack, …) dan stretching = `duration`
  (`ImportExercises::trackingType`).
- PR e1RM hanya dari set ≤ 12 reps (`Formula::E1RM_MAX_REPS`); Epley tidak akurat di atasnya.

## Tab Me

Profil (ubah jawaban onboarding, buat ulang plan — plan lama diarsipkan),
pengaturan (unit, rest default, suara, getar, awal minggu, tema), bahasa,
data (export CSV format Hevy, import CSV Hevy/Strong dengan pratinjau), akun
(ganti password, logout, hapus akun dengan ketik `DELETE`, atau `HAPUS` di bahasa Indonesia).
