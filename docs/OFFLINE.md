# Offline & PWA — cara menguji

## Cara kerjanya

- **Service worker** (`resources/js/sw.js`, dibangun oleh vite-plugin-pwa mode
  `injectManifest`) dikeluarkan ke `public/build/sw.js` dan disajikan di `/sw.js`
  lewat route Laravel supaya scope-nya `/`.
  - Aset build (JS, CSS, font) di-precache.
  - Gambar exercise (`/exercise-images/**`) memakai CacheFirst (maks 2.500 file, 120 hari).
  - `/api/**` memakai NetworkFirst (timeout 5 dtk).
  - Navigasi halaman memakai NetworkFirst. Saat offline, `/session?id=…` dilayani
    dari shell `/session` yang sudah di-cache (state diambil dari IndexedDB).
    Halaman lain jatuh ke `/offline`.
- **Warm cache** (`resources/js/lib/pwa.js`): saat online dan login,
  `/session`, `/offline`, `/training`, dan katalog `/api/exercises?all=1`
  di-cache maksimal sekali per 6 jam per user. Picker gerakan memfilter katalog ini saat offline.
  Saat tidak ada user login (halaman login setelah logout), cache `pages` dan `api` dihapus.
- **IndexedDB (Dexie)**, database `angkat`:
  - `sessions`: state lengkap sesi berjalan, disimpan setiap ada perubahan.
  - `outbox`: satu entri per `client_uuid` (hanya penulisan terakhir yang penting).
    Dikirim ke `PUT /workouts/{uuid}/sync` (idempotent) atau `DELETE /workouts/{uuid}`.
    Kalau server menolak (4xx), entri tidak dihapus: ditandai `failed` dan muncul toast.
    Sesi yang sudah selesai baru dihapus dari `sessions` setelah server mengonfirmasi.
- **Retry**: event `online`, saat tab kembali terlihat, dan setiap 30 detik
  selama outbox tidak kosong. Indikator di atas layar menunjukkan offline atau
  jumlah antrian.
- Mulai workout saat offline: `POST /workouts` gagal, jadi sesi dibangun dari
  template routine yang tertanam di halaman, lalu di-sync belakangan.

Service worker hanya didaftarkan pada build produksi (`npm run build`), bukan
saat `npm run dev` / `composer dev` (ada file `public/hot`).

## Langkah uji manual (Chrome DevTools)

1. Hentikan dev server Vite, jalankan `npm run build`, lalu `php artisan serve`.
2. Login dan buka tab **Latihan**. Di DevTools → Application → Service Workers,
   pastikan `/sw.js` berstatus *activated*. Di Cache Storage harus ada
   `pages`, `api`, `images`, dan precache workbox.
3. Buka tab **Gerakan** sekali, supaya gambar ikut ter-cache.
4. DevTools → Network → set **Offline**.
5. Di **Latihan**, ketuk **MULAI** pada salah satu hari plan. Sesi harus terbuka
   (dibangun lokal) dan bar kuning "Offline" muncul.
6. Catat beberapa set. Cek Application → IndexedDB → `angkat` → `outbox`:
   ada 1 entri untuk uuid sesi.
7. Muat ulang halaman (masih offline): sesi tetap utuh dari IndexedDB.
8. Ketuk **SELESAI** → **SELESAI**. Ringkasan offline tampil.
9. Set Network kembali ke **No throttling**. Dalam beberapa detik `outbox`
   kosong, dan workout muncul di **Laporan** beserta rekor barunya.
10. Ulangi langkah 8–9 dengan payload sama (DevTools → Replay XHR pada request
    sync): tidak ada workout duplikat.

## Install banner

Muncul sekali (bisa ditutup, disimpan di `localStorage`
`angkat:install-dismissed`). Di Chrome/Android memakai `beforeinstallprompt`.
Di iOS Safari menampilkan petunjuk "Bagikan → Tambah ke Layar Utama".

## Catatan pengujian otomatis

`Network.emulateNetworkConditions` di Chrome DevTools Protocol hanya berlaku
untuk halaman, tidak untuk fetch milik service worker. Untuk menguji offline
sungguhan secara otomatis, matikan servernya. Skenario itu sudah diuji: Training dari cache,
halaman yang belum pernah dibuka → `/offline`, mulai sesi baru, reload saat
server mati, selesai, lalu sync otomatis begitu server hidup lagi.
