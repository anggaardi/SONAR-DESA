# DECISIONS

Keputusan dan penyimpangan dari spec. Entri terbaru menang (PRD Arsitektur 9.1, prioritas 1).
Aturan yang ingin diubah dicatat di sini dulu, tidak diubah diam-diam.

Format entri:

```
## D-xxx · Judul
- Date: · Status: proposed | accepted | superseded by D-yyy · Owner:
- Context:
- Decision:
- Consequences:
- Spec reference:
```

---

## D-001 · Feature Spec lama usang; PRD Arsitektur menjadi acuan teknis
- Date: 18 Nov 2026 · Status: accepted · Owner: Dev 1
- Context: ada dua dokumen arsitektur. Feature Spec memakai Laravel 11, Redis,
  MinIO, dan Gemini 1.5. PRD Arsitektur v1.2 memakai Laravel 13, Inertia v3,
  Postgres untuk queue/cache/session, disk lokal, dan model AI dari env.
- Decision: Feature Spec tidak berlaku untuk stack, struktur, infrastruktur,
  dan pilihan model. Acuan: PRD Fitur Inti v1.2 (produk) + PRD Arsitektur
  v1.2 (teknis). Bagian produk Feature Spec yang masih benar sudah ada di
  PRD Fitur Inti; selain itu diabaikan.
- Consequences: tidak ada Redis, MinIO, Mailpit, atau model AI yang dipatok.
  File Feature Spec dipindah ke docs/archive/ dengan banner "USANG, lihat D-001".
- Spec reference: PRD Arsitektur v1.2 Bagian 4 (A1-A22), 5, 7.

## D-002 · Keputusan arsitektur A1-A22 berlaku
- Date: 18 Nov 2026 · Status: accepted · Owner: Dev 1
- Context: keputusan arsitektur disepakati di PRD Arsitektur v1.2 Bagian 4. Disalin ke sini
  supaya satu tempat dibaca manusia dan AI agent.
- Decision:

| #   | Keputusan |
| --- | --- |
| A1  | Satu aplikasi Laravel 13 + Inertia v3 + Vue 3 (TypeScript). Tidak ada API JSON terpisah. Auth pakai session. |
| A2  | PostgreSQL 17. numeric dan timestamptz untuk uang dan waktu. |
| A3  | 1 VPS + Docker Compose, Caddy untuk HTTPS. Tidak "tidur", sama dengan dev. |
| A4  | Desa dan BPD login email + password dari seeder; warga login Google (Socialite). |
| A5  | Pembacaan RAB lewat interface RabReader: AiRabReader (laravel/ai, provider dari env) dan FixtureRabReader. |
| A6  | Aturan engineering di PRD Arsitektur Bagian 9, disalin ke docs/ENGINEERING.md. |
| A7  | Detail modul = fondasi teknis. AC fitur tetap di PRD Fitur Inti. |
| A8  | Modular monolith: app/Modules/<Nama>, tanpa package modul. |
| A9  | Mode demo = satu baris villages hasil kloning Desa Contoh per sesi; semua data desa ber-village_id dan difilter otomatis. |
| A10 | Queue, cache, session memakai driver database (Postgres). Tanpa Redis. Queue prod 3 proses worker. |
| A11 | Semua angka dihitung kelas Domain PHP murni. Rupiah integer, volume numeric, BcMath\Number. AI tidak pernah jadi sumber angka. |
| A12 | Satu Dockerfile multi-stage (dev, prod) dengan php.ini milik repo. |
| A13 | Tanpa starter kit UI atau library komponen. Tailwind CSS v4 + komponen sendiri di components/ui. |
| A14 | Waktu disimpan UTC (timestamptz), dikirim ISO 8601, ditampilkan WITA hanya lewat lib/format.ts. |
| A15 | Foto laporan diambil kamera di halaman (getUserMedia + canvas), bukan input type=file. |
| A16 | Fondasi M0a selesai 22 Nov, sebelum coding paralel 23 Nov. |
| A17 | Tanpa SSR. Halaman Inertia di-split per page; budget JS halaman publik 150 KB gzip. |
| A18 | CI adalah gerbang merge. Test memakai Postgres asli, bukan SQLite. |
| A19 | Feature Spec lama dinyatakan usang (D-001). |
| A20 | Tabel anak dicek lewat induk (Policy + scopeBindings); users tanpa global scope. |
| A21 | Kuota harian global AI dengan fallback otomatis ke Isi manual. |
| A22 | price_standards punya kolom regency sejak awal. |

- Consequences: perubahan pada salah satu baris di atas butuh entri D-xxx baru.
- Spec reference: PRD Arsitektur v1.2 Bagian 4.

## D-003 · TypeScript 5.9, bukan 7
- Date: 18 Nov 2026 · Status: accepted · Owner: Dev 1
- Context: TypeScript 7.0.2 sudah rilis (latest). vue-tsc 3.3 menerima typescript >=5.0,
  tetapi typescript-eslint 8.73 hanya mendukung typescript >=4.8.4 <6.1.0.
- Decision: kunci typescript ~5.9.3 (5.x terakhir) di package.json.
- Consequences: naik ke TypeScript 7 setelah typescript-eslint mendukungnya, dan tidak setelah 12 Des
  (larangan upgrade mayor, PRD Arsitektur 5).
- Spec reference: PRD Arsitektur 5 (Kualitas JS), 9.4.

## D-004 · Test env ditulis ke $_SERVER di phpunit.xml
- Date: 18 Nov 2026 · Status: accepted · Owner: Dev 1
- Context: compose `env_file: .env` mengisi environment container. Laravel membaca $_SERVER lebih dulu,
  sehingga `<env>` di phpunit.xml tidak menang dan test bisa memakai database dev atau APP_KEY kosong.
- Decision: kunci penting (APP_ENV, APP_KEY, DB_CONNECTION, DB_DATABASE, CACHE_STORE, QUEUE_CONNECTION,
  SESSION_DRIVER, RAB_READER) juga ditulis sebagai `<server>`. APP_KEY test berisi 32 byte nol, bukan secret.
- Consequences: `make test` selalu memakai database "testing", walau .env diubah.
- Spec reference: PRD Arsitektur 7.3 (make test), A18.

## D-005 · Inertia SSR dimatikan di config/inertia.php
- Date: 18 Nov 2026 · Status: accepted · Owner: Dev 1
- Context: default inertia-laravel 3.7 mengaktifkan SSR dan mencoba memanggil server SSR di setiap render.
- Decision: config/inertia.php dipublikasikan dengan `ssr.enabled = false`; plugin Vite `inertia({ ssr: false })`.
- Consequences: tidak ada service Node di runtime prod. Sesuai A17.
- Spec reference: PRD Arsitektur A17.

## D-006 · Design system: IDDS (mode terang) sebagai dasar visual
- Date: 19 Nov 2026 · Status: accepted · Owner: Dev 1
- Context: PRD Sonar Desa 6 menunda warna dan tipografi ke Q7. Tim memilih INA Digital Design System (IDDS)
  setelah membandingkan screenshot IDDS, GOV.UK, MYDS, SGDS, USWDS, NL Design System, Carbon, dan NerdWallet.
  A13 melarang library komponen, jadi paket `@idds/vue` tidak dipasang.
- Decision: token IDDS mode terang (tema inagov) ditulis sebagai token semantik Tailwind v4 di
  `resources/css/app.css`; aturan pakai di `docs/DESIGN.md`. Penyimpangan dari IDDS:
  `content-tertiary` memakai neutral-500 `#737373` (IDDS `#a3a3a3` hanya 2,5:1); teks status memakai
  shade 700 di atas latar 100 supaya lulus AA; warna `demo` (violet) khusus banner demo. Font Inter.
- Consequences: UI memakai kelas semantik (`bg-surface`, `text-content`, `bg-primary`, `text-negative`).
  Palet default Tailwind di-reset (`--color-*: initial`), jadi kelas seperti `bg-slate-50` tidak lagi ada;
  halaman M3 sudah dimigrasi. Inter dimuat lewat `@fontsource-variable/inter` (self-hosted, jalan offline
  untuk demo final F27; browser hanya mengunduh subset yang dipakai, latin ±48 KB).
- Spec reference: PRD Sonar Desa 6 / 6.1, PRD Fitur Inti 4.3, 7.2, A13, A17.

## D-007 · Spot ilustrasi humanis IDDS & komponen UI dasar
- Date: 19 Nov 2026 · Status: accepted · Owner: Dev 1
- Context: desain sistem murni netral tanpa ilustrasi terasa dingin/steril ("The Sterile Default"). IDDS resmi menyediakan pustaka ilustrasi bertema humanis, inklusif, dan ramah masyarakat Indonesia.
- Decision: adopsi pustaka ilustrasi spot IDDS berbasis SVG garis membulat (*rounded line-art*) dengan token semantik (`primary-subtle`, `stroke-strong`, `surface-subtle`) untuk titik sentuh krusial (Empty State, panduan Cek Spek, segel verifikasi desa). Komponen dasar di `resources/js/components/ui/` (`EmptyState`, `Button`, `Card`, `Badge`, `Alert`, `PriceLabel`, `Table`, `Dialog`, `SummaryList`) menjadi rujukan implementasi antarmuka yang humanis di mobile dan desktop.
- Consequences: UI memiliki kehangatan dan rasa manusiawi (*human-friendly*) seperti Gojek/IDDS tanpa melanggar WCAG 2.1 AA atau menambah ukuran bundle eksternal.
- Spec reference: D-006, docs/DESIGN.md, PRD Sonar Desa 6.1.

## D-008 · Jarak di layar Cek Spek dihitung server lewat endpoint publik
- Date: 21 Nov 2026 · Status: accepted · Owner: Dev 2
- Context: layar lokasi Cek Spek menampilkan jarak ke proyek (PRD Fitur Inti 5.1 step 3) sebelum warga login (F11).
  ENGINEERING 2 melarang Vue menjadi sumber angka, dan koordinat proyek tidak ada di props halaman publik. Warga
  tidak perlu tahu titik proyek: orang yang tidak ada di lokasi bisa mendatangi koordinat itu untuk melapor sembarangan.
- Decision: `POST /p/{slug}/cek/jarak` (publik, throttle `report-distance`, 30/menit per IP) menerima posisi
  pengunjung dan mengembalikan `{ within_radius, distance_m }`. Jarak dihitung `DistanceCalculator`, status radius
  oleh `ReportClassifier`. `distance_m` dibulatkan ke atas ke kelipatan 10 m dan bernilai `null` di atas 1000 m
  (`config('sonar.report.distance_hint_*')`). Respons `Cache-Control: no-store, private`. Proyek draf, tidak ada,
  tanpa lokasi, atau demo milik pengunjung lain menghasilkan 404 (aturan sama dengan P10).
- Consequences: koordinat proyek tidak pernah dikirim ke browser. Ini hanya petunjuk; jarak resmi tetap dihitung
  ulang dari lokasi segar saat laporan dikirim (M4-06). Risiko yang diterima: banyak kueri dari posisi palsu
  secara teori bisa memperkirakan titik proyek. Pembulatan, batas 1000 m, dan throttle membuatnya lambat dan
  tidak presisi; titik proyek memang bukan rahasia di lapangan (plang proyek ada di lokasi). Bila F25 disetujui
  (laporan luar radius ditolak), endpoint ini tidak berubah.
- Spec reference: PRD Fitur Inti 5.1 (langkah 2-3), F11, C8; PRD Arsitektur 6.9, ENGINEERING 2.

## D-009 · Laporan Cek Spek di luar radius ditolak; radius dari sistem, titik dari desa
- Date: 22 Nov 2026 · Status: accepted · Owner: Dev 2
- Context: PRD Fitur Inti v1.1 C8 menerima laporan di luar radius dengan tanda "di luar radius" (tidak dihitung).
  Rapat 22 Nov memilih F25 (PRD Arsitektur 14.3): warga harus datang ke lokasi untuk melaporkan, dan laporan
  dari jauh tidak boleh masuk sama sekali. Diusulkan juga radius per proyek oleh desa, tetapi desa bisa mengisi
  radius sangat kecil supaya tidak ada yang bisa melapor.
- Decision:
  - Radius tetap satu angka dari sistem: `config('sonar.report.radius_m')` (300 m, QF3). Desa hanya mengisi
    titik lokasi proyek (F10: lokasi HP di proyek atau tempel koordinat dari peta), tidak mengisi radius.
  - Server menghitung ulang jarak dari lokasi saat kirim (F4-2). Jarak > radius: 422 di field `location`
    (kode log `out_of_radius`), laporan tidak tersimpan.
  - Ketelitian lokasi > `config('sonar.report.max_accuracy_m')` (100 m) juga ditolak 422: dengan ketelitian
    seburuk itu server tidak bisa memastikan warga ada di dalam radius. Layar sudah menahan ini (C7).
  - Layar lokasi tidak menampilkan "Lanjut" bila warga di luar radius; yang ada pesan + "Cek lokasi lagi".
  - Kolom `reports.in_radius` dihapus di migration M4-02, bersama penyesuaian kueri yang memakainya
    (`ProjectResource`, `VillageProjectController`, `CountValidMismatchReporters`). Sampai itu, laporan baru
    selalu `in_radius = true`. `distance_m` tetap disimpan untuk BPD.
- Consequences: C8 dan F4-2 di PRD Fitur Inti berubah (laporan luar radius tidak diterima). Juri dan pengunjung
  demo tidak bisa melapor tanpa M6-05 ("Pakai foto & lokasi contoh"), jadi M6-05 wajib sebelum M8. Endpoint
  jarak (D-008) tidak berubah.
- Spec reference: PRD Fitur Inti 5.1, 5.3, 9, C7, C8; PRD Arsitektur 14.3 (F25), F4-2; D-008.

## D-010 · Satu akun Google + satu perangkat per pelapor; IP hanya untuk rate limit
- Date: 22 Nov 2026 · Status: accepted · Owner: Dev 2
- Context: satu orang bisa memakai beberapa akun Google untuk menambah hitungan ambang. Rapat sempat mengusulkan
  "1 IP 1 pelapor", tetapi operator seluler di Indonesia memakai CGNAT (banyak warga satu desa keluar lewat IP
  publik yang sama) dan satu keluarga berbagi IP WiFi, jadi warga asli akan tertolak, sedangkan orang yang
  curang cukup pindah dari WiFi ke data seluler. IP juga data pribadi menurut UU PDP.
- Decision:
  - Identitas pelapor = akun Google (`user_id`) + perangkat (`device_hash`: HMAC-SHA256 dari cookie perangkat
    acak, kunci dari `APP_KEY`; nilai cookie asli tidak disimpan). Laporan aktif unik per
    (project, cycle, user) dan per (project, cycle, device_hash), ditegakkan partial unique index di M4-02.
  - IP tidak disimpan di `reports` dan tidak ditulis di log. IP hanya dipakai rate limiter
    (`report-submit` dan `report-distance`, per menit per IP), dengan batas longgar karena CGNAT.
  - Laporan dari perangkat berbeda yang lokasi dan waktunya berdekatan tetap diterima (tidak ditolak).
- Consequences: menghapus cookie atau memakai browser lain menghasilkan perangkat baru; ini diterima (bukan
  jaminan mutlak, hanya menaikkan biaya manipulasi). Penanda klaster untuk BPD belum diputuskan.
- Spec reference: PRD Arsitektur 14.3-14.5 (Perangkat, Klaster), 8 (rate limit, log); PRD Fitur Inti 8.3.

## D-011 · Isian banjar di laporan tidak dipakai
- Date: 22 Nov 2026 · Status: accepted · Owner: Dev 2
- Context: F30 mengusulkan warga memilih banjar saat melapor (tidak tampil publik).
- Decision: tidak dipakai. Tidak ada kolom `reports.banjar` dan tidak ada isian banjar di Cek Spek.
- Consequences: data laporan lebih sedikit (sejalan dengan PRD Fitur Inti 8.3). BPD tidak bisa memilah laporan
  per banjar.
- Spec reference: PRD Arsitektur 14.4 (F30).

## D-012 · Penyelarasan token demo, navigasi publik, dan audit checklist DESIGN.md
- Date: 28 Nov 2026 · Status: accepted · Owner: Tim UI
- Context: Saat menerapkan `docs/DESIGN.md` secara menyeluruh pada seluruh `resources/js/`, ditemukan
  beberapa kebutuhan praktis yang belum dirinci di `docs/DESIGN.md`:
  1. Tabel warna status §2 hanya mencantumkan teks & latar untuk `demo` (tanpa border & solid), padahal
     komponen `Badge` dan kartu sampel demo di `Check.vue` memerlukan border semantik tanpa hex mentah.
  2. Layar daftar proyek desa (`/d/{slug}`) dan `Laporan Saya` (`/laporan-saya`) mempertahankan
     `DesktopSidebar` dan `BottomNav` untuk navigasi antar halaman warga di desktop dan HP.
  3. Di `resources/js/features/project/QrScannerDialog.vue`, impor `qr-scanner` masih memerlukan
     pemasangan paket di container `vite` agar `vue-tsc` lulus 100% tanpa error eksternal.
- Decision:
  - Menambahkan `--color-demo-border: #c4b8f9` dan `--color-demo-solid: #3b1fc6` di `@theme` `resources/css/app.css`
    agar keluarga status `demo` memiliki 4 peran seragam seperti `positive`/`negative`/`warning`/`info`.
  - Mempertahankan `DesktopSidebar` dan `BottomNav` pada halaman jelajah desa & `Laporan Saya` dengan
    radius maksimal `rounded-lg` dan tanpa shadow pada kartu/navigasi.
  - Seluruh layar aplikasi (`AppLayout`) menggunakan komponen standar `PageHeader`, `StatCard`, `CardHeader`,
    `ChartCard`, `ProgressList`, `ListCard`, `TableCard`, dan layar warga (`PublicLayout`) menggunakan
    kanvas `bg-surface` (`max-w-md`) dengan `Stepper` dan `SummaryList`.
- Consequences: Grep checklist bagian 15 (palet default Tailwind, `bg-gradient`, `shadow-md+`,
  `rounded-xl+`, hex mentah) kini kosong (0 temuan) di seluruh `resources/js/`.
- Spec reference: `docs/DESIGN.md` §§ 2, 4, 5, 6, 7, 8, 10, 15; D-006.
