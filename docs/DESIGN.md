# Angkat — Kontrak desain "Iron & Ember"

Angkat terasa seperti papan skor di gym: besi grafit, kertas kapur, dan satu
warna **bara** (oranye kerah barbel) untuk aksi. Angka besar condensed-italic.
Setiap layar punya **satu blok utama** (bara atau gelap) yang membawa hal
terpenting saat itu, lalu kartu bento untuk konteks.

## Ditolak

Lime/neon, gradient ungu/biru, panel kaca, emoji sebagai ikon, ikon/font pihak
ketiga yang tidak di-self-host, dekorasi yang tidak membawa data (kecuali motif
plate di blok utama), lebih dari satu tombol bara per layar, teks yang
dipotong "…" (nama selalu boleh turun baris).

## Token

| Token | Terang | Gelap | Dipakai untuk |
|---|---|---|---|
| surface | #F4F1EC | #0E0E0F | latar halaman |
| card | #FFFFFF | #161618 | kartu, daftar, sheet |
| field | #E9E6E0 | #202023 | input, segmen, chip |
| line | #E0DCD4 | #2B2B2F | garis pemisah |
| ink / muted | #0E0E0F / #66635D | #F5F2EC / #8F8C87 | teks |
| ember | #FF5A1F | #FF5A1F | aksi utama, progres, set selesai (teks di atasnya: ink, 6,2:1) |
| accent | #C43D0A | #FF5A1F | ember sebagai teks/garis yang terbaca |
| gold | #8A6100 | #F2B705 | rekor (PR), set pemanasan |
| danger | #D12E2E | #FF6B6B | hapus |
| night | #0E0E0F | #0E0E0F (#19191C di mode gelap) | blok yang selalu gelap |

Semua pasangan teks lolos WCAG AA (≥ 4,5:1); diverifikasi dengan axe-core.

## Responsif

| Lebar | Navigasi | Konten |
|---|---|---|
| < 768 px (HP) | tab bar kapsul + tombol Mulai | 1 kolom (`page` maks 480 px, tepi 20 px), tanpa scroll horizontal |
| 768–1023 px (tablet) | tab bar kapsul | `page` maks 768 px; grid 2–3 kolom (program, gerakan, bento 4 kolom) |
| ≥ 1024 px (desktop) | sidebar kiri 16 rem (logo, Mulai, menu, profil) | `page` maks 1152 px; 2 kolom per halaman (Beranda, Progres, Profil, detail routine/gerakan, ringkasan), gerakan 4–5 kolom, login layar terbelah |

- Layar fokus (onboarding, sesi, builder) memakai `focus-col` (480 → 672 px).
- Bar tetap (CTA) memakai `page-bar` agar sejajar kolom dan tidak tertutup sidebar.
- Judul & angka besar memakai ukuran cair `text-mega`, `text-d1`, `text-d2`,
  `text-stepper` (`clamp()`); `display` memecah kata panjang; nama tidak pernah
  dipotong "…".
- Tidak ada scroll horizontal: daftar & chip turun baris; < 360 px kartu program dan
  tabel set sesi memakai versi ringkas.
- Kartu punya garis tepi halus (`inset-ring`) agar batasnya terlihat di mode gelap.
- Diuji otomatis di 280, 320, 360, 375, 430, 768, 1024, 1280, 1440 px: tidak ada
  elemen keluar layar, kartu tidak menempel tepi (< 12 px), teks tidak terpotong; axe bersih.

## Tipografi

- **Big Shoulders Display** (700–900, variable): `display` (judul, angka hero,
  tombol; uppercase, tegak) dan `num` (angka tabel/statistik). Huruf condensed
  bergaya papan stadion/seragam atletik.
- **Archivo** (400–700, variable): teks dan `kicker` (label kecil uppercase,
  tetap terbaca di 11–13 px).
- Self-host lewat `laravel-vite-plugin/fonts`: 2 file variable ≈ 69 kB, di-cache SW.

## Bahasa

- Bahasa sumber & default: **Inggris**. Indonesia opsional (`lang/id.json`).
- Navigasi: Home · Plans · [Start] · Library · Stats; Profile lewat avatar.
- Angka mengikuti locale: `1,020.5 kg` (en) / `1.020,5 kg` (id).

## Bentuk & gerak

- Radius: kartu 26 · blok hero 30–40 · sheet 32 · tombol & chip pill penuh.
- Tombol utama h-14 pill, teks display; `btn-ember` satu per layar.
- Motif **plate** (cincin beban dari logo) samar di pojok blok hero.
- Gerak: konten naik bertahap (`.rise`), sheet 420 ms, centang set `pop`
  (spring), trofi bergoyang saat rekor, logo "memasang plate" saat plan
  disusun, titik bara berdenyut untuk sesi berjalan. Mati di
  `prefers-reduced-motion`.

## Logo & ikon

- **Logo**: lowercase "a" dari piringan beban (dengan lubang tengah) + batang,
  miring ke depan, bara di atas hitam. `<x-logo>`, `public/favicon.svg`,
  `public/icons/*` dari geometri yang sama (grid 48).
- **Ikon**: set sendiri di `<x-icon>` (grid 24, garis 1,8, ujung bulat),
  `:duo="true"` untuk isian lembut pada state aktif.

## Navigasi & alur

- **Tab bar**: kapsul gelap mengambang. Home · Plans · **[Start]** ·
  Library · Stats. Tombol bara di tengah membuka sheet Mulai (lanjutkan sesi,
  semua program, latihan bebas) dari halaman mana pun.
- **Profil** lewat avatar di kanan atas setiap tab.
- **Beranda**: hero bara "workout berikutnya" (atau kartu gelap sesi berjalan)
  → bento (minggu ini, streak, rekor, volume + sparkline) → carousel program.
- **Program**: segmen Plan / Custom dalam satu tab.
- **Onboarding 11 langkah**: tujuan → pengalaman → tentang kamu → tubuh →
  target → fokus → peralatan → jadwal → kekuatan → kendala & motivasi →
  ringkasan.
- **Sesi**: timer papan skor di header, tombol "Catat set" menampilkan set
  berikutnya, timer istirahat layar penuh dengan cincin bara.
