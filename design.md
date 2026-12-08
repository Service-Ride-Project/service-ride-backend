# Design System — Service Ride Landing Page

Dokumen ini merangkum arah visual, token, komponen, dan aturan implementasi landing page Service Ride.
Landing page dibangun dengan **Blade + Tailwind CSS v4** dan font **Poppins** dari Google Fonts.

---

## 1. Identitas & Konsep

Service Ride adalah super app yang menghubungkan bengkel dan pelanggan melalui:

- Booking servis online
- Penjemputan kendaraan (pickup) atau datang langsung ke bengkel
- Manajemen gudang dengan status stok
- Marketplace suku cadang (online dan offline)

Landing page dibagi menjadi dua audiens:

| Halaman | Audiens | Fokus pesan |
| --- | --- | --- |
| `/` | Pengguna | Kemudahan booking, pickup, harga transparan, marketplace |
| `/mitra` | Pemilik bengkel | Efisiensi operasional, manajemen gudang, multi-role, daftar gratis |

Referensi gaya: [gojek.com](https://www.gojek.com/id-id/) — headline besar, banyak white space,
kartu rounded, section bergaris tipis, navigasi minimalis. Identitas warna tetap milik Service Ride.

### Prinsip desain

1. **Jelas dulu, dekorasi kemudian** — setiap section punya satu pesan utama.
2. **Banyak ruang napas** — spacing lebar, batas section jelas lewat warna latar tipis.
3. **Merah sebagai aksen, bukan latar penuh** — gunakan gradien merah hanya untuk CTA dan hero visual.
4. **Kepercayaan lewat detail** — status stok, estimasi, kwitansi, dan role ditampilkan apa adanya tanpa angka palsu.
5. **Mobile-first** — satu kolom di layar kecil, grid 2–4 kolom di layar lebar.

---

## 2. Palet Warna

Warna utama didefinisikan di `resources/css/app.css` melalui `@theme`.

| Token | Hex | Pemakaian |
| --- | --- | --- |
| `brand-50` | `#FFF1F1` | Latar lembut, badge, hover |
| `brand-100` | `#FFE1E2` | Border aksen, blob dekoratif |
| `brand-200` | `#FFC7C9` | Border kartu aktif |
| `brand-300` | `#FFA1A4` | Ikon di latar gelap |
| `brand-400` | `#FF5A5F` | Aksen di latar gelap |
| `brand-500` | `#F8262B` | **Primary** — tombol utama, aksen, progress bar |
| `brand-600` | `#DE1B20` | Hover tombol primary |
| `brand-700` | `#AF1422` | **Secondary** — teks aksen, gradien |
| `brand-800` | `#8E111C` | Gradien dalam |
| `brand-900` | `#760F18` | Gradien dalam |
| `brand-950` | `#41060B` | Bayangan / depth |

### Warna netral

| Token | Hex | Pemakaian |
| --- | --- | --- |
| `ink` | `#101114` | Teks utama, section gelap, tombol dark |
| `ink-soft` | `#4B4F57` | Teks sekunder / paragraf |
| `line` | `#E7E8EA` | Border, divider |
| `surface` | `#FFFFFF` | Latar utama |
| `surface-alt` | `#F7F7F8` | Latar section bergantian |

### Aturan aksesibilitas warna

- Putih di atas `brand-500` (`#F8262B`) aman untuk teks besar dan tombol, tetapi untuk teks kecil
  gunakan `brand-700` (`#AF1422`) agar kontras lebih tinggi.
- Jangan menaruh teks `ink-soft` di atas `brand-50` tanpa pengecekan; gunakan `ink` untuk teks penting.
- Status stok memakai warna semantik: `emerald` (tersedia), `amber` (ditahan), `zinc`/`white/60` (terjual).

---

## 3. Tipografi

- Font utama: **Poppins** (Google Fonts, weight 100–900).
- Dimuat melalui `<link>` Google Fonts di `resources/views/layouts/app.blade.php`
  dengan `preconnect` ke `fonts.googleapis.com` dan `fonts.gstatic.com`.
- Variabel Tailwind: `--font-sans: 'Poppins', ...`.

| Kelas | Ukuran | Pemakaian |
| --- | --- | --- |
| `.heading-xl` | 36 → 60px, `font-extrabold`, tracking rapat | Headline hero |
| `.heading-lg` | 30 → 44px, `font-bold` | Judul section |
| `.heading-md` | 18 → 20px, `font-semibold` | Judul kartu |
| `.lead` | 16 → 18px, `text-ink-soft` | Paragraf pengantar |
| `text-sm` | 14px | Isi kartu, FAQ |
| `.eyebrow` | 11px uppercase, tracking lebar | Label kecil di atas judul |

Aturan:

- Maksimal satu `<h1>` per halaman.
- Panjang baris paragraf dibatasi `max-w-xl` / `max-w-2xl` agar nyaman dibaca.
- Hindari teks rata tengah untuk paragraf panjang; rata tengah hanya untuk judul section.

---

## 4. Spacing, Radius, dan Bayangan

| Elemen | Nilai |
| --- | --- |
| Section padding | `.section` → `py-16` / `py-20` / `py-28` |
| Container | `.container-page` → `max-w-7xl` + padding responsif |
| Radius kartu | `rounded-3xl` (24px) |
| Radius panel besar | `rounded-[2.5rem]` (40px) |
| Radius tombol | `rounded-full` (pill) |
| Shadow tombol primary | `shadow-sm` (netral, tanpa warna merah) |
| Shadow kartu hover | `0 18px 40px -30px rgba(16,17,20,0.4)` |

Prinsip bayangan: gunakan bayangan netral/abu tipis untuk memberi kedalaman. Hindari glow atau
drop-shadow merah yang tebal — warna merah dipakai sebagai aksen field, bukan efek bayangan.

Jarak antar-elemen mengikuti skala Tailwind (`gap-3`, `gap-4`, `mt-5`, `mt-10`, `mt-12`) dan dijaga konsisten.

---

## 5. Komponen

Semua komponen berada di `resources/views/components/`.

### Struktur folder

```
resources/views/
├── layouts/app.blade.php          # head, meta, font, vite, navbar, footer
├── home.blade.php                 # landing pengguna (/)
├── mitra.blade.php                # landing mitra (/mitra)
└── components/
    ├── icon.blade.php             # ikon Solar via kelas Iconify
    └── landing/
        ├── navbar.blade.php       # varian user & mitra
        ├── footer.blade.php
        ├── section-heading.blade.php
        ├── app-badges.blade.php   # badge App Store & Play Store
        ├── feature-card.blade.php
        ├── step-card.blade.php
        ├── role-card.blade.php
        └── faq-item.blade.php
```

### Navbar

- Sticky, tinggi 64px (mobile) / 80px (desktop), latar putih semi-transparan + `backdrop-blur`.
- Varian `variant="user"` menampilkan link ke `/mitra` dan tombol **Unduh Aplikasi**.
- Varian `variant="mitra"` menampilkan tombol **Masuk** dan **Daftar Gratis**.
- Menu mobile memakai panel yang di-toggle JavaScript (`data-menu-toggle`, `data-menu-panel`).

### Tombol

| Kelas | Gaya | Pemakaian |
| --- | --- | --- |
| `.btn-primary` | Merah, teks putih, pill | Aksi utama |
| `.btn-dark` | Hitam, teks putih, pill | Aksi sekunder di latar terang |
| `.btn-outline` | Putih, border tipis | Aksi alternatif |
| `.btn-ghost` | Teks + ikon | Tautan navigasi ringan |

Semua tombol punya `focus-visible` ring dan transisi `duration-300`. Efek hover mengangkat tombol
`-translate-y-0.5`.

### Kartu

- Dasar: `.card` — putih, border `line`, radius `rounded-3xl`.
- Hover: `.card-hover` — naik 4px, border `brand-200`, shadow netral tipis.
- Ikon kartu berada di kotak `size-12` dengan latar tonal (`brand`, `ink`, `amber`, `sky`).

### Ikon

- Sumber ikon: **Solar (linear)** melalui `@iconify-json/solar` + plugin `@iconify/tailwind4`.
- Plugin didaftarkan di `resources/css/app.css` dengan `@plugin "@iconify/tailwind4";`.
- Komponen `resources/views/components/icon.blade.php` memetakan nama logis (`calendar`, `truck`,
  `check`, ...) ke kelas literal `icon-[solar--...-linear]` agar terdeteksi Tailwind saat build.
- Ikon dirender sebagai mask sehingga mengikuti `currentColor`; ukuran diatur lewat `size-*`.
- Jangan mencampur ikon dari set lain atau SVG manual baru — tambahkan mapping baru di komponen ikon.

### FAQ

- Memakai elemen native `<details>` / `<summary>`, tanpa JavaScript.
- Chevron berputar saat terbuka (`group-open:rotate-180`).
- Latar berubah ke `brand-50/40` saat terbuka.

### Badge toko aplikasi

- `.app-badges` menampilkan dua tombol hitam (App Store & Play Store) dengan logo toko inline.
- Teks dua baris: label kecil "Unduh di" dan nama toko.
- `href="#"` karena URL final belum tersedia.

---

## 6. Struktur Halaman

### `/` — Landing pengguna

1. Hero: headline, subcopy, badge unduh aplikasi, trust bullet, dan panel status booking berisi maskot.
   Panel memakai kartu putih + area maskot `brand-50`; status booking diletakkan di dalam kartu
   (tanpa elemen absolute yang keluar batas) supaya tidak terpotong di layar kecil.
2. Layanan (`#layanan`): 4 kartu — booking, pickup, suku cadang, estimasi.
3. Skala: 4 kartu angka kapabilitas (1 aplikasi, 2 opsi servis, 5 role, 4 status stok).
4. Cara kerja (`#cara-kerja`): 4 langkah.
5. Marketplace (`#marketplace`): section gelap + mock katalog status stok.
6. Banner mitra: ringkasan keunggulan + tautan ke `/mitra`.
7. CTA unduh aplikasi: panel gradien merah + maskot + badge toko.
8. FAQ (`#faq`): 6 pertanyaan.

### `/mitra` — Landing mitra

1. Hero: value proposition, CTA **Daftar Gratis** & **Masuk**, catatan status Pending.
2. Keunggulan (`#keunggulan`): 6 kartu.
3. Role (`#role`): 5 kartu — Owner, Operation, Mekanik, Gudang, Driver.
4. Cara daftar (`#cara-daftar`): 4 langkah + catatan verifikasi.
5. FAQ mitra (`#faq`): 6 pertanyaan.
6. CTA penutup: panel gradien + dua tombol.

### Footer

- Latar `surface-alt`, border atas.
- Wordmark, deskripsi singkat, tombol unduh, tiga kolom tautan (Layanan, Mitra, Bantuan).
- Bar bawah: logo **Rvintech** + `© {tahun} Service Ride. Dikembangkan oleh Rvintech.`

---

## 7. Efek Scroll & Interaksi

Diimplementasikan di `resources/js/app.js` (vanilla JS, tanpa library tambahan).

1. **Scroll reveal** — elemen `[data-reveal]` muncul dengan fade + geser 28px saat masuk viewport
   (IntersectionObserver, threshold 0.12). Delay bertingkat memakai CSS variable `--reveal-delay`.
2. **Progress bar** — garis tipis `brand-500` di atas halaman, `scaleX` mengikuti progres scroll.
3. **Header state** — shadow muncul setelah scroll 12px.
4. **Header state** — shadow netral muncul setelah scroll 12px.
5. **Mobile menu** — toggle ikon menu/close + `aria-expanded`.
6. **Reduced motion** — semua efek dimatikan bila `prefers-reduced-motion: reduce`.

Penting: reveal hanya aktif jika `<html>` memiliki class `js` (ditambahkan inline di `<head>`),
sehingga konten tetap terlihat saat JavaScript gagal dimuat.

---

## 8. Aset

| File | Ukuran | Pemakaian |
| --- | --- | --- |
| `favicon.png` | 512×512 | Favicon utama |
| `favicon-32.png` | 32×32 | Favicon tab browser |
| `apple-touch-icon.png` | 180×180 | Ikon iOS |
| `mascot-720.webp` | 720×720 | Hero halaman pengguna (format utama) |
| `mascot-720.png` | 720×720 | Fallback hero pengguna, OG image, CTA mitra |
| `mascot-search-800.webp` / `.png` | 800×800 | Maskot kaca pembesar di section Marketplace |
| `mascot-point-800.webp` / `.png` | 800×800 | Maskot menunjuk di banner mitra (home) dan hero mitra |
| `wordmark-800.webp` / `.png` | 800px lebar | Logo navbar & footer |
| `rvintech-900.webp` / `.png` | 900px lebar | Kredit footer |

Aturan pemakaian maskot: **tidak ada aset maskot yang dipakai dua kali dalam satu halaman**.

- Halaman `/`: hero memakai maskot orisinal, marketplace memakai maskot kaca pembesar,
  banner mitra memakai maskot menunjuk, dan panel download memakai mockup aplikasi (tanpa maskot).
- Halaman `/mitra`: hero memakai maskot menunjuk, CTA penutup memakai maskot orisinal.

Sumber file maskot baru di `public/` (`maskot_centang.png` berisi pose kaca pembesar,
`maskot_kacapembesar.png` berisi pose menunjuk). Versi terkompresi diberi nama sesuai isinya.

Aset asli disimpan di luar folder proyek (temp) sebelum dikompresi. Kompresi dilakukan dengan
`sips` (resize PNG) dan `cwebp` (konversi WebP), tanpa menambah dependency aplikasi.

---

## 9. CTA & Tautan

- **Semua CTA memakai `href="#"`** dan diberi atribut `data-cta` untuk memudahkan pengaitan manual:
  - `data-cta="download-app"`, `download-ios`, `download-android`
  - `data-cta="mitra-login"`
  - `data-cta="mitra-register"`
- Tautan navigasi antar-halaman (`/mitra`, beranda) tetap memakai route Laravel.
- Tautan anchor memakai `scroll-mt-24` agar tidak tertutup navbar sticky.

---

## 10. Aksesibilitas & SEO

- Skip link "Lewati ke konten".
- `aria-label` pada navigasi utama, `aria-expanded` pada menu mobile.
- `alt` deskriptif pada maskot dan wordmark.
- Fokus terlihat pada semua tombol dan tautan.
- Meta `description`, Open Graph, `theme-color`, dan favicon di layout.
- Satu `<h1>` per halaman, heading berurutan.
- Konten tetap terbaca tanpa JavaScript.

---

## 11. Cara Menjalankan

```bash
composer dev     # server Laravel + Vite dev + queue
```

Buka:

- `http://localhost:8000/` — landing pengguna
- `http://localhost:8000/mitra` — landing mitra

Build produksi:

```bash
npm run build
```
