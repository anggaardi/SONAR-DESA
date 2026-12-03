# DESIGN

Design system Sonar Desa. Dasar: INA Digital Design System (IDDS), mode terang, tema `inagov`.
Pola alur dipinjam dari GOV.UK, MYDS (Malaysia), dan SGDS (Singapura). Pola tata letak dashboard
mengacu pada dashboard modern yang rapi (kartu KPI, kartu grafik, kartu daftar dalam grid teratur). Keputusan: D-006.

Urutan sumber kebenaran untuk tampilan:

| # | Sumber | Isi |
| :-: | :--- | :--- |
| 1 | `docs/DECISIONS.md` | Keputusan terbaru menang |
| 2 | `resources/css/app.css` (`@theme`) | Token yang benar-benar berlaku di kode |
| 3 | `resources/js/components/ui/*` | Cara token dipakai (varian resmi) |
| 4 | File ini | Aturan dan alasan |
| 5 | PRD Sonar Desa 6.1, PRD Fitur Inti 4.3 / 7.2 | Aturan UI produk |

Kalau ada konflik antara file ini dan kode, ikuti kode, lalu perbaiki salah satunya dan catat di DECISIONS.md.

## 1. Tema dan suasana

"Papan informasi publik yang humanis dan tepercaya": tenang, terang, ramah warga (*human-friendly*), dan berwibawa. Warga desa harus merasa sedang membaca dokumen publik yang transparan dan mengayomi; desa dan BPD merasa memakai alat kerja modern yang efisien.

- Kanvas putih/subtle bersih, hampir semua elemen netral. Warna hanya muncul untuk aksi utama dan status semantik.
- Satu warna brand (biru IDDS `#196bcd`) untuk aksi utama dan navigasi.
- **Spot Ilustrasi Humanis (IDDS)**: Mengadopsi prinsip pustaka ilustrasi resmi INA Digital Design System: gaya *flat line-art* membulat (*rounded corners*) dengan bentuk geometris ramah Indonesia dan warna semantik token (`primary-subtle`, `stroke-strong`, `surface-subtle`). Ilustrasi hadir pada titik sentuh bermakna (*purposeful*): Empty State, panduan Cek Spek, dan konfirmasi keamanan data warga.
- **Bukan hiasan acak**: Tetap dilarang menggunakan ilustrasi 3D generic, gradien neon/glow mengambang, glassmorphism, atau ornamen tanpa tujuan (prinsip antislop IDDS).

### 1.1 Tujuh prinsip kerapian (wajib dibaca AI agent)

Hasil akhir harus terasa rapi, lega, dan langsung dipahami dalam 5 detik. Tujuh prinsip ini menentukan itu:

1. **Satu grid, satu ritme.** Semua kartu sejajar pada grid 12 kolom. Tinggi kartu dalam satu baris sama (`items-stretch`). Jarak antar kartu selalu `gap-6` di desktop, `gap-4` di HP. Tidak ada kartu yang "melayang" di luar grid.
2. **Satu kartu, satu tujuan.** Setiap kartu menjawab satu pertanyaan ("Berapa total anggaran?", "Proyek mana yang perlu ditinjau?"). Judul kartu menyebut jawabannya, bukan istilah teknis.
3. **Hierarki tiga tingkat.** Angka/hasil utama paling besar, label di atasnya kecil dan abu, keterangan pembanding paling kecil. Mata harus tahu urutan baca tanpa membaca isinya.
4. **Banyak ruang kosong, sedikit warna.** Latar halaman `surface-subtle`, kartu `surface` putih dengan border `stroke`. Warna hanya untuk status dan satu aksi utama. Isi kartu diberi padding lega (`p-6`).
5. **Setiap elemen menjelaskan dirinya.** Judul halaman diikuti satu kalimat fungsi, setiap kartu punya judul, setiap angka punya label dan satuan, setiap ikon punya teks. Pengguna tidak boleh menebak (lihat bagian 9).
6. **Pendek, satu keputusan per langkah.** Halaman tidak boleh panjang karena pengulangan. Daftar panjang dipecah per halaman (paginasi), detail dibuka satu per satu, tombol tidak ditumpuk, teks tidak terpotong (lihat bagian 8.8 sampai 8.11).
7. **Luwes, bukan kaku.** Kurangi bingkai tebal dan ukuran berlebihan, beri ikon kecil, gerak halus, dan umpan balik di setiap aksi. Jangan memakai kontrol bawaan browser yang mentah (lihat bagian 8.12 sampai 8.17).

## 2. Warna

Semua kelas di bawah tersedia sebagai `bg-*`, `text-*`, `border-*`. Nilai dari IDDS, dicek kontrasnya
(WCAG 2.1 AA: teks 4,5:1, elemen non-teks 3:1).

### Netral

| Token | Hex | IDDS | Peran | Kontras |
| :--- | :--- | :--- | :--- | :--- |
| `surface` | `#ffffff` | background-primary | Kartu, input, panel sidebar | - |
| `surface-subtle` | `#f8f8f7` | background-secondary | **Latar halaman aplikasi (canvas di belakang kartu)**, header tabel, blok sekunder | - |
| `surface-muted` | `#f2f2f2` | background-tertiary | Hover baris, latar nonaktif, track progress bar | - |
| `content` | `#1f1f1f` | content-primary | Teks utama, ikon | 16,5:1 |
| `content-secondary` | `#525252` | content-secondary | Teks pendukung, label kolom, label KPI | 7,8:1 |
| `content-tertiary` | `#737373` | neutral-500 | Metadata, helper text | 4,7:1 |
| `content-inverse` | `#ffffff` | - | Teks di atas `primary` / solid | - |
| `stroke` | `#e5e5e5` | stroke-primary | Divider, border kartu, garis tabel, grid grafik | - |
| `stroke-strong` | `#737373` | neutral-500 | Border input, checkbox | 4,7:1 |

`content-tertiary` sengaja tidak memakai `#a3a3a3` (IDDS content-tertiary) karena hanya 2,5:1.

**Aturan canvas:** layar desa/BPD (`AppLayout`) memakai `bg-surface-subtle` untuk latar halaman, kartu `bg-surface`. Layar warga (`PublicLayout`) memakai `bg-surface`.

### Brand

| Token | Hex | Peran | Kontras |
| :--- | :--- | :--- | :--- |
| `primary` | `#196bcd` | Tombol utama, tautan, outline fokus, navigasi aktif, tab aktif, seri utama grafik | 5,2:1 di putih |
| `primary-hover` | `#1557a8` | Hover/pressed tombol utama | 7,1:1 |
| `primary-subtle` | `#ecf3fe` | Latar item navigasi aktif, baris terpilih, area seret berkas aktif | - |

### Status

Pola tetap: **teks gelap di atas latar lembut + border**, ditambah ikon. Varian `*-solid` hanya untuk
titik indikator kecil, garis progres, atau ikon; tidak pernah untuk latar teks.

| Arti | Teks | Latar | Border | Solid | Kontras teks |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `positive` | `#1b561a` | `#edfded` | `#a6f0a5` | `#288034` | 8,3:1 |
| `negative` | `#a40f0a` | `#fdeded` | `#ffa0a0` | `#d50b0b` | 7,0:1 |
| `warning` | `#553b06` | `#fff9eb` | `#ffe58a` | `#ffcc14` | 9,9:1 |
| `info` | `#002a69` | `#ecf3fe` | `#84b4fb` | `#0049b8` | 12,3:1 |
| `demo` | `#3b1fc6` | `#e2ddfd` | - | - | 7,3:1 |

### Warna grafik

Grafik dibuat tenang: satu seri utama, satu seri pendamping netral. Tidak pelangi.

| Elemen | Token |
| :--- | :--- |
| Seri utama (batang, garis, donut terisi) | `primary` |
| Seri pendamping (sisa, pembanding, "belum") | `stroke` atau `surface-muted` |
| Grid dan garis sumbu | `stroke` (garis horizontal tipis, bagian 8.3) |
| Label sumbu | `content-secondary`, `text-xs` (satu-satunya pengecualian `text-xs` untuk metadata grafik) |
| Seri ketiga dan seterusnya (jika wajib) | `info-solid`, lalu `content-tertiary`. Maksimal 3 seri per grafik |
| Tooltip | `bg-content text-content-inverse rounded-lg shadow-sm px-3 py-2 text-sm` |

Status dalam grafik mengikuti tabel status (positive/negative/warning), bukan warna bebas.

### Pemetaan ke istilah PRD

Satu arti = satu warna di seluruh aplikasi. Kunci kiri sama dengan `lib/labels.ts`.

| Kondisi | Warna | Sumber |
| :--- | :--- | :--- |
| `priceLabel.within_standard` "Sesuai" | positive | PRD Fitur 3.4 |
| `priceLabel.above_standard` "Di atas standar +X%" | negative | PRD Fitur 3.4 |
| `priceLabel.needs_check` "Perlu dicek" (baris kuning) | warning | PRD Fitur 3.4 |
| `priceLabel.no_reference` "Tanpa acuan" | netral (`surface-muted` + `content-secondary`) | PRD D8: tidak pernah hijau |
| `publicStatus.none` | tanpa lencana | PRD Fitur 4.3 |
| `publicStatus.in_review` "Dalam tinjauan BPD sejak ..." | warning | PRD Fitur 4.3 |
| `publicStatus.reviewed` "Ditinjau BPD: ..." | info | PRD Fitur 4.3 |
| Diterbitkan oleh BPD (jalur Musdes, F23) | info | Adendum 6.2 |
| `auditStatus.draft` / `reading` | netral | - |
| `auditStatus.needs_review` | warning | - |
| `auditStatus.ready` / `published` | positive | - |
| `auditStatus.read_failed` | negative | - |
| Status proyek "Terbit" | positive | Bagian 8.12 |
| Baris RAB sudah diperiksa pengguna | positive | Bagian 8.8 |
| Jarak Cek Spek <= 300 m / > 300 m | positive / warning | PRD Fitur 5.3 |
| Banner "Data demo - desa & angka fiktif" | demo | PRD Fitur 7.2 |
| Perubahan naik yang baik (chip delta) | positive | Bagian 8.1 |
| Perubahan yang perlu perhatian (chip delta) | negative | Bagian 8.1 |
| "Ada perubahan yang belum disimpan" (titik) | warning | Bagian 8.13 |

Merah `negative` berarti "perlu perhatian", bukan tuduhan. Teksnya tetap netral (D9).

## 3. Tipografi

- Font: **Inter** (sama dengan IDDS, MYDS, SGDS), self-hosted lewat `@fontsource-variable/inter`
  (`'Inter Variable'`). Fallback `system-ui`.
- Weight: 400 body, 500 label dan tombol, 600 heading, 700 hanya angka besar ringkasan (total RAB, angka KPI, nilai progres).
- Angka uang, volume, persen: `tabular-nums`, rata kanan di tabel.
- Skala memakai kelas default Tailwind, yang sama dengan skala IDDS (`--ina-font-*`):

| Kelas | Ukuran / line-height | Pakai |
| :--- | :--- | :--- |
| `text-xs` | 12 / 16 | Hanya metadata minor (build, waktu relatif, label sumbu grafik, chip jumlah tab). Bukan untuk info penting |
| `text-sm` | 14 / 20 | Label form, helper, sel tabel desktop, lencana, label KPI, subjudul kartu, nama tab |
| `text-base` | 16 / 24 | Body default, input, tombol, judul kartu dashboard |
| `text-lg` | 18 / 28 | Body layar warga yang penting (ringkasan proyek) |
| `text-xl` | 20 / 28 | Judul section kecil |
| `text-2xl` | 24 / 32 | H1 layar warga (HP), H1 halaman detail, H2 desktop, nilai progres |
| `text-3xl` | 30 / 36 | H1 halaman utama desktop, angka KPI |
| `text-4xl` | 36 / 40 | Angka ringkasan (total anggaran) |

### 3.1 Hierarki teks standar (pakai persis ini)

| Peran | Kelas |
| :--- | :--- |
| Judul halaman utama (H1) | `text-3xl font-semibold text-content` (desktop), `text-2xl` (HP) |
| Judul halaman detail (H1, punya tab) | `text-2xl font-semibold text-content` |
| Kalimat fungsi halaman | `text-base text-content-secondary`, satu kalimat, maksimal 2 baris |
| Judul kartu | `text-base font-semibold text-content` |
| Subjudul kartu (fungsi kartu) | `text-sm text-content-secondary` |
| Label KPI | `text-sm font-medium text-content-secondary` |
| Angka KPI | `text-3xl font-bold tabular-nums text-content` |
| Keterangan pembanding KPI | `text-sm text-content-tertiary` (bukan info kritis) |
| Label kolom tabel | `text-sm font-medium text-content-secondary` |
| Sel tabel | `text-sm text-content` |
| Metadata (waktu, ID) | `text-sm text-content-secondary`; `text-xs` hanya bila benar-benar minor |

- Satu H1 per halaman, menjelaskan isi halaman.
- Kapitalisasi: kalimat biasa untuk semua teks, termasuk tombol ("Cek Spek di lokasi"). Tanpa huruf kapital
  semua untuk label panjang.
- Placeholder tidak pernah menggantikan label.
- Teks panjang dipotong dengan `truncate` / `line-clamp-2` di daftar dan tabel, lengkapnya ada di halaman detail atau panel.
- Teks tidak boleh terpotong 1-2 kata per baris di kolom sempit. Bila kolom kurang dari 160 px, pindahkan isinya ke panel lebar atau baris kedua.

## 4. Spacing, layout, bentuk

- Spacing kelipatan 4 px, memakai skala Tailwind yang sama dengan IDDS `--ina-spacing-*`.
  Pilih dari: 1, 2, 3, 4, 6, 8, 12, 16 (4-64 px). Hindari nilai arbitrer (`p-[13px]`).
- Jarak antar elemen dalam grup `gap-2`-`gap-3`; antar grup `gap-4`-`gap-6`; antar section `gap-8`-`gap-12`.
- **Jarak antar kartu dalam grid dashboard: `gap-6` desktop, `gap-4` HP.** Padding dalam kartu `p-6` desktop, `p-4` HP.
- Breakpoint default Tailwind = IDDS (`sm` 640, `md` 768, `lg` 1024, `xl` 1280).
- Layar warga (`PublicLayout`): satu kolom, `max-w-md` (448 px), `px-4`. Dirancang dari 360 px.
- Layar desa/BPD (`AppLayout`): sidebar 256 px + konten `max-w-7xl`, `px-6`. Tetap bisa dibuka di HP.
- Radius (IDDS `--ina-radius-*`):

| Kelas | px | Pakai |
| :--- | :--- | :--- |
| `rounded-sm` | 4 | Checkbox, tag kecil |
| `rounded-md` | 6 | Tombol, input, select, pratinjau foto kecil |
| `rounded-lg` | 8 | Kartu, dialog, alert, tabel, foto galeri, area unggah |
| `rounded-full` | - | Lencana status, avatar, titik indikator, progress bar, thumb slider, chip jumlah |

  Tanpa `rounded-xl` ke atas.

## 5. Kedalaman

- Lapisan dibedakan oleh latar (`surface-subtle` -> `surface`) dan border `stroke`, bukan bayangan.
- `shadow-sm` hanya untuk elemen melayang: dropdown, toast, dialog, tooltip grafik. Kartu, tabel, dan bar aksi bawah tanpa shadow.
- Overlay dialog: `bg-content/50`.

## 6. Komponen

Dibuat sendiri di `components/ui` (A13). Daftar dan aturan pakai:

| Komponen | Aturan |
| :--- | :--- |
| `Button` | Varian `primary` (`bg-primary text-content-inverse`, hover `primary-hover`), `secondary` (`border-stroke-strong bg-surface text-content`), `ghost` (teks `primary`), `ghost-danger` (teks `negative`, tanpa kotak), `danger` (hanya konfirmasi hapus di `Dialog`). Tinggi 44 px (`h-11`) di layar warga, 40 px (`h-10`) di desktop, 36 px (`h-9`) tombol header halaman, 32 px (`h-8`) di baris tabel dan header kartu. `rounded-md`, `font-medium`, `whitespace-nowrap`. **Satu `primary` per layar** (PRD 6.1). Status loading: label tetap + spinner, tombol `disabled`. Tombol nonaktif: `bg-surface-muted text-content-tertiary` (bukan biru pucat). Aturan lengkap tombol: bagian 8.9. |
| `Badge` | `rounded-full border px-2.5 py-0.5 text-sm font-medium whitespace-nowrap`, warna dari tabel status. Selalu berisi teks; ikon boleh di depan. |
| `PriceLabel` | `Badge` khusus label harga. Selalu teks + warna + ikon (centang / panah atas / tanda tanya / garis). |
| `Alert` | Kotak `rounded-lg border` dengan latar `*-subtle`, ikon, judul `font-semibold`, isi `text-sm`. Untuk pesan status, kegagalan, dan info. Pesan selalu menyebut apa yang terjadi dan apa yang bisa dilakukan. |
| `Card` | `rounded-lg border border-stroke bg-surface p-4` (warga) / `p-6` (desktop). Tanpa shadow. Tanpa kartu di dalam kartu; pakai divider. Struktur dalam kartu dashboard: lihat `CardHeader` di bagian 8. |
| `SummaryList` | Pola GOV.UK summary list: daftar `dt`/`dd` dengan divider `stroke`. Untuk rincian proyek publik, layar cek isian sebelum kirim, dan selisih total RAB. |
| `Table` | Header `bg-surface-subtle text-sm font-medium text-content-secondary`, baris dipisah `border-stroke`, hover `surface-muted`. Angka rata kanan `tabular-nums`. Baris "Perlu dicek" diberi `bg-warning-subtle` + `PriceLabel`. Tinggi baris `h-12` (`h-16` bila ada baris kedua). Kolom terakhir: tombol aksi atau menu titik tiga (`aria-label="Aksi lainnya"`). Di HP tabel berubah jadi daftar kartu, tanpa scroll horizontal halaman. Daftar lebih dari 25 baris: paginasi atau `ReviewTable` (8.8). |
| `Input` / `Select` / `Textarea` | Label `text-sm font-medium` di atas, `h-11 rounded-md border-stroke-strong px-3`, fokus outline `primary`. Error: border `negative-solid` + pesan `text-sm text-negative` di bawah, terhubung lewat `aria-describedby`. |
| `Radio` / `Checkbox` | Target sentuh minimal 44 px; seluruh baris pilihan bisa diklik. Dipakai untuk Sesuai / Tidak / Tidak bisa ukur dan konfirmasi ("Saya sudah memeriksa..."). Konfirmasi memakai `Checkbox` biasa, bukan kotak bergaris tebal. |
| `Tabs` | Garis bawah aktif `primary`, chip jumlah di belakang nama, nama tab pendek. Detail di 8.12. |
| `ProgressSlider` | Nilai besar `text-2xl font-bold text-primary`, langkah cepat 0/25/50/75/100. Detail di 8.14. |
| `FileDropzone` | Pengganti input berkas bawaan browser, seret-dan-lepas, pratinjau grid. Detail di 8.15. |
| `PhotoGallery` | Grid foto `aspect-[4/3]`, lightbox, menu aksi. Detail di 8.16. |
| `Dialog` | `<dialog>` native, `rounded-lg shadow-sm`, judul + aksi di bawah, fokus terkunci. Wajib untuk setiap aksi yang tidak bisa dibatalkan. |
| `Stepper` | Untuk alur Cek Spek: "Langkah 2 dari 5" + judul langkah. Satu hal per layar (GOV.UK). |
| `EmptyState` | Komponen human-friendly dengan ilustrasi state resmi IDDS (figur IDDS Illustration Library, 4:3, `<img alt="">`): `search-empty`, `plang-empty`, `not-found`, `success-seal`. Aset di `components/ui/illustrations/`, dibuat lewat skill `idds-illustration`. Judul bersahabat, deskripsi membimbing, dan tombol aksi. **Wajib dipakai di setiap kartu/daftar/tabel yang bisa kosong** (bagian 9.3). |
| `DemoBanner` | Bar penuh `bg-demo-subtle text-demo` di atas semua layar demo, dengan "Ganti peran" dan "Mulai ulang demo". |

Ikon: SVG garis 1,5-2 px, `currentColor`, ukuran 16/20/24. Ikon selalu punya teks di sebelahnya atau
`aria-label`. Ikon tidak boleh hanya hiasan.

## 7. Kerangka layar aplikasi (AppLayout)

Semua layar desa/BPD memakai kerangka yang sama. Jangan membuat kerangka baru per halaman.

```txt
+----------------+--------------------------------------------------------------+
| Sidebar 256 px |  Topbar (h-16): pencarian | filter periode | notifikasi | aksi  |
| (surface)      +--------------------------------------------------------------+
|                |  PageHeader: H1 + kalimat fungsi        [aksi utama halaman] |
| Logo + nama    |--------------------------------------------------------------|
| Menu utama     |  Baris KPI: 4 kartu (grid-cols-4)                            |
| Menu bantu     |  Baris utama: kartu besar (8 kolom) + kartu samping (4 kol)  |
|                |  Baris daftar: 2-3 kartu daftar/tabel                        |
| Kartu profil   |  (latar halaman: surface-subtle, semua kartu: surface)       |
+----------------+--------------------------------------------------------------+
```

### 7.1 Sidebar

- Lebar 256 px, `bg-surface`, border kanan `stroke`. Atas: logo + nama aplikasi. Tengah: menu. Bawah: kartu profil pengguna (avatar, nama, peran, menu titik tiga).
- Item menu: tinggi `h-11`, `rounded-md`, ikon 20 px + label `text-base`, jarak antar item `gap-1`.
- Item aktif: `bg-primary-subtle text-primary font-medium`. Item biasa: `text-content-secondary`, hover `bg-surface-muted`.
- Kelompokkan menu dengan judul grup `text-sm font-medium text-content-tertiary` (contoh: "Pekerjaan", "Pelaporan", "Pengaturan"). Maksimal 7 item per grup, 10 item total.
- Setiap item menu adalah kata benda yang menyebut isi halaman ("Proyek", "Tinjauan BPD", "Laporan warga"), bukan kata kerja samar ("Kelola", "Data").
- Sidebar bisa diciutkan ke mode ikon (tombol panah di atas); saat ciut, ikon tampil dengan tooltip label. Di HP, sidebar menjadi drawer.

### 7.2 Topbar

- Tinggi `h-16`, `bg-surface`, border bawah `stroke`.
- Kiri: kolom pencarian (`max-w-md`, placeholder menjelaskan cakupan: "Cari proyek, desa, atau laporan"). Kanan berurutan: pemilih periode, tombol Filter (`secondary`), lonceng notifikasi (titik `negative-solid` jika ada baru), lalu satu tombol `primary` aksi utama halaman bila ada.
- Tidak lebih dari satu tombol `primary` di topbar dan konten digabung (aturan satu `primary` per layar).

### 7.3 PageHeader (wajib di setiap halaman)

Urutan dari atas ke bawah:

1. Breadcrumb `text-sm text-content-secondary` (jika kedalaman halaman lebih dari 1).
2. H1 menyebut isi halaman ("Proyek desa").
3. **Kalimat fungsi**: satu kalimat yang menjawab "halaman ini untuk apa dan apa yang bisa saya lakukan di sini", contoh: "Daftar semua proyek desa beserta status pemeriksaan harga. Pilih proyek untuk melihat rincian RAB."
4. Aksi halaman di kanan (maksimal satu `primary`, sisanya `secondary`).

Jarak PageHeader ke konten: `mb-6`. Halaman detail yang punya tab memakai pola header 8.12 (metadata menggantikan kalimat fungsi panjang; kalimat fungsi tab ada di dalam kartu tab).

### 7.4 Grid konten

| Pola | Kelas | Pakai |
| :--- | :--- | :--- |
| Baris KPI | `grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-6` | 3-4 kartu ringkasan paling atas |
| Utama + samping | `grid grid-cols-1 gap-6 xl:grid-cols-12`; utama `xl:col-span-8`, samping `xl:col-span-4` | Grafik besar di kiri, ringkasan kecil di kanan |
| Dua daftar | `grid grid-cols-1 gap-6 lg:grid-cols-2` | Dua kartu daftar/tabel berdampingan |
| Tiga daftar | `grid grid-cols-1 gap-6 lg:grid-cols-3` | Aktivitas, status, permintaan |
| Dokumen + isian | `grid grid-cols-1 gap-6 xl:grid-cols-12`; pratinjau dokumen `xl:col-span-4` (sticky `top-6`), daftar isian `xl:col-span-8` | Halaman periksa RAB: dokumen asli di kiri tetap terlihat saat daftar di-scroll |
| Penjelasan + isian | `grid grid-cols-1 gap-8 lg:grid-cols-5`; penjelasan `lg:col-span-2`, isian `lg:col-span-3` | Form di dalam kartu (8.13) |

Aturan: tinggi kartu dalam satu baris sama (`h-full` pada kartu, `items-stretch` pada grid). Kartu yang isinya sedikit tetap mengisi tinggi baris, isinya diberi `flex flex-col` dan tombol/ringkasan didorong ke bawah dengan `mt-auto`.
Urutan baris dari atas: ringkasan angka, visual utama, daftar kerja. Informasi yang paling sering dipakai ada di atas, tidak perlu scroll.

## 8. Komponen dashboard

Semua dibuat di `components/ui/dashboard/` (komponen umum seperti `Tabs`, `ProgressSlider`, `FileDropzone`, `PhotoGallery` di `components/ui/`). Tanpa shadow, tanpa gradien.

### 8.1 StatCard (kartu KPI)

Struktur: `Card p-6`, tata letak horizontal.

```txt
[ikon dalam lingkaran]   Label KPI (text-sm, content-secondary)
                         1.284 jam  [chip delta +12,5%]   <- angka text-3xl font-bold
                         dibanding bulan lalu (text-sm, content-tertiary)
```

- Ikon: 24 px di dalam lingkaran `h-12 w-12 rounded-full bg-surface-subtle border border-stroke text-content`. Ikon netral, bukan berwarna.
- Angka: `text-3xl font-bold tabular-nums`, satuan di belakang angka `text-lg font-medium text-content-secondary`.
- Chip delta: `Badge` kecil dengan panah naik/turun + persen. Naik yang baik = `positive`, turun yang perlu perhatian = `negative`. Jika naik itu buruk (misal jumlah temuan), gunakan `negative` untuk naik. **Warna mengikuti makna, bukan arah panah.**
- Baris keterangan selalu menyebut pembanding ("dibanding bulan lalu", "dari 48 total desa"). Angka tanpa konteks dilarang.
- Satu baris KPI berisi 3-4 kartu dengan struktur identik. Jangan mencampur gaya.

### 8.2 CardHeader

Setiap kartu dashboard dibuka dengan header yang sama:

```txt
Judul kartu (text-base font-semibold)               [segmen/filter kecil] [Lihat semua] [aksi ...]
Subjudul fungsi (text-sm content-secondary)
```

- Judul kiri, kontrol kanan, tinggi header seragam, jarak ke isi `mb-4`.
- Subjudul opsional tapi **wajib** untuk kartu yang isinya bisa disalahartikan (contoh: "Persentase item RAB yang sudah dibandingkan dengan standar harga").
- "Lihat semua": tombol `secondary` kecil (`h-8`), selalu mengarah ke halaman daftar penuh.
- Segmen (Hari / Minggu / Bulan): kelompok tombol `rounded-md border border-stroke`, segmen aktif `bg-primary-subtle text-primary`. Satu gaya untuk seluruh aplikasi.
- Menu aksi titik tiga: tombol ikon 32 px dengan `aria-label`.

### 8.3 ChartCard

Grafik harus terasa tenang: sedikit garis, bentuk membulat, gerak halus, angka hanya yang bermakna.

**Batang**
- Gunakan batang **bertumpuk** (stacked), bukan berdampingan. Satu kategori = satu batang: bagian bawah seri utama (`primary`), bagian atas seri pendamping (`warning-solid` untuk "Perlu dicek", `stroke` untuk "Draf"). Total per kategori ditulis di atas batang.
- Lebar batang 40 px (`max-w-10`), jarak antar kategori minimal 50% lebar kategori. Sudut atas `rx` 6 px, sudut bawah rata. Antar segmen tumpuk diberi celah 2 px (`surface`).
- Setiap kategori punya **jalur latar** (`surface-muted`, `rx` 6 px, tinggi penuh sumbu) di belakang batang, sehingga batang kosong tetap terlihat sebagai jalur dan tidak ada angka "0" berserakan.
- Angka `0` tidak ditampilkan. Angka total di atas batang: `text-sm font-medium text-content tabular-nums`.
- Grid: hanya garis horizontal, solid 1 px `stroke` dengan opacity 60%, tanpa garis putus-putus, tanpa garis sumbu vertikal. Garis dasar (0) `stroke` penuh.
- Sumbu Y: 3 label saja (0, tengah, maksimum), bilangan bulat, skala dibulatkan ke atas (`niceMax`), `text-xs text-content-secondary`. Tanpa judul sumbu.
- Label kategori: `text-sm text-content-secondary`, rata tengah, maksimal 1 baris (`truncate`), jarak 12 px dari dasar.
- Tinggi area grafik 240 px (HP 200 px). Margin kiri hanya selebar label sumbu Y.

**Interaksi dan gerak**
- Hover/fokus batang: kategori lain turun ke opacity 40%, jalur latar kategori aktif menjadi `primary-subtle`, tooltip muncul (bagian 2, Warna grafik) berisi nama kategori dan rinciannya ("Rabat beton", "Terbit / siap 3 proyek", "Perlu dicek 0 proyek").
- Batang dapat difokus keyboard (`tabindex="0"`, `role="img"`, `aria-label` berisi rincian) dan memunculkan tooltip yang sama saat fokus.
- Animasi masuk: batang tumbuh dari dasar 400 ms `cubic-bezier(0.22, 1, 0.36, 1)`, tiap kategori tertunda 40 ms. Transisi hover 150 ms. Semua animasi mati saat `prefers-reduced-motion`.
- Tanpa glow, tanpa gradien, tanpa shadow pada batang.

**Kontrol dan legenda**
- Segmen filter di header menyaring **seri**, bukan mengganti data: "Semua", "Terbit / siap", "Perlu dicek". Jangan memakai label yang sama dengan nama seri tanpa penjelasan. Subjudul kartu menjelaskan apa yang dibandingkan.
- Legenda di bawah kiri: titik 8 px berwarna sama persis dengan seri yang tampil di grafik + label `text-sm`. Seri yang tidak muncul di grafik tidak masuk legenda.
- Ringkasan di bawah kanan: "Total proyek" `text-sm content-secondary` + angka `text-xl font-bold`.
- Jika semua nilai 0: tampilkan `EmptyState` kecil di dalam kartu, bukan grafik kosong.

**Aksesibilitas**
- Grafik wajib punya ringkasan teks `sr-only` atau tabel alternatif ("Rabat beton 3, Lampu jalan 1, Gedung 1, Saluran/irigasi 1; total 6").
- Warna seri tidak boleh satu-satunya pembeda: legenda dan tooltip selalu berteks.

**Donut dan progress**: ketebalan 12-16 px, ujung busur membulat `stroke-linecap: round`, animasi isi 500 ms ease-out, angka persen di tengah `text-3xl font-bold` dengan label `text-sm`. Legenda di samping: titik, persen, label, nilai (rata kanan, `tabular-nums`).

### 8.4 ProgressList (distribusi)

Baris: label kiri, bar tengah, persen kanan.

- Bar: `h-2 rounded-full bg-surface-muted`, isi `bg-primary`.
- Label `text-sm text-content`, nilai `text-sm tabular-nums text-content-secondary` rata kanan.
- Urutkan dari terbesar. Maksimal 6 baris; sisanya digabung "Lainnya".

### 8.5 ListCard (daftar aktivitas / permintaan)

Kartu berisi 4-6 baris, dipisah divider `stroke`, tinggi baris `h-16`.

```txt
[avatar 36 px]  Nama (text-sm font-medium)         [Badge status]  [aksi ...]
                Peran / keterangan (text-sm secondary)
```

- Kiri: avatar atau ikon dalam lingkaran. Tengah: dua baris teks (judul + keterangan), judul `truncate`. Kanan: `Badge` status lalu menu aksi.
- Badge mengikuti tabel status (bagian 2), tidak membuat warna baru.
- Tampilkan maksimal 5 baris; sisanya lewat "Lihat semua".
- Kartu "Proyek perlu perhatian" hanya berisi yang butuh tindakan (gagal baca, perlu dicek, dalam tinjauan). Yang sudah siap terbit tidak ditampilkan di sana.
- Nama berkas teknis (`qFAmgkYMVUsh9xhx.pdf`) tidak ditampilkan sebagai judul. Pakai nama proyek, atau "Dokumen belum diberi nama" dengan nama berkas sebagai keterangan kecil.

### 8.6 TableCard (tabel ringkas dalam kartu)

- Kartu dengan `CardHeader` + `Table`. Kolom: **maksimal 4**, kolom pertama paling penting, kolom status (`Badge`) di dekat kanan, kolom aksi paling kanan bila perlu.
- Baris maksimal 5-8, tombol "Lihat semua" di header.
- Opsional checkbox di kolom pertama bila ada aksi massal.
- Tidak ada scroll horizontal (aturan lengkap di 8.11).

### 8.7 Pola chip prioritas dan status

| Arti | Badge |
| :--- | :--- |
| Tinggi / mendesak | `negative` |
| Sedang | `warning` |
| Rendah | netral |
| Selesai / disetujui / sudah diperiksa / terbit | `positive` |
| Menunggu | `warning` |
| Sedang berjalan | `info` |

### 8.8 ReviewTable (periksa baris satu per satu)

Untuk daftar panjang yang harus diperiksa manusia (contoh: Periksa rincian RAB, 150 baris). Tujuan: halaman pendek, satu keputusan per langkah, tanpa tumpukan tombol.

```txt
Keadaan tertutup (satu baris = satu garis, tinggi h-16):
| 11 | Lantai kerja, 1Pc : 3Ps : 5Kr        | 10,62 m3 | Rp566.728 | Rp6.020.352 | [Perlu dicek] | [Periksa] |
|    | Belum ada standar harga              |          |           |             |               |           |

Keadaan terbuka (hanya SATU baris terbuka sekaligus, melebar penuh di bawah barisnya):
| Apa yang perlu dicek                          | Pilih tindakan                                   |
| Hitungan tidak cocok. 10,62 x Rp566.728 =     | [Sudah benar]  [Koreksi data]      Hapus baris   |
| Rp6.018.651, tetapi di dokumen tertulis       | Pilih "Sudah benar" bila angka sama dengan      |
| Rp6.020.352. Cocokkan dengan dokumen asli.    | dokumen asli.                                    |
```

- Kolom tetap: No (`w-12`), Uraian (fleksibel, `line-clamp-2`), Vol/sat, Harga satuan, Subtotal (rata kanan `tabular-nums`), Status (`Badge`, `whitespace-nowrap`), Aksi (`w-28`, rata kanan). Keterangan kecil (misal "Belum ada standar harga") di bawah uraian, `text-sm text-content-secondary`, bukan di kolom lain.
- Baris "Perlu dicek": `bg-warning-subtle`. Baris biasa: putih. **Tidak ada kotak kuning di dalam sel.**
- Panel terbuka melebar penuh (`colspan` semua kolom), 2 kolom di desktop (`grid md:grid-cols-2 gap-6`), 1 kolom di HP. Kiri: penjelasan masalah. Kanan: pilihan tindakan. Hanya satu panel terbuka; membuka baris lain menutup yang sebelumnya.
- Tampilkan 25 baris per halaman dengan paginasi ("Menampilkan 1-25 dari 150"). Jangan render 150 baris sekaligus.
- Di atas tabel: progres "0 dari 28 baris sudah diperiksa" + bar `h-2` agar pengguna tahu sisa pekerjaan. Setelah "Sudah benar", baris berubah jadi `Badge` positive "Sudah diperiksa" dan panel baris perlu-dicek berikutnya terbuka otomatis (tombol "Berikutnya" juga tersedia).
- Filter status memakai segmen satu baris (`Semua (150)`, `Perlu dicek (28)`, ...), bukan kumpulan tombol terpisah. "Tambah baris" dipindah ke kanan toolbar sebagai `secondary`.
- Di HP: tiap baris menjadi kartu (uraian, subtotal, Badge, tombol "Periksa"), panel tindakan muncul di bawah kartu.

### 8.9 Aturan tombol aksi (rapi dan elegan)

| Aturan | Nilai |
| :--- | :--- |
| Teks tombol tidak pernah membungkus | `whitespace-nowrap`, lebar mengikuti isi (`w-auto`), tidak ditumpuk penuh di kolom sempit |
| Kelompok tombol | `flex flex-wrap items-center gap-2`, urutan: aksi paling aman/umum di kiri |
| Tinggi | `h-8` di dalam baris tabel dan header kartu, `h-9` di header halaman, `h-10` di panel dan footer, `h-11` di layar warga |
| Aksi utama di panel | satu `secondary` yang paling sering dipakai ("Sudah benar") dan satu `secondary` lain ("Koreksi data"). Tidak ada `primary` di dalam baris |
| Aksi merusak ("Hapus baris", "Hapus berkas") | `ghost-danger`: teks `text-negative`, tanpa kotak merah, di sisi kanan kelompok. Selalu minta konfirmasi lewat `Dialog` ("Hapus baris ini? Baris tidak bisa dikembalikan.") |
| Ikon | 16 px di depan teks bila membantu (centang, pensil, tempat sampah, printer, tautan keluar), selalu bersama teks |
| Aksi jarang | masukkan ke menu titik tiga, bukan tombol |
| Berkas dokumen ("Ganti berkas", "Hapus") | kelompok tombol kecil `h-8` di kanan header kartu dokumen, "Hapus" sebagai `ghost-danger` |
| Tombol nonaktif | `bg-surface-muted text-content-tertiary`, alasan ditulis di dekatnya |

### 8.10 StickyActionBar (bar aksi bawah)

- `sticky bottom-0 border-t border-stroke bg-surface px-6 py-4`, tanpa shadow. Konten halaman diberi `pb-24` agar baris terakhir tidak tertimpa.
- Kiri: ringkasan ("Jumlah rincian belanja Rp2.982.056.635, 150 baris"). Kanan: satu tombol `primary` "Lanjut terbitkan proyek".
- Jika tombol nonaktif, alasannya ditulis di samping/bawah tombol dengan ikon info, `text-sm text-content-secondary`: "Periksa 28 baris dulu. Sisa 28." Bukan teks merah panjang.
- Di HP bar menjadi dua baris: ringkasan di atas, tombol penuh lebar di bawah.

### 8.11 Tabel di dalam kartu tidak boleh scroll horizontal

- Maksimal 4 kolom di `TableCard`. Pindahkan data pendukung (sumber dana, jenis proyek, tanggal) ke baris kedua teks kecil di bawah nama.
- Kolom Status `whitespace-nowrap` dan lebar secukupnya agar tidak terpotong.
- Bila tetap sempit di bawah 1024 px, ubah baris jadi kartu, jangan scroll.
- Tabel lebar yang benar-benar perlu banyak kolom (rincian RAB) memakai `ReviewTable` atau halaman penuh, bukan kartu kecil.

### 8.12 Halaman detail dengan tab (contoh: Detail proyek)

```txt
Breadcrumb: Proyek / Perbaikan Jalan
H1 Perbaikan Jalan  [Terbit]                         [Cetak poster QR] [Lihat halaman publik]
Rabat beton  .  Tahun 2026  .  Dana Desa (DDS)       <- text-sm content-secondary
-----------------------------------------------------------------------------------------
Progres dan foto   Item RAB 505   Ukuran Cek Spek 3   Lokasi GPS   Riwayat 0
-----------------------------------------------------------------------------------------
[ kartu isi tab ]
```

- Header: H1 `text-2xl font-semibold` (bukan 3xl), `Badge` status di sebelahnya, metadata satu baris `text-sm content-secondary` dipisah titik tengah. Tombol header `secondary` `h-9` dengan ikon 16 px ("Cetak poster QR" dengan ikon printer, "Lihat halaman publik" dengan ikon tautan keluar). Tanpa border tebal, border `stroke-strong` 1 px.
- Tombol header di HP: sisakan satu tombol, sisanya masuk menu titik tiga.

**Tabs**
- Garis dasar `border-b border-stroke`. Tab `h-11 px-3 text-sm font-medium text-content-secondary`, hover `text-content`. Tab aktif `text-primary` dengan garis bawah `primary` 2 px dan sudut atas `rounded-t-md`.
- Jumlah ditulis sebagai chip kecil di belakang nama (`rounded-full bg-surface-muted px-2 text-xs tabular-nums`), bukan dalam tanda kurung. Persen progres ditampilkan di dalam kartu (nilai `ProgressSlider`), bukan di nama tab.
- Nama tab pendek: "Progres dan foto", "Item RAB", "Ukuran Cek Spek", "Lokasi GPS", "Riwayat". Kata "Ubah" dihapus; halaman ini memang tempat mengubah.
- Di HP tab bisa digeser mendatar (`overflow-x-auto`, tanpa scrollbar) dan tab aktif otomatis terlihat. Gunakan `role="tablist"`, panah kiri/kanan memindah tab, `aria-selected`, `aria-controls`.

### 8.13 Form dalam kartu (lebih luwes, tidak kaku)

- Kartu `p-6`, judul `text-base font-semibold`, subjudul `text-sm content-secondary`, jarak ke isi `mb-6`, antar bidang `gap-6`.
- Isi dibagi **dua kolom di desktop** (`grid lg:grid-cols-5 gap-8`): kolom kiri (2/5) penjelasan dan tips singkat ("Unggah 1 sampai 5 foto. Foto jelas, siang hari, memperlihatkan pekerjaan."), kolom kanan (3/5) bidang isian. Di HP satu kolom.
- Footer kartu: garis `border-t border-stroke`, `pt-4`, tombol simpan rata kanan `h-10`. Di kirinya tulis status: "Belum ada perubahan" atau "Ada perubahan yang belum disimpan" (ikon titik `warning-solid`).
- Tombol simpan nonaktif harus jelas alasannya: teks bantu di kiri footer ("Pilih minimal 1 foto untuk menyimpan"). Tombol nonaktif memakai `bg-surface-muted text-content-tertiary`, bukan biru pucat.
- Setelah berhasil: `Alert` positive di atas kartu ("Progres 79% dan 2 foto tersimpan.") dan Alert hilang otomatis dalam 6 detik atau bisa ditutup.

### 8.14 ProgressSlider

- Label kiri "Persentase progres", nilai kanan `text-2xl font-bold tabular-nums text-primary` ("79%"), bukan kecil di pojok.
- Track `h-2 rounded-full bg-surface-muted`, bagian terisi `bg-primary`, thumb 20 px `rounded-full bg-surface border-2 border-primary`, fokus ring 2 px `primary`. Gerak thumb `transition-[left] 150ms`, mati saat reduced-motion.
- Penanda di bawah track: titik kecil 0, 25, 50, 75, 100 dengan label `text-sm content-secondary` hanya di 0% ("Mulai"), 50%, dan 100% ("Selesai"), lebar label tidak tersebar acak (rata terhadap titiknya).
- Tersedia input angka kecil di kanan (`w-20`, `%`) dan tombol langkah cepat (`0`, `25`, `50`, `75`, `100`) `ghost h-8` agar orang awam tidak harus menggeser presisi.
- Slider memakai `<input type="range">` dengan `aria-valuetext="79 persen"`.

### 8.15 FileDropzone (unggah foto)

Ganti input berkas bawaan browser (teks "Choose files / No file chosen" dilarang tampil).

```txt
+--------------------------------------------------------------+
|        [ikon kamera/gambar 24 px]                            |
|  Seret foto ke sini atau  [Pilih foto]                       |
|  JPG atau PNG, maksimal 5 MB per foto. 1 sampai 5 foto.      |
+--------------------------------------------------------------+
```

- Area `rounded-lg border border-dashed border-stroke-strong bg-surface-subtle p-6 text-center`. Saat seret di atasnya: `border-primary bg-primary-subtle`. Seluruh area bisa diklik dan difokus (`<label>` + input `sr-only`).
- Tombol "Pilih foto" `secondary h-9`. Di HP tombol menawarkan "Ambil foto" dan "Pilih dari galeri".
- Setelah dipilih: pratinjau grid di bawah area (`grid-cols-3 sm:grid-cols-5 gap-3`), tiap pratinjau `aspect-square rounded-md object-cover` dengan tombol hapus ikon di pojok (`aria-label="Hapus foto"`) dan nama berkas `truncate text-sm`. Penghitung "2 dari 5 foto".
- Validasi ramah: "Foto lebih dari 5 MB. Pilih foto yang lebih kecil." dengan `Alert` negative inline, bukan pop-up.
- Tanda bintang wajib diganti teks "(wajib)" di label, `text-content-secondary`.
- Semua teks bahasa Indonesia, termasuk status berkas.

### 8.16 PhotoGallery (galeri foto)

- Grid `grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4`, tiap foto `aspect-[4/3] rounded-lg border border-stroke object-cover` (tidak menampilkan gambar penuh yang terpotong).
- Di bawah foto: tanggal unggah `text-sm content-secondary` dan menu titik tiga (Lihat besar, Hapus). Hover: overlay `bg-content/0 -> /30` dan ikon perbesar muncul, transisi 150 ms.
- Klik membuka `Dialog` lightbox (`black` diperbolehkan untuk latar lightbox), panah kiri/kanan, tutup dengan Esc, `alt` deskriptif.
- Judul bagian "Galeri foto dokumentasi" + chip jumlah ("2"). Saat kosong: `EmptyState` ("Belum ada foto", aksi "Unggah foto").
- Muat gambar malas (`loading="lazy"`) dan tampilkan kerangka abu `bg-surface-muted` selama memuat.

### 8.17 Prinsip "tidak kaku"

- Kurangi bingkai: pisahkan dengan jarak dan satu garis halus, bukan kotak di dalam kotak.
- Kurangi ukuran: judul halaman detail `text-2xl`, tombol header `h-9`, teks isi `text-base`. Jangan memperbesar semua elemen.
- Beri ikon 16 px pada tombol aksi penting dan status berwarna lembut, bukan kotak solid.
- Gerak halus 150-200 ms pada hover, fokus, tab, slider, dan panel; mati saat `prefers-reduced-motion`.
- Setiap bagian memberi umpan balik: loading (spinner di tombol), berhasil (Alert), gagal (Alert + langkah berikutnya).
- Jangan menampilkan kontrol bawaan browser yang mentah (input berkas, slider default, tanggal default tanpa gaya). Bungkus dengan komponen ui.

## 9. Kejelasan fungsi: pengguna tidak boleh menebak

Tujuan: siapa pun yang membuka halaman paham dalam 5 detik **ini halaman apa, isinya apa, dan apa yang bisa dilakukan**.

### 9.1 Aturan wajib

1. Setiap halaman punya H1 + kalimat fungsi (bagian 7.3).
2. Setiap kartu punya judul; kartu yang rawan salah paham punya subjudul fungsi.
3. Setiap angka punya label, satuan, dan pembanding atau sumber.
4. Setiap tombol berisi kata kerja + objek ("Tinjau proyek", "Unduh laporan"), bukan "OK", "Submit", atau ikon saja.
5. Setiap ikon bertemu teks atau `aria-label`. Ikon-saja hanya untuk aksi universal (tutup, titik tiga, lonceng) dan tetap diberi `aria-label`.
6. Setiap status punya teks. Setiap istilah teknis (RAB, BPD, Musdes) diberi penjelasan singkat saat pertama muncul di layar warga (`title` tidak cukup; tulis di teks bantu).
7. Setiap tabel dan daftar punya EmptyState saat kosong.
8. Setiap formulir punya teks bantu di bawah label bila isiannya tidak jelas, dan kalimat ringkas di atas formulir tentang apa yang terjadi setelah dikirim.
9. Menu sidebar, judul halaman, dan breadcrumb memakai kata yang sama persis.
10. Setiap pilihan tindakan yang berdampak (Sudah benar, Koreksi, Hapus) didahului satu kalimat bantu yang menjelaskan kapan memilihnya.

### 9.2 Pola kalimat fungsi

Rumus: **[apa yang ditampilkan] + [apa yang bisa dilakukan]**. Satu kalimat, kata kerja aktif, tanpa jargon.

| Halaman | Contoh kalimat fungsi |
| :--- | :--- |
| Ringkasan | "Gambaran proyek desa, status pemeriksaan harga, dan hal yang perlu kamu tindak lanjuti hari ini." |
| Proyek | "Daftar semua proyek desa beserta status pemeriksaannya. Pilih proyek untuk melihat rincian RAB." |
| Detail proyek | "Rincian anggaran, perbandingan dengan standar harga, dan laporan warga untuk proyek ini." |
| Detail proyek, tab Progres dan foto | "Unggah foto dokumentasi lapangan dan perbarui persentase capaian pekerjaan." |
| Unggah RAB | "Unggah dokumen RAB. Sistem membaca isinya, lalu kamu memeriksa hasilnya sebelum diterbitkan." |
| Periksa rincian RAB | "Cocokkan setiap baris yang ditandai dengan dokumen asli. Pilih Sudah benar atau perbaiki datanya, lalu terbitkan." |
| Tinjauan BPD | "Proyek yang menunggu tinjauan BPD. Buka proyek, periksa temuan, lalu beri catatan atau setujui." |
| Laporan warga | "Laporan Cek Spek dari warga di lokasi. Tandai yang sudah ditindak lanjuti." |
| Pengaturan | "Atur data desa, anggota tim, dan notifikasi." |

### 9.3 EmptyState wajib

Isi: ilustrasi IDDS + judul bersahabat + satu kalimat penjelasan + satu tombol aksi.

| Konteks | Judul | Penjelasan | Aksi |
| :--- | :--- | :--- | :--- |
| Belum ada proyek | "Belum ada proyek" | "Proyek desa akan tampil di sini setelah RAB diunggah." | "Unggah RAB" |
| Hasil pencarian kosong | "Tidak ada hasil" | "Coba kata kunci lain atau hapus filter." | "Hapus filter" |
| Belum ada laporan warga | "Belum ada laporan" | "Laporan dari warga akan muncul di sini." | tanpa aksi |
| Semua baris RAB sudah diperiksa | "Semua baris sudah diperiksa" | "Kamu bisa melanjutkan untuk menerbitkan proyek." | "Lanjut terbitkan proyek" |
| Belum ada foto dokumentasi | "Belum ada foto" | "Foto lapangan akan tampil di sini setelah diunggah." | "Unggah foto" |

### 9.4 Petunjuk kontekstual

- Teks bantu (`text-sm content-secondary`) ditulis langsung di halaman. Tooltip hanya pelengkap, tidak pernah satu-satunya tempat informasi penting.
- Langkah berikutnya selalu terlihat: setelah aksi berhasil, `Alert` positive menyebut apa yang terjadi dan tombol ke langkah berikutnya.
- Alur panjang memakai `Stepper` agar pengguna tahu posisi ("Langkah 2 dari 5").
- Pekerjaan berjumlah banyak menampilkan progres ("12 dari 28 baris sudah diperiksa").

### 9.5 Bahasa untuk orang awam

Tulis seperti menjelaskan ke warga biasa: apa yang terjadi, kenapa penting, apa yang harus dipilih.

| Hindari | Tulis |
| :--- | :--- |
| "Deviasi perkalian: Hasil kali volume dan harga satuan tidak cocok dengan subtotal." | "Hitungan tidak cocok. 10,62 x Rp566.728 = Rp6.018.651, tetapi di dokumen tertulis Rp6.020.352." |
| "Tanpa acuan standar" | "Belum ada standar harga untuk item ini" |
| "Saya sudah memeriksa selisih total ini" (kotak bergaris tebal) | `Checkbox` biasa dengan label yang sama, tinggi 44 px, di bawah ringkasan selisih |
| "Periksa 28 baris kuning untuk menerbitkan" (merah) | "Periksa 28 baris dulu sebelum diterbitkan" (netral dengan ikon info) |
| "Sudah benar / Koreksi data / Hapus baris" tanpa penjelasan | Tambah satu kalimat bantu di atas tombol: "Pilih 'Sudah benar' bila angkanya sama dengan dokumen asli." |
| "Choose files / No file chosen" | "Seret foto ke sini atau Pilih foto" / "Belum ada foto dipilih" |
| "Foto dokumentasi lapangan (1 sampai 5 foto) *" | "Foto dokumentasi lapangan (wajib)" + teks bantu "1 sampai 5 foto, JPG atau PNG, maksimal 5 MB" |

- Satu kalimat = satu ide, maksimal 20 kata. Angka dan rumus ditulis lengkap, bukan istilah teknis.
- Selisih total ditampilkan sebagai `SummaryList` 3 baris: "Total di dokumen", "Jumlah semua baris", "Selisih". Selisih diberi `Badge` warning.
- Setiap peringatan menjawab tiga hal: apa yang terjadi, kenapa perlu dicek, apa langkah berikutnya.

## 10. Peta halaman dan fungsinya

Gunakan sebagai acuan struktur. Sesuaikan nama dengan `lib/labels.ts`; jika ada halaman baru, tambahkan barisnya di sini.

| Peran | Halaman | Fungsi untuk pengguna | Isi utama (urut atas ke bawah) |
| :--- | :--- | :--- | :--- |
| Warga | Proyek publik | Membaca rincian proyek desa dengan transparan | Ringkasan proyek (`Card`, total anggaran `text-4xl`), `SummaryList`, daftar item RAB (kartu + `PriceLabel`), satu tombol `primary` "Cek Spek di lokasi" |
| Warga | Cek Spek | Mencocokkan kondisi di lokasi dengan RAB, langkah demi langkah | `Stepper`, satu pertanyaan per layar, `Radio` besar, tombol "Lanjut" |
| Warga | Cek isian sebelum kirim | Memeriksa jawaban sebelum laporan dikirim ke BPD | `SummaryList` jawaban, tombol "Kirim laporan" |
| Desa | Ringkasan | Melihat kondisi semua proyek dan hal yang perlu ditindak | Baris KPI (jumlah proyek, perlu dicek, ditinjau BPD, laporan baru), grafik status pemeriksaan, `ListCard` proyek perlu perhatian, `TableCard` aktivitas terbaru |
| Desa | Proyek | Mengelola daftar proyek dan statusnya | Pencarian + filter status, `Table` proyek, tombol `primary` "Tambah proyek" |
| Desa | Detail proyek | Mengelola satu proyek: progres, foto, item RAB, ukuran Cek Spek, lokasi, riwayat | Header (8.12), `Tabs` (Progres dan foto, Item RAB, Ukuran Cek Spek, Lokasi GPS, Riwayat), kartu isi tab; tab Progres dan foto: form dua kolom dengan `ProgressSlider` + `FileDropzone`, lalu `PhotoGallery` |
| Desa | Unggah RAB | Mengunggah RAB dan menunggu hasil bacaan otomatis | `Stepper`, area unggah, status membaca, `Alert` hasil |
| Desa | Periksa rincian RAB | Mencocokkan baris yang ditandai dengan dokumen asli sebelum terbit | Grid dokumen + isian (7.4): pratinjau dokumen asli (sticky) di kiri; di kanan `SummaryList` selisih total, progres pemeriksaan, segmen filter, `ReviewTable` 25 baris per halaman; `StickyActionBar` dengan satu `primary` "Lanjut terbitkan proyek" |
| BPD | Tinjauan | Meninjau proyek yang menunggu BPD | KPI antrean, `Table` proyek dalam tinjauan, panel temuan, aksi "Beri catatan" |
| BPD | Laporan warga | Membaca dan menindaklanjuti laporan Cek Spek | KPI laporan, filter per proyek, `ListCard`/panel detail laporan, status tindak lanjut |
| Semua | Pengaturan | Mengatur akun dan data desa | `Card` per kelompok pengaturan, `SummaryList`, tombol simpan |

## 11. Bahasa dan teks

- Semua teks UI dari `lib/labels.ts`, sama persis dengan PRD Fitur Inti 8.2.
- Netral (D9). Kata yang dilarang ada di ENGINEERING.md 2.
- Kalimat pendek, kata kerja aktif, sapaan "kamu" untuk warga sesuai teks PRD ("Laporanmu masuk ke BPD").
- Pesan error menyebut penyebab dan langkah berikutnya: "Sinyal lokasi lemah, tunggu sebentar lalu coba lagi",
  bukan "Terjadi kesalahan".
- Rupiah, tanggal, persen hanya lewat `lib/format.ts` (Rp85.000, Rp4,2 juta, WITA).
- Label KPI dan judul kartu berupa frasa benda yang spesifik ("Proyek perlu dicek"), bukan satu kata umum ("Data").
- Bahasa awam: ikuti tabel bagian 9.5. Tidak ada teks bahasa Inggris bawaan browser yang tampil.

## 12. Responsif dan aksesibilitas

- Mobile first. Layar warga dicek di 360 px dan 1440 px; tanpa scroll horizontal.
- Layar desa/BPD: 1440 px (grid penuh), 1024 px (kartu 2 kolom), 360 px (satu kolom, sidebar jadi drawer, tabel jadi daftar kartu).
- Target sentuh minimal 44 x 44 px di layar warga dan HP. Di tabel desktop, tombol `h-8` diperbolehkan asalkan jarak antar tombol minimal 8 px.
- Fokus terlihat: global `:focus-visible` outline 2 px `primary`. Jangan dimatikan.
- Status tidak pernah hanya warna: selalu teks, sebaiknya juga ikon (PRD 6.1).
- Elemen semantik dulu (`button`, `a`, `table`, `dialog`, `nav`, `main`), ARIA hanya untuk mengisi celah.
- Animasi hanya transisi 150-300 ms (`transition-colors`), hormati `prefers-reduced-motion`. Animasi grafik boleh `ease-out` 300-400 ms dan mati saat `prefers-reduced-motion`. Panel baris yang terbuka tanpa animasi tinggi, atau 200 ms dan mati saat `prefers-reduced-motion`.
- Landmark: `nav` untuk sidebar, `main` untuk konten, `header` untuk topbar, satu `h1`.
- Panel baris yang terbuka: tombol pembuka memakai `aria-expanded` dan `aria-controls`; fokus pindah ke panel saat dibuka.
- Tab: `role="tablist"`, panah kiri/kanan memindah tab; slider: `aria-valuetext`; area unggah bisa dioperasikan dengan keyboard; lightbox ditutup dengan Esc dan fokus kembali ke foto asal.

## 13. Lakukan dan jangan

Lakukan:
- Pakai token semantik (`bg-surface`, `text-content-secondary`, `border-stroke`). Palet default Tailwind
  (`bg-slate-50`, `text-indigo-600`) sudah di-reset dan tidak menghasilkan CSS. Yang tersisa hanya
  `black`/`white` (lightbox foto) dan `transparent`/`current`.
- Satu tombol utama per layar; aksi lain `secondary` atau `ghost`.
- Sebut sumber angka di dekat angka ("Standar harga Kab. Gianyar 2026", "Dibaca otomatis, diperiksa Pemerintah Desa").
- Susun halaman dari komponen standar (PageHeader, StatCard, ChartCard, ListCard, TableCard, ReviewTable, Tabs, FileDropzone, PhotoGallery) dalam grid bagian 7.4.
- Sejajarkan tepi kartu, samakan tinggi kartu per baris, samakan padding dan struktur header antar kartu.
- Beri ruang kosong; lebih baik memotong isi daripada menjejalkan.
- Pecah daftar panjang dengan paginasi, buka detail satu per satu, tampilkan progres.
- Tulis penjelasan masalah dengan angka nyata dan langkah berikutnya.
- Beri ikon kecil, gerak halus, dan umpan balik pada setiap aksi.

Jangan:
- Gradien, glassmorphism, `shadow-md` ke atas, `rounded-xl` ke atas.
- Hex mentah di class (`bg-[#...]`).
- Warna status untuk hiasan, atau hijau untuk proyek tanpa laporan.
- Lebih dari 4 warna status dalam satu layar; grafik lebih dari 3 seri.
- Teks penting di `text-xs` atau warna `content-tertiary`.
- Informasi penting hanya di tooltip.
- Emoji di UI.
- Kartu di dalam kartu, kotak berwarna di dalam sel tabel, kartu dengan lebar atau tinggi acak di luar grid, padding berbeda-beda antar kartu sejenis.
- Halaman tanpa H1 dan kalimat fungsi, kartu tanpa judul, angka tanpa label, tombol bertuliskan "OK" atau "Submit".
- Lebih dari 8 kartu per layar tanpa pengelompokan; pecah ke halaman lain atau tab.
- Merender ratusan baris sekaligus; mengulang blok yang sama (teks + 3 tombol) di setiap baris.
- Menumpuk tombol vertikal di kolom sempit, membiarkan teks tombol membungkus, atau memotong teks jadi 1-2 kata per baris.
- Bar aksi bawah yang menimpa isi halaman.
- Istilah teknis tanpa penjelasan di layar yang dipakai orang awam.
- Input berkas bawaan browser, slider tanpa gaya, tombol simpan biru pucat tanpa alasan, gambar galeri yang terpotong tanpa `aspect-ratio`.
- Tab dengan jumlah ditulis dalam kurung dan kata "Ubah" di setiap nama tab.

## 14. Panduan prompt untuk AI agent

Referensi cepat: kanvas halaman `surface-subtle` #f8f8f7, kartu `surface` #ffffff, teks `content` #1f1f1f, sekunder `content-secondary` #525252,
border `stroke` #e5e5e5, aksi `primary` #196bcd, status positive/negative/warning/info (teks gelap di atas latar
lembut), font Inter, radius 6 px tombol/input dan 8 px kartu, tanpa shadow, `gap-6` antar kartu, `p-6` dalam kartu.

Urutan kerja agent saat membuat atau merapikan halaman:

1. Tentukan peran pengguna dan fungsi halaman (bagian 10). Tulis kalimat fungsi.
2. Pasang kerangka `AppLayout` (sidebar, topbar, `PageHeader`) dari bagian 7.
3. Susun grid bagian 7.4: baris KPI, visual utama, daftar kerja.
4. Isi dengan komponen standar bagian 8; jangan membuat gaya baru.
5. Untuk daftar panjang, pakai `ReviewTable` (8.8), aturan tombol (8.9), dan `StickyActionBar` (8.10).
6. Untuk halaman detail dengan banyak bagian, pakai `Tabs` (8.12), form dua kolom (8.13), `ProgressSlider`, `FileDropzone`, dan `PhotoGallery`.
7. Pasang EmptyState, teks bantu, dan label sesuai bagian 9, dengan bahasa awam (9.5).
8. Jalankan checklist bagian 15.

Contoh prompt halaman publik warga:

```txt
Buat halaman proyek publik warga (PublicLayout, 360 px) sesuai docs/DESIGN.md.
Kartu ringkasan: nama proyek text-2xl font-semibold, total anggaran text-4xl font-bold tabular-nums,
SummaryList untuk lokasi, jenis, dan ukuran di RAB. Daftar item sebagai kartu dengan PriceLabel.
Satu tombol primary "Cek Spek di lokasi" di bawah. Semua teks dari lib/labels.ts.
```

Contoh prompt dashboard desa:

```txt
Buat halaman Ringkasan desa (AppLayout) sesuai docs/DESIGN.md bagian 7-10.
PageHeader: H1 "Ringkasan" + kalimat fungsi dari bagian 9.2.
Baris KPI 4 StatCard: Total proyek, Proyek perlu dicek, Dalam tinjauan BPD, Laporan warga baru
(ikon netral dalam lingkaran, angka text-3xl font-bold, chip delta, keterangan pembanding).
Baris utama (xl:grid-cols-12): ChartCard "Status pemeriksaan harga" (col-span-8, batang bertumpuk primary + stroke,
jalur latar, tooltip, legenda, total) dan ChartCard donut "Kesesuaian harga" (col-span-4) dengan ProgressList.
Baris bawah (lg:grid-cols-2): ListCard "Proyek perlu perhatian" dengan Badge status dan TableCard
"Aktivitas terbaru" (maksimal 4 kolom, tanpa scroll horizontal) dengan tombol "Lihat semua".
Semua kartu: CardHeader seragam, p-6, gap-6, tinggi sama per baris. Latar halaman surface-subtle,
kartu surface, tanpa shadow. Satu tombol primary. EmptyState di setiap daftar. Teks dari lib/labels.ts.
```

Contoh prompt halaman Periksa rincian RAB:

```txt
Rapikan halaman Periksa rincian RAB sesuai docs/DESIGN.md bagian 8.8 sampai 8.11 dan 9.5.
Grid dokumen + isian (7.4): pratinjau dokumen asli sticky di kiri, isian di kanan.
Kanan berurutan: SummaryList selisih total (Total di dokumen, Jumlah semua baris, Selisih + Badge warning),
Checkbox konfirmasi, progres "x dari 28 baris sudah diperiksa", segmen filter satu baris,
ReviewTable 25 baris per halaman (satu panel terbuka, tombol "Sudah benar" dan "Koreksi data" secondary nowrap,
"Hapus baris" ghost-danger + Dialog konfirmasi). Hapus kotak kuning di dalam sel.
StickyActionBar dengan satu primary "Lanjut terbitkan proyek", alasan nonaktif ditulis netral.
Semua teks bahasa awam dari lib/labels.ts, angka dan rumus lewat lib/format.ts.
```

Contoh prompt halaman Detail proyek:

```txt
Rapikan halaman Detail proyek, tab "Progres dan foto", sesuai docs/DESIGN.md bagian 8.12 sampai 8.17 dan 9.5.
Header: breadcrumb, H1 text-2xl, Badge status, metadata satu baris, dua tombol secondary h-9 dengan ikon.
Tabs dengan garis bawah aktif primary dan chip jumlah, nama tab pendek tanpa kata "Ubah".
Kartu form dua kolom (penjelasan kiri, isian kanan), footer border-t dengan status perubahan dan tombol simpan.
ProgressSlider dengan nilai besar text-2xl font-bold text-primary dan langkah cepat 0/25/50/75/100.
FileDropzone menggantikan input berkas bawaan, pratinjau grid dengan tombol hapus, penghitung "x dari 5 foto".
PhotoGallery grid 2/3/4 kolom, aspect-[4/3] object-cover, lightbox, EmptyState bila kosong.
Gerak 150-200 ms dan mati saat prefers-reduced-motion. Teks dari lib/labels.ts.
```

## 15. Checklist sebelum selesai

- [ ] `grep -rnE "(bg|text|border)-(slate|gray|indigo|blue|rose|red|amber|green|emerald)-[0-9]" <file baru>` kosong
- [ ] `grep -rnE "bg-gradient|shadow-(md|lg|xl|2xl)|rounded-(xl|2xl|3xl)|(bg|text|border)-\[#" <file baru>` kosong
- [ ] Hanya satu tombol `primary` per layar
- [ ] Setiap status punya teks; warna sesuai tabel pemetaan di bagian 2
- [ ] Halaman punya H1 + kalimat fungsi; setiap kartu punya judul; setiap angka punya label, satuan, pembanding
- [ ] Kartu sejajar pada grid, tinggi sama per baris, `gap-6` dan `p-6` konsisten
- [ ] Latar halaman `surface-subtle`, kartu `surface` + border `stroke`, tanpa shadow
- [ ] Grafik maksimal 3 seri, batang minimal 32 px, warna dari token grafik, ada alternatif teks
- [ ] Batang bertumpuk, sudut atas membulat, jalur latar per kategori, tanpa angka 0, tooltip + fokus keyboard, animasi mati saat reduced-motion
- [ ] Setiap daftar/tabel punya EmptyState; tombol berisi kata kerja + objek
- [ ] Daftar panjang memakai `ReviewTable` (paginasi 25 baris, satu panel terbuka, progres "x dari y diperiksa")
- [ ] Tombol tidak membungkus teks, tidak ditumpuk di kolom sempit, aksi hapus berupa `ghost-danger` + konfirmasi `Dialog`
- [ ] Tidak ada kotak berwarna di dalam sel tabel; tidak ada teks terpotong 1-2 kata per baris
- [ ] Tidak ada scroll horizontal di dalam kartu; `TableCard` maksimal 4 kolom
- [ ] Bar aksi bawah tidak menimpa konten (`pb-24`), alasan tombol nonaktif ditulis netral
- [ ] Teks peringatan memakai bahasa awam (9.5): apa yang terjadi, kenapa perlu dicek, langkah berikutnya
- [ ] Tab memakai garis bawah aktif + chip jumlah; input berkas bawaan browser tidak tampil; tombol nonaktif punya alasan; galeri `aspect-[4/3]` tidak terpotong
- [ ] Form dalam kartu dua kolom di desktop, footer menampilkan status perubahan, `Alert` positive setelah simpan
- [ ] `ProgressSlider` menampilkan nilai besar, langkah cepat, `aria-valuetext`
- [ ] Rapi di 360 px dan 1440 px, tanpa scroll horizontal
- [ ] Fokus keyboard terlihat di semua elemen interaktif
- [ ] Teks dari `lib/labels.ts`, format dari `lib/format.ts`
- [ ] `make lint` lulus

## 16. Referensi

- INA Digital Design System: https://design.inadigital.go.id (token diambil dari CSS situs, 19 Nov 2026)
- IDDS skill pack untuk AI agent: https://github.com/halimdirgantara/ina-digital-design-system-skills
- MYDS (Malaysia): https://design.digital.gov.my
- SGDS (Singapura), struktur token semantik: https://www.designsystem.tech.gov.sg
- GOV.UK Design System, pola Check answers / Summary list / Tag: https://design-system.service.gov.uk
- USWDS (Amerika Serikat), komponen Tag: https://designsystem.digital.gov
- NL Design System (Belanda): https://nldesignsystem.nl
- Screenshot referensi lokal (tidak di-commit): `storage/app/design-refs/` (simpan juga screenshot dashboard acuan di sini)