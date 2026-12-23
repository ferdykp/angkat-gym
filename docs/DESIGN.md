# Angkat — Kontrak desain

Angkat adalah alat ukur latihan, bukan brosur. Yang menonjol adalah **angka**
(beban, repetisi, waktu) dan **satu aksi utama per layar**. Semua dekorasi yang
tidak membantu keputusan di gym dibuang.

## Ditolak

Gradient biru–ungu, mesh/blur latar, panel kaca, glow/bayangan berlapis,
teks kapital semua di tombol, label "eyebrow" berhuruf renggang, kartu bento
berukuran sama, emoji sebagai ikon, animasi hiasan (lambaian, stagger).

## Token

| Token | Terang | Gelap | Dipakai untuk |
|---|---|---|---|
| surface | #F2F2F7 | #0E0F12 | latar halaman |
| card | #FFFFFF | #18191D | kartu, daftar, sheet |
| field | #E9EAEF | #232429 | input, segmen, chip |
| line | #E3E4EA | #2A2C32 | garis rambut pemisah |
| ink / muted | #14161C / #62666F | #F2F3F5 / #8E929C | teks |
| primary | #3B4BD8 | #6E7BF2 | aksi & pilihan |
| done | #38853B | #38853B | set selesai (brand #3E8E41, digelapkan agar teks putih 4,5:1) |
| warn | #C27A0E | #E0A030 | rekor, peringatan |
| danger | #D93B3B | #EF5B5B | hapus |

Warna hanya fungsional: biru = bisa ditekan/terpilih, hijau = selesai,
kuning = rekor. Tanpa bayangan; kedalaman dari beda latar + garis 1 px.

## Logo & ikon

- **Logo**: huruf "A" yang palang tengahnya barbel berisi pelat (angkat =
  mengangkat beban). Komponen `<x-logo>`, favicon `public/favicon.svg`, ikon PWA
  di `public/icons/` dirender dari geometri yang sama (grid 48).
- **Ikon**: set buatan sendiri di `<x-icon>` (grid 24, garis 1,8, ujung bulat).
  Tanpa emoji dan tanpa pustaka ikon pihak ketiga. `:duo="true"` menambah isian
  lembut 20 % untuk state aktif: tab aktif, empty state, rekor.
- Ikon di baris pengaturan & judul seksi berwarna `muted`; warna hanya untuk
  status (rekor kuning, selesai hijau, aksi biru).
- Gerak ikon: trofi bergoyang saat rekor, logo "mengangkat" saat plan disusun,
  titik hijau berdenyut untuk sesi berjalan. Semua mati di `prefers-reduced-motion`.

## Skala

- Radius: 6 (badge) · 12 (tombol, input, chip) · 16 (kartu, daftar) · 20 (sheet).
- Spasi: kelipatan 4 px; gutter halaman 16 px; jarak antar-seksi 24 px.
- Tipe (Outfit): judul halaman 28/34 semibold · judul seksi 13 medium muted
  (huruf biasa) · isi 15–16 · angka tampilan tabular semibold.
- Target sentuh minimal 44 px; tombol utama 48 px.

## Pola

- **Daftar berkelompok** (`list-group` + `list-row`): pengaturan, plan, riwayat.
- **Satu aksi utama**: tombol biru penuh hanya satu per layar; sisanya
  `btn-secondary` atau teks.
- **Segmen** untuk pilihan 2–4 opsi; chip hanya untuk multi-pilih.
- **Tab bar** solid menempel di bawah, garis atas 1 px, item aktif biru.
- **State**: setiap daftar punya kosong, memuat (skeleton), dan gagal.
- Gerak: fade 150 ms antar halaman, sheet naik 300 ms, centang set "pop".
  Hormati `prefers-reduced-motion`.

## Alur

- **Onboarding 11 langkah** (dulu 17): tujuan → pengalaman → tentang kamu
  (jenis kelamin + tahun lahir) → tubuh (tinggi + berat + BMI langsung) →
  target berat → fokus → peralatan → jadwal (hari + durasi; jumlah hari = hari
  yang dipilih) → kekuatan → kendala & motivasi → ringkasan.
- **Latihan**: satu blok "Hari ini" (sesi berjalan, atau workout berikutnya
  dengan daftar gerakannya) → minggu ini → daftar plan.
- **Sesi**: tabel set; satu tombol "Catat set berikutnya"; timer istirahat di
  sheet bawah.
