# Angkat — Gym Workout Planner & Log

PWA mobile-first untuk merencanakan dan mencatat latihan gym. Semua fitur terbuka.

- **Onboarding 11 langkah** menghasilkan plan mingguan yang deterministik
  (`App\Services\PlanGenerator`): split dari frekuensi, set×reps dari tujuan,
  filter alat, prioritas area fokus, hindari gerakan sesuai kendala, beban awal
  dari estimasi 1RM (Epley).
- **Sesi workout**: satu ketukan per set, rest timer (Wake Lock, getar, bunyi),
  superset, tipe set (W/D/F), "sebelumnya" dari sesi terakhir, menu jeda.
  Jalan penuh **offline** (IndexedDB + outbox, sync idempotent per `client_uuid`).
- **Rekor otomatis** (beban, e1RM, volume set, reps) dan **Laporan**: total,
  minggu ini + streak, heatmap otot 7/30 hari, volume mingguan, berat badan & BMI,
  progres per gerakan, kalender riwayat.
- **897 gerakan** dari free-exercise-db (public domain) + gerakan custom berfoto.
- Export/import CSV (Hevy/Strong), kg/lbs, cm/ft, tema terang/gelap, ID/EN.

## Menjalankan

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # isi kredensial DB_*
php artisan migrate --seed      # tabel + otot + import 897 gerakan & gambar WebP
php artisan storage:link        # foto gerakan custom
composer dev                    # server + queue + Vite
```

Test: `./vendor/bin/pest` · Format: `./vendor/bin/pint` · Offline: `docs/OFFLINE.md`
· Spesifikasi: `docs/SPEC.md`
