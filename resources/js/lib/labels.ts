import { formatDate, formatNumber, formatPercentAbove } from './format';

export const priceLabel = {
    within_standard: 'Sesuai',
    above_standard: (percent: number) => `Di atas standar ${formatPercentAbove(percent)}`,
    no_reference: 'Tanpa acuan',
    needs_check: 'Perlu dicek',
} as const;

export const auditStatus = {
    draft: 'Draf',
    reading: 'Membaca',
    needs_review: 'Perlu diperiksa',
    ready: 'Siap terbit',
    published: 'Terbit',
    read_failed: 'Gagal baca',
} as const;

export const reportType = {
    mismatch: 'Selisih',
    match: 'Sesuai',
    unmeasurable: 'Tidak bisa diukur',
    not_found: 'Proyek tidak ditemukan',
} as const;

export const reviewOutcome = {
    followed_up: 'Ditindak lanjuti',
    no_mismatch: 'Tidak ada selisih',
} as const;

export type ReviewOutcome = keyof typeof reviewOutcome;

/** Status publik. "none" deliberately has no text: no badge, never green (PRD Fitur 4.3). */
export const publicStatus = {
    none: null,
    in_review: (sinceIso: string) => `Dalam tinjauan BPD sejak ${formatDate(sinceIso)}`,
    reviewed: (outcome: ReviewOutcome) => `Ditinjau BPD: ${reviewOutcome[outcome]}`,
} as const;

export const projectType = {
    rabat_beton: 'Rabat beton',
    saluran_irigasi: 'Saluran / irigasi',
    gedung: 'Gedung',
    lampu_jalan: 'Lampu jalan',
    lainnya: 'Lainnya',
} as const;

export const citizenCount = (n: number) => `Dicek warga di lokasi: ${n} orang`;

export interface Measurement {
    name: string;
    value: string;
    unit: string;
}

/** PRD Fitur 8.2: "Ukuran di RAB: panjang 200 m, lebar 3 m, tebal 12 cm". */
export const measurementsInRab = (items: Measurement[]) =>
    `Ukuran di RAB: ${items.map((m) => `${m.name} ${formatNumber(m.value)} ${m.unit}`).join(', ')}`;

export const document = {
    viewOriginal: 'Lihat dokumen asli',
    readFrom: 'Tabel di halaman ini dibaca dari dokumen ini',
} as const;

export const demoBanner = 'Data demo - desa & angka fiktif';

/** PRD Fitur Inti 7: demo doors and banner actions. */
export const demo = {
    banner: demoBanner,
    switchRole: 'Ganti peran',
    restart: 'Mulai ulang demo',
    roles: {
        warga: 'Warga',
        desa: 'Pemerintah Desa',
        bpd: 'BPD',
        pemda: 'Pemerintah Kabupaten',
    },
    tryAs: (role: 'warga' | 'desa' | 'bpd' | 'pemda') => `Coba sebagai ${demo.roles[role]}`,
    playingAs: (role: 'warga' | 'desa' | 'bpd' | 'pemda') => `Kamu sebagai ${demo.roles[role]}`,
} as const;

export const priceStandardSource = (year: number) => `Standar harga Kab. Gianyar ${year}`;

/** PRD Fitur Inti 5.1 step 6 and 8.3: live camera only, with a reminder not to photograph people. */
export const camera = {
    title: 'Foto lokasi',
    hint: (min: number, max: number) => `Ambil ${min}-${max} foto langsung dari kamera.`,
    faceReminder: 'Jangan memotret wajah orang.',
    open: 'Buka kamera',
    capture: 'Ambil foto',
    retry: 'Coba lagi',
    counter: (count: number, max: number) => `${count} dari ${max} foto`,
    limitReached: 'Batas foto tercapai. Hapus satu foto untuk mengambil ulang.',
    removePhoto: (position: number) => `Hapus foto ${position}`,
    photoAlt: (position: number) => `Foto ${position}`,
    denied: {
        title: 'Kamera belum diizinkan',
        body: 'Aktifkan izin kamera untuk situs ini di pengaturan browser, lalu coba lagi. Isian lainnya tidak hilang.',
    },
    unavailable: {
        title: 'Kamera tidak tersedia',
        body: 'Buka halaman ini di HP yang memiliki kamera dan pastikan alamatnya diawali https.',
    },
    failed: {
        title: 'Kamera belum bisa dibuka',
        body: 'Tutup aplikasi lain yang memakai kamera, lalu coba lagi.',
    },
} as const;

/** PRD Fitur Inti 5.1 steps 1-3 and C1, C2, C7: why location is asked, weak signal, distance hint. */
export const location = {
    title: 'Lokasi kamu',
    why: {
        heading: 'Kenapa lokasi diminta?',
        points: [
            'Untuk memastikan kamu berada di dekat proyek saat mengecek.',
            'Laporanmu masuk ke BPD, tidak langsung tampil di halaman publik.',
            'Namamu tidak ditampilkan ke publik.',
        ],
    },
    allow: 'Izinkan lokasi',
    retry: 'Coba lagi',
    continue: 'Lanjut',
    locating: 'Mencari lokasimu...',
    waitingSignal: 'Menunggu sinyal GPS yang lebih teliti...',
    weak: {
        title: 'Sinyal lokasi lemah',
        body: (accuracyMeters: number) =>
            `Tunggu sebentar. Ketelitian saat ini sekitar ${accuracyMeters} m. Coba keluar ke tempat terbuka.`,
    },
    tooWeak: {
        title: 'Lokasi belum cukup teliti',
        body: (accuracyMeters: number, maxAccuracyMeters: number) =>
            `Ketelitian terbaik sekitar ${accuracyMeters} m, perlu ${maxAccuracyMeters} m atau kurang. Nyalakan GPS dan keluar ke tempat terbuka, lalu coba lagi.`,
    },
    denied: {
        title: 'Lokasi belum diizinkan',
        body: 'Aktifkan izin lokasi untuk situs ini di pengaturan browser atau HP, lalu coba lagi. Cek Spek tidak bisa dilanjutkan tanpa lokasi.',
    },
    unavailable: {
        title: 'Lokasi tidak tersedia',
        body: 'Buka halaman ini di HP dengan GPS aktif dan pastikan alamatnya diawali https.',
    },
    failed: {
        title: 'Lokasi belum ditemukan',
        body: 'Pastikan GPS aktif, lalu coba lagi.',
    },
    nearby: (distance: string) => `Lokasi aktif: ${distance} dari titik proyek`,
    farAway: (distance: string, radiusMeters: number) =>
        `Kamu berada ${distance} dari titik proyek. Cek Spek hanya bisa dikirim dalam ${radiusMeters} m dari proyek. Datangi lokasi proyek, lalu cek lokasi lagi.`,
    farAwayUnknown: (radiusMeters: number) =>
        `Kamu berada jauh dari titik proyek. Cek Spek hanya bisa dikirim dalam ${radiusMeters} m dari proyek. Datangi lokasi proyek, lalu cek lokasi lagi.`,
    recheck: 'Cek lokasi lagi',
    checkingDistance: 'Menghitung jarak ke proyek...',
    distanceFailed: {
        title: 'Jarak belum bisa dihitung',
        body: 'Periksa sinyal internetmu, lalu coba lagi. Isianmu tidak hilang.',
    },
} as const;

/** PRD Fitur Inti 5.1 step 4, C3, 8.3: Google sign-in for warga. Keys match the GoogleSignInFailure enum. */
export const googleSignIn = {
    heading: 'Masuk dengan Google',
    retry: 'Coba lagi',
    backHome: 'Kembali ke beranda',
    privacy: 'Email hanya dipakai untuk membedakan akun, tidak tampil ke publik maupun BPD. Tidak perlu NIK atau KTP.',
    reasons: {
        cancelled: {
            title: 'Kamu batal masuk',
            body: 'Cek Spek butuh akun Google supaya satu orang dihitung satu kali. Coba lagi bila ingin melanjutkan.',
        },
        failed: {
            title: 'Masuk dengan Google gagal',
            body: 'Periksa sinyal internetmu, lalu coba lagi.',
        },
        not_allowed: {
            title: 'Akun ini tidak bisa dipakai untuk Cek Spek',
            body: 'Email ini sudah terdaftar untuk akun lain, misalnya akun Pemerintah Desa atau BPD. Pakai akun Google pribadi.',
        },
    },
} as const;

export type GoogleSignInFailure = keyof typeof googleSignIn.reasons;

/** PRD Fitur Inti 5.1 steps 5-8, 5.5, C4-C6: the Cek Spek checklist page. */
export const checkSpec = {
    title: 'Cek Spek',
    start: 'Mulai Cek Spek',
    locationHint: (radiusMeters: number) => `Lokasi dicek saat melapor (radius ${radiusMeters} m)`,
    back: 'Kembali ke halaman proyek',
    step: (current: number, total: number, name: string) => `Langkah ${current} dari ${total} · ${name}`,
    steps: {
        location: 'Lokasi',
        photo: 'Foto lokasi',
        finding: 'Temuan di lokasi',
        review: 'Cek isian sebelum kirim',
        report: 'Foto & temuan',
    },
    review: {
        heading: 'Cek isian sebelum kirim',
        description: 'Periksa kembali jawabanmu sebelum laporan dikirim ke BPD (Badan Permusyawaratan Desa).',
        projectLabel: 'Proyek',
        locationLabel: 'Lokasi kamu',
        locationReady: 'Terverifikasi di sekitar lokasi proyek',
        photosLabel: 'Foto lokasi',
        photosCount: (count: number) => `${count} foto terlampir`,
        findingLabel: 'Temuan di lokasi',
        mismatchItemsLabel: 'Item tidak sesuai',
        noteLabel: 'Catatan tambahan',
        noteEmpty: 'Tidak ada catatan tambahan',
        editStep: 'Ubah',
    },
    rabGlossary: 'RAB (Rencana Anggaran Biaya) adalah daftar perkiraan biaya dan ukuran fisik proyek desa.',
    bpdGlossary: 'BPD (Badan Permusyawaratan Desa) adalah lembaga pengawas penyelenggaraan pemerintahan desa.',
    answers: { match: 'Sesuai', mismatch: 'Tidak', unmeasurable: 'Tidak bisa ukur' },
    recommendations: {
        toggleTitle: (count: number) => `Lihat panduan ukuran di RAB (${count} item)`,
        toggleHint: 'Opsional — buka jika ingin melihat target ukuran & cara cek di lapangan.',
        checkedLabel: 'Sudah dicek',
        howToPrefix: 'Cara cek:',
    },
    finding: {
        question: 'Apa yang kamu temukan?',
        requiredBadge: 'Wajib pilih satu',
        options: {
            match: {
                title: 'Sesuai RAB',
                description: 'Kondisi fisik di lokasi sesuai dengan ukuran di RAB.',
            },
            mismatch: {
                title: 'Ada yang tidak sesuai',
                description: 'Ada ukuran atau kondisi fisik yang berbeda dari RAB.',
            },
            unmeasurable: {
                title: 'Belum bisa menilai',
                description: 'Belum sempat mengukur langsung, tetapi ingin melampirkan foto atau catatan.',
            },
            not_found: {
                title: 'Proyek tidak ditemukan di lokasi / Nihil',
                description: 'Tidak ada pekerjaan fisik di titik proyek. Wajib ambil minimal 2 foto panorama lokasi.',
            },
        },
        notFoundPhotoHint:
            'Karena kamu melaporkan proyek tidak ditemukan di lokasi, wajib lampirkan minimal 2 foto panorama lokasi.',
        mismatchPrompt: 'Pilih item yang tidak sesuai',
        mismatchHint: 'Pilih minimal 1 item. Angka temuan bersifat opsional.',
        optionalMeasuredLabel: (unit: string) => `Angka temuan di lapangan dalam ${unit} (opsional)`,
        missingOverall: 'Pilih salah satu kesimpulan temuan sebelum lanjut.',
        missingMismatchItems: 'Pilih minimal satu item yang tidak sesuai.',
        measuredInvalidOptional: 'Isi angka lebih dari 0 (contoh: 8 atau 8,5), atau kosongkan jika tidak mengukur.',
    },
    rabValue: (value: string | number, unit: string) => `RAB: ${formatNumber(value)} ${unit}`,
    measuredLabel: (unit: string) => `Hasil ukur dalam ${unit} (opsional)`,
    unanswered: 'Pilih salah satu jawaban.',
    measuredInvalid: 'Isi hasil ukur dengan angka lebih dari 0.',
    checklistIncomplete: 'Lengkapi jawaban "Apa yang kamu temukan?" dulu sebelum lanjut.',
    noMeasurements: 'Proyek ini belum punya ukuran yang bisa dicek warga.',
    next: 'Lanjut',
    previous: 'Kembali',
    noteLabel: (max: number) => `Catatan (opsional, maks ${max} huruf)`,
    notePlaceholder: 'contoh: beton retak di 3 titik',
    noteCounter: (count: number, max: number) => `${count}/${max}`,
    submit: 'Kirim laporan',
    submitNotice: 'Laporan masuk ke BPD, tidak langsung tampil di halaman publik.',
    resend: 'Kirim lagi',
    photoRequired: 'Ambil minimal 1 foto untuk mengirim laporan.',
    sendRefused: 'Laporan belum bisa dikirim',
    sendFailed: {
        title: 'Laporan belum terkirim',
        body: 'Periksa sinyal internetmu, lalu tekan Kirim lagi. Isianmu tidak hilang.',
    },
} as const;

/** PRD Fitur Inti 5.6, C12, M6-05: demo visitors are not at the project, so they use a sample. */
export const demoSample = {
    hint: 'Mode demo: kamu tidak perlu berada di lokasi. Pakai lokasi dan foto contoh untuk mencoba Cek Spek.',
    use: 'Pakai foto & lokasi contoh',
    failed: 'Lokasi contoh belum bisa dimuat. Coba lagi.',
    photoLabel: 'Foto contoh (demo)',
} as const;

/** PRD Fitur Inti 5.1 step 9, C9: confirmation after a Cek Spek report is saved. */
export const reportSubmitted = {
    title: 'Laporanmu masuk ke BPD',
    body: 'Laporan tidak langsung tampil di halaman publik, dan namamu tidak pernah ditampilkan.',
    kindLabel: 'Jenis laporan',
    mismatchTitle: 'Laporan selisih di proyek ini',
    mismatchFraction: (current: number, threshold: number) => `${current} dari ${threshold} warga`,
    mismatchCount: (current: number, threshold: number) =>
        `Laporan selisih di proyek ini: ${current} dari ${threshold}`,
    mismatchHint: (threshold: number) =>
        `Proyek masuk tinjauan BPD setelah ${threshold} warga berbeda mengirim laporan selisih dari lokasi.`,
    thresholdReached: 'Ambang tercapai — proyek ini masuk daftar tinjauan BPD.',
    replaceHint: 'Mengirim lagi akan menggantikan laporanmu sebelumnya pada proyek ini.',
    backToProject: 'Kembali ke halaman proyek',
    sendAgain: 'Kirim laporan baru',
    viewMyReports: 'Lihat di Laporan Saya',
} as const;

/** PRD Fitur Laporan Saya (/laporan-saya): menutup siklus pengawasan warga. */
export const myReports = {
    navLabel: 'Laporan Saya',
    title: 'Laporan Saya',
    subtitle: 'Pantau status laporan Cek Spek dan tindak lanjut BPD pada proyek yang kamu awasi.',
    eyebrow: 'Pengawasan Partisipatif Warga',
    eyebrowVillage: (villageName: string) =>
        `Pengawasan Warga · ${villageName.startsWith('Desa ') ? villageName : `Desa ${villageName}`}`,
    backHome: 'Beranda',
    viewVillageProjects: 'Lihat daftar proyek desa',
    listHeading: (count: number) => `Riwayat laporan (${count})`,
    filters: {
        all: 'Semua',
        active: 'Aktif',
        bpd: 'Dalam & Ditinjau BPD',
    },
    summary: {
        total: 'Total laporan',
        active: 'Aktif dihitung',
        bpd: 'Tindak lanjut BPD',
    },
    summaryHelpers: {
        total: 'Riwayat Cek Spek terkirim',
        active: 'Masuk hitungan siklus aktif',
        bpd: 'Dalam tinjauan atau selesai',
    },
    guide: {
        title: 'Alur tinjauan laporan BPD',
        items: [
            {
                term: 'Aktif dihitung',
                detail: 'Laporan valid terbarumu pada siklus proyek ini masuk hitungan ambang.',
            },
            {
                term: 'Ambang 3 warga',
                detail: 'Tinjauan BPD dimulai otomatis saat 3 warga berbeda mengirim laporan selisih dari lokasi.',
            },
            {
                term: 'Putusan & catatan BPD',
                detail: 'Hasil tinjauan serta catatan lanjutan resmi BPD tampil di sini dan di halaman proyek.',
            },
        ],
        privacy:
            'Identitas dan email pelapor dijaga kerahasiaannya serta tidak pernah ditampilkan ke publik maupun BPD.',
    },
    status: {
        active: 'Aktif dihitung',
        superseded: 'Digantikan',
        not_counted: 'Tidak dihitung',
    },
    statusHints: {
        activeMismatch: 'Masuk hitungan progres ambang tinjauan BPD.',
        activeOther: 'Laporan tercatat aktif; tinjauan BPD dipicu oleh laporan selisih.',
        superseded: 'Digantikan oleh laporan terbarumu pada siklus proyek ini.',
        notCounted: 'Tidak masuk hitungan ambang tinjauan oleh BPD.',
    },
    card: {
        reportedAt: 'Dikirim',
        kindLabel: 'Jenis laporan',
        statusLabel: 'Status laporan',
        yourNote: 'Catatanmu',
        thresholdTitle: 'Progres ambang proyek',
        thresholdFraction: (current: number, threshold: number) => `${current} dari ${threshold} warga`,
        bpdSectionTitle: 'Status Tindak Lanjut BPD',
        bpdWaiting:
            'Belum masuk tinjauan BPD. Tinjauan dimulai otomatis bila terdapat 3 pelapor selisih valid dari lokasi.',
        bpdInReviewBody: 'Laporan warga pada proyek ini sedang diperiksa oleh BPD.',
        bpdFollowUpTitle: 'Catatan lanjutan resmi BPD',
        bpdAfterReviewHint: 'Laporan ini dikirim pada siklus setelah putusan di atas dicatat.',
        viewProject: 'Lihat rincian proyek',
        sendNew: 'Kirim laporan baru',
    },
    session: {
        googleTitle: 'Masuk dengan Google',
        googleHint: 'Akun Google dipakai agar setiap warga dihitung satu kali. Namamu tidak pernah tampil ke publik.',
        logout: 'Keluar',
        loggingOut: 'Keluar...',
    },
    guest: {
        title: 'Masuk untuk melihat riwayat laporanmu',
        description:
            'Masuk dengan akun Google yang sama saat kamu mengirim Cek Spek untuk memantau progres ambang dan hasil tinjauan BPD.',
        privacy: 'Tanpa NIK atau KTP. Email hanya dipakai membedakan akun.',
        loginGoogle: 'Masuk dengan Google',
        tryDemo: 'Coba lewat Mode Demo',
    },
    empty: {
        title: 'Kamu belum mengirim laporan Cek Spek',
        description:
            'Ikut awasi pembangunan fisik desa langsung dari lokasi. Setiap laporan yang kamu kirim dapat dipantau tindak lanjut BPD-nya di sini.',
        demoCta: (projectName: string) => `Coba Cek Spek: ${projectName}`,
        demoVillageCta: 'Lihat daftar proyek desa',
        exploreCta: 'Jelajahi proyek desa',
    },
    emptyFiltered: {
        title: 'Tidak ada laporan di kategori ini',
        description: 'Pilih filter "Semua" untuk melihat seluruh riwayat laporanmu.',
        reset: 'Tampilkan semua',
    },
} as const;

/** PRD Fitur Inti 6: Ulasan warga yang diterbitkan BPD & catatan resmi BPD. */
export const projectReviews = {
    fabAriaLabel: (count: number) => `Lihat ulasan warga dan catatan BPD (${count} diterbitkan)`,
    dialogTitle: 'Ulasan Warga & Catatan BPD',
    dialogSubtitle: 'Diterbitkan resmi oleh Badan Permusyawaratan Desa (BPD)',
    tabs: {
        all: 'Semua',
        bpd: 'Catatan BPD',
        reports: 'Ulasan Warga',
    },
    /** Village names are stored with their "Desa" prefix ("Desa Contoh"), so it is not added twice. */
    bpdName: (villageName: string | null | undefined) => {
        if (!villageName) {
            return 'BPD';
        }

        return /^desa\s/i.test(villageName) ? `BPD ${villageName}` : `BPD Desa ${villageName}`;
    },
    outcomePrefix: 'Hasil:',
    photos: {
        open: (title: string) => `Buka foto ${title}`,
        viewerCaption: 'Dokumentasi Cek Spek di lokasi',
        close: 'Tutup foto',
    },
    answer: {
        fallbackName: 'Ukuran fisik',
        match: 'Sesuai RAB',
        mismatch: 'Ada selisih',
        notMeasured: 'Tidak diukur',
    },
    bpdSection: {
        title: 'Tinjauan Resmi BPD',
        followUpTitle: 'Catatan Tindak Lanjut BPD',
        officialLabel: 'Badan Permusyawaratan Desa',
        verifiedBadge: 'Diterbitkan BPD',
    },
    citizenSection: {
        title: 'Ulasan & Laporan Warga',
        anonymousReporter: (index: number) => `Warga Pelapor ${index}`,
        meta: 'Laporan Cek Spek di lokasi',
        verifiedBadge: 'Diverifikasi BPD',
    },
    empty: {
        title: 'Belum Ada Ulasan Diterbitkan',
        body: 'BPD belum menerbitkan catatan pemeriksaan atau ulasan warga untuk proyek ini. Warga di sekitar lokasi proyek dapat berpartisipasi dengan Cek Spek.',
        action: 'Cek Spek di Lokasi',
    },
    emptyBpd: {
        title: 'Belum Ada Catatan BPD',
        body: 'BPD belum menerbitkan catatan pemeriksaan atau hasil musyawarah untuk proyek ini. Warga diajak aktif membantu pengawasan dengan Cek Spek.',
        action: 'Cek Spek di Lokasi',
    },
    emptyReports: {
        title: 'Belum Ada Laporan dari Warga',
        body: 'Belum ada warga yang mengirimkan laporan hasil cek spek lapangan. Warga diajak aktif memeriksa kesesuaian fisik proyek.',
        action: 'Mulai Cek Spek Sekarang',
    },
    callout: {
        title: 'Melihat Kejanggalan di Proyek Ini?',
        body: 'Bantu desa mengawasi volume & spesifikasi di lapangan. Laporan warga diverifikasi langsung oleh BPD untuk transparansi anggaran desa.',
        action: 'Mulai Cek Spek di Lokasi',
    },
    error: {
        title: 'Gagal Memuat Data Ulasan',
        body: 'Terjadi gangguan saat memuat data catatan BPD dan ulasan warga. Silakan coba beberapa saat lagi.',
        action: 'Coba Muat Ulang',
    },
    privacyNotice: 'Data pelapor dilindungi kerahasiaannya sesuai UU PDP dan UU No. 6/2014 tentang Desa.',
    close: 'Tutup',
} as const;

/** DESIGN.md §7 & §10: AppLayout sidebar groups, menu items, topbar controls, and PageHeader labels. */
export const appNav = {
    appName: 'Sonar Desa',
    breadcrumbAriaLabel: 'Jejak halaman',
    sidebar: {
        navAriaLabel: 'Navigasi aplikasi',
        openMenu: 'Buka menu navigasi',
        closeMenu: 'Tutup menu navigasi',
        collapse: 'Ciutkan navigasi',
        expand: 'Bentangkan navigasi',
        profileMenu: 'Menu akun',
        logout: 'Keluar',
        roleLabels: {
            desa: 'Pemerintah Desa',
            bpd: 'BPD',
            warga: 'Warga',
            pemda: 'Pemerintah Kabupaten',
        },
    },
    groups: {
        work: 'Pekerjaan',
        reporting: 'Pelaporan',
    },
    items: {
        summary: 'Ringkasan',
        projects: 'Proyek',
        uploadRab: 'Unggah RAB',
        bpdReview: 'Tinjauan BPD',
        citizenReports: 'Laporan warga',
        publicPage: 'Halaman publik',
        pemdaRecap: 'Rekap kabupaten',
        pemdaStandards: 'Katalog acuan',
        pemdaQueue: 'Antrean tanpa acuan',
    },
    topbar: {
        searchLabel: 'Cari proyek, desa, atau laporan',
        searchPlaceholder: 'Cari proyek, desa, atau laporan',
        periodLabel: 'Pilih periode anggaran',
        periods: [
            { value: 'all', label: 'Semua periode' },
            { value: '2026', label: 'TA 2026' },
            { value: '2025', label: 'TA 2025' },
        ],
        filter: 'Filter',
        notifications: 'Notifikasi',
        notificationsUnread: (count: number) => `Notifikasi (${count} baru)`,
    },
} as const;

/** DESIGN.md §9.2, §10, §14: Ringkasan desa (/desa) copy. */
export const desaSummary = {
    title: 'Ringkasan',
    description: 'Gambaran proyek desa, status pemeriksaan harga, dan hal yang perlu kamu tindak lanjuti hari ini.',
    uploadRabAction: 'Unggah RAB',
    viewPublicAction: 'Lihat halaman publik',
    kpi: {
        totalProjects: 'Total proyek',
        totalProjectsComparison: (published: number, draft: number) => `${published} terbit · ${draft} draf`,
        needsCheck: 'Proyek perlu dicek',
        needsCheckComparison: (inProgress: number) =>
            inProgress > 0 ? `Dari ${inProgress} dokumen RAB dalam proses` : 'Semua dokumen RAB sudah diperiksa',
        inReview: 'Dalam tinjauan BPD',
        inReviewComparison: (published: number) => `Dari ${published} proyek yang sudah terbit`,
        newReports: 'Laporan warga baru',
        newReportsComparison: 'Laporan Cek Spek aktif di desa',
        needsAttentionChip: 'Perlu dicek',
        allClearChip: 'Terpantau',
    },
    charts: {
        statusTitle: 'Status pemeriksaan harga',
        statusSubtitle: 'Perbandingan proyek siap/terbit terhadap proyek yang masih perlu pemeriksaan per jenis.',
        statusSeriesReady: 'Terbit / siap',
        statusSeriesPending: 'Perlu dicek / draf',
        statusSummaryLabel: 'Total proyek',
        statusSegments: [
            { value: 'all', label: 'Semua' },
            { value: 'ready', label: 'Terbit / siap' },
            { value: 'pending', label: 'Perlu dicek' },
        ],
        emptyTitle: 'Belum ada data grafik',
        emptyDescription: 'Grafik akan tampil otomatis setelah data proyek tersedia.',
        complianceTitle: 'Kesesuaian harga',
        complianceSubtitle: 'Proporsi proyek dan dokumen RAB berdasarkan status pemeriksaan saat ini.',
        complianceCenterLabel: 'Siap / terbit',
        complianceReady: 'Siap / terbit',
        complianceNeedsCheck: 'Perlu dicek',
        complianceDraft: 'Draf / membaca',
    },
    attention: {
        title: 'Proyek perlu perhatian',
        subtitle: 'Dokumen RAB menunggu koreksi dan proyek dalam tinjauan BPD.',
        viewAll: 'Lihat semua',
        emptyTitle: 'Semua proyek sudah tertangani',
        emptyDescription: 'Tidak ada dokumen RAB yang perlu diperiksa atau proyek dalam tinjauan BPD saat ini.',
        needsCheckMeta: (count: number) => `${count} baris kuning perlu diperiksa`,
        readFailedMeta: 'Dokumen belum terbaca otomatis',
        readingMeta: 'Sedang membaca dokumen RAB',
        readyMeta: 'Siap diterbitkan ke publik',
        inReviewMeta: 'Menunggu hasil tinjauan BPD',
        inReviewBadge: 'Dalam tinjauan BPD',
        unnamedDocument: 'Dokumen belum diberi nama',
    },
    activity: {
        title: 'Aktivitas terbaru',
        subtitle: 'Daftar proyek fisik terbaru beserta progres dan status publikasinya.',
        viewAll: 'Lihat semua',
        caption: 'Daftar aktivitas proyek fisik desa terbaru',
        emptyTitle: 'Belum ada proyek',
        emptyDescription: 'Proyek desa akan tampil di sini setelah RAB diunggah.',
        emptyFilteredTitle: 'Tidak ada hasil',
        emptyFilteredDescription: 'Coba kata kunci lain atau hapus filter.',
        clearFilter: 'Hapus filter',
        manageAction: 'Kelola proyek',
        columns: {
            project: 'Proyek fisik',
            fundSource: 'Sumber dana',
            progress: 'Progres fisik',
            status: 'Status',
            action: 'Aksi',
        },
        publishedBadge: 'Terbit',
        draftBadge: 'Draf',
        inReviewBadge: 'Tinjauan BPD',
        reviewedBadge: 'Ditinjau BPD',
        updatedPrefix: 'Terbit',
    },
} as const;

/** DESIGN.md §9.2, §9.3, §10: Halaman Proyek desa (/desa/projects). */
export const desaProjects = {
    title: 'Proyek',
    description: 'Daftar semua proyek desa beserta status pemeriksaannya. Pilih proyek untuk melihat rincian RAB.',
    addAction: 'Tambah proyek',
    searchLabel: 'Cari nama proyek atau sumber dana',
    searchPlaceholder: 'Cari proyek atau sumber dana',
    filters: {
        all: 'Semua',
        published: 'Terbit',
        draft: 'Draf',
        in_review: 'Dalam tinjauan BPD',
        reviewed: 'Ditinjau BPD',
    },
    tableTitle: 'Daftar proyek desa',
    tableCaption: 'Daftar semua proyek fisik desa beserta status pemeriksaan harga',
    columns: {
        project: 'Proyek',
        budget: 'Anggaran',
        priceCheck: 'Pemeriksaan harga',
        status: 'Status',
        action: 'Aksi',
    },
    manageAction: 'Kelola proyek',
    empty: {
        title: 'Belum ada proyek',
        description: 'Proyek desa akan tampil di sini setelah RAB diunggah.',
        action: 'Unggah RAB',
    },
    emptyFiltered: {
        title: 'Tidak ada hasil',
        description: 'Coba kata kunci lain atau hapus filter.',
        action: 'Hapus filter',
    },
} as const;

/** DESIGN.md §9.2, §9.3, §10: Halaman Tinjauan BPD (/bpd). */
export const bpdReview = {
    title: 'Tinjauan BPD',
    description: 'Proyek yang menunggu tinjauan BPD. Buka proyek, periksa temuan, lalu beri catatan atau setujui.',
    viewReportsAction: 'Lihat laporan warga',
    kpi: {
        totalPublished: 'Proyek terbit',
        totalPublishedComparison: 'Total proyek fisik yang diawasi BPD',
        inReview: 'Dalam tinjauan',
        inReviewComparison: (threshold: number) => `Mencapai ambang ${threshold} pelapor selisih`,
        unreadReports: 'Laporan belum dibuka',
        unreadReportsComparison: 'Laporan Cek Spek warga yang perlu dibaca',
        aboveStandard: 'Item di atas standar',
        aboveStandardComparison: 'Total item RAB melebihi standar harga kabupaten',
    },
    filters: {
        all: 'Semua',
        in_review: 'Dalam tinjauan',
        unread: 'Laporan baru',
        above_standard: 'Di atas standar',
        reviewed: 'Ditinjau',
    },
    tableTitle: 'Antrean proyek dalam tinjauan',
    tableSubtitle: 'Pilih proyek untuk memeriksa temuan harga, laporan warga, dan mencatat hasil tinjauan.',
    tableCaption: 'Daftar proyek desa dalam antrean tinjauan BPD',
    columns: {
        project: 'Proyek',
        status: 'Status tinjauan',
        priceCheck: 'Pemeriksaan harga',
        reports: 'Laporan selisih',
        action: 'Aksi',
    },
    giveNoteAction: 'Beri catatan',
    selectedBadge: 'Dipilih',
    statusNone: 'Terpantau',
    statusInReview: 'Dalam tinjauan',
    statusReviewed: 'Ditinjau',
    detail: {
        findingsTitle: 'Temuan & keputusan tinjauan',
        findingsSubtitle: 'Periksa rincian harga di atas standar, lalu catat hasil tinjauan resmi BPD.',
        openPublic: 'Buka halaman publik',
        openRab: 'Lihat dokumen RAB',
        openInbox: 'Buka kotak laporan warga',
        openCco: 'Lihat riwayat perubahan',
        aboveStandardHeading: 'Item di atas standar harga',
        aboveStandardEmpty: 'Tidak ada item di atas standar harga pada proyek ini.',
        decisionHeading: 'Catat hasil tinjauan BPD',
        decisionNotice: 'Catatan hasil tinjauan akan tampil di halaman publik proyek setelah disimpan.',
        outcomeLabel: 'Hasil tinjauan',
        noteLabel: 'Catatan resmi BPD',
        notePlaceholder: 'Tuliskan ringkasan hasil pengecekan lapangan dan tindak lanjut yang disepakati.',
        submitNote: 'Beri catatan',
        submittingNote: 'Menyimpan catatan...',
        historyHeading: 'Arsip tinjauan sebelumnya',
        addFollowUpAction: 'Tambah catatan lanjutan',
        followUpDialogTitle: 'Tambah catatan lanjutan BPD',
        followUpNoteLabel: 'Catatan lanjutan',
        followUpSubmit: 'Simpan catatan lanjutan',
        ccoDialogTitle: 'Riwayat perubahan proyek (CCO)',
        ccoEmpty: 'Belum ada perubahan data proyek.',
        cancel: 'Batal',
        close: 'Tutup',
    },
    empty: {
        title: 'Belum ada proyek',
        description: 'Proyek desa akan tampil di sini setelah RAB diunggah.',
    },
    emptyFiltered: {
        title: 'Tidak ada hasil',
        description: 'Coba kata kunci lain atau hapus filter.',
        action: 'Hapus filter',
    },
} as const;

/** DESIGN.md §10 & §14: Halaman proyek publik warga (/p/{slug}). */
export const publicProject = {
    backToVillage: 'Daftar proyek desa',
    share: 'Bagikan',
    shareCopied: 'Tautan proyek berhasil disalin.',
    shareFailed: 'Tautan belum bisa disalin.',
    purpose: 'Kamu bisa membaca rincian RAB (Rencana Anggaran Biaya), standar harga, dan hasil pengawasan proyek ini.',
    totalBudgetLabel: 'Total anggaran di RAB',
    sourcePrefix: 'Dibaca otomatis, diperiksa Pemerintah Desa ·',
    summaryTerms: {
        location: 'Lokasi',
        type: 'Jenis pekerjaan',
        fundSource: 'Sumber dana',
        progress: 'Progres fisik',
        measurements: 'Ukuran di RAB',
    },
    bpdStatusGlossary:
        'BPD (Badan Permusyawaratan Desa) meninjau proyek bila warga melaporkan selisih kondisi di lokasi.',
    itemsHeading: 'Rincian anggaran belanja (RAB)',
    itemsSubtitle: 'Setiap harga dibandingkan dengan standar harga resmi kabupaten.',
    filters: {
        all: 'Semua',
        above_standard: 'Di atas standar',
        within_standard: 'Sesuai',
        no_reference: 'Tanpa acuan',
    },
    itemsEmptyTitle: 'Tidak ada item di kategori ini',
    itemsEmptyDescription: 'Pilih filter "Semua" untuk melihat seluruh rincian anggaran proyek ini.',
    clearFilter: 'Hapus filter',
    progressHeading: 'Foto perkembangan di lokasi',
    progressEmptyTitle: 'Belum ada foto perkembangan',
    progressEmptyDescription: 'Foto progres lapangan dari Pemerintah Desa akan tampil di sini.',
    ctaPrimary: 'Cek Spek di lokasi',
    ctaHeading: 'Bantu cek kondisi proyek di lapangan',
    ctaDescription:
        'Cocokkan ukuran fisik di lokasi dengan RAB. Laporanmu masuk ke BPD (Badan Permusyawaratan Desa) dan namamu tidak ditampilkan ke publik.',
    bpdArchiveHeading: 'Catatan resmi BPD',
    bpdPublishedNotice: (year: number) =>
        `Data proyek ini diterbitkan oleh BPD berdasarkan Berita Acara Musyawarah Desa TA ${year}.`,
} as const;

/** DESIGN.md §8.18, §9.2, §9.3, §10: Halaman Laporan warga BPD (/bpd/reports). */
export const bpdReports = {
    title: 'Laporan warga',
    description: 'Laporan pengecekan lapangan dari warga. Periksa bukti lalu kirim tanggapan resmi BPD.',
    backToReviewAction: 'Tinjauan BPD',
    backToListAction: 'Kembali ke daftar',
    kpi: {
        totalReports: 'Total laporan',
        totalReportsComparison: 'Semua laporan warga yang sudah masuk',
        unread: 'Belum dibuka',
        unreadComparison: 'Laporan baru yang belum dibaca BPD',
        unreadAllRead: 'Semua laporan sudah dibuka',
        unreadAllReadComparison: 'Tidak ada laporan baru yang tertinggal',
        pending: 'Menunggu verifikasi',
        pendingComparison: 'Belum ditentukan valid atau tidak valid',
        verified: 'Sudah diverifikasi',
        verifiedComparison: (valid: number, invalid: number) => `${valid} valid · ${invalid} tidak valid`,
        newChip: 'Baru',
        pendingChip: 'Menunggu',
    },
    listTitle: 'Laporan warga',
    projectSelectLabel: 'Filter proyek',
    allProjectsOption: (count: number) => `Semua proyek (${count})`,
    searchLabel: 'Cari laporan warga',
    searchPlaceholder: 'Cari nama atau isi laporan',
    filters: {
        all: 'Semua',
        new: 'Baru',
        pending: 'Menunggu',
        valid: 'Valid',
        invalid: 'Tidak valid',
    },
    status: {
        new: 'Baru',
        pending: 'Menunggu verifikasi',
        pendingShort: 'Menunggu',
        valid: 'Valid',
        invalid: 'Tidak valid',
        clustered: 'Laporan berdekatan',
    },
    detail: {
        clusterNotice:
            'Dikirim berdekatan waktu dan lokasi dengan laporan lain di proyek ini. Periksa bukti foto dengan teliti.',
        justNow: 'Baru saja',
        gpsDistance: (meters: string) => `${meters} m dari lokasi proyek`,
        openPublic: 'Lihat halaman publik',
        openRab: 'Dokumen RAB asli',
        noNoteFallback: 'Mengirim hasil pengecekan fisik dari lokasi proyek.',
        measurementsHeading: 'Perbandingan ukuran lapangan dan RAB',
        rabPrefix: 'RAB:',
        measuredPrefix: 'Hasil ukur:',
        photosHeading: (count: number) => `Foto bukti lapangan (${count})`,
        photoLabel: (position: number) => `Foto ${position}`,
        uploadedAtPrefix: 'Diunggah:',
        bpdSenderLabel: (villageName: string) => `BPD ${villageName}`,
        verifiedValidSentence: (verifiedAt: string | null) =>
            verifiedAt
                ? `Laporan ini sudah dinyatakan valid pada ${verifiedAt}.`
                : 'Laporan ini sudah dinyatakan valid oleh BPD.',
        verifiedInvalidSentence: (verifiedAt: string | null, reason: string | null) => {
            const base = verifiedAt
                ? `Laporan ini ditandai tidak valid pada ${verifiedAt}.`
                : 'Laporan ini ditandai tidak valid oleh BPD.';
            return reason ? `${base} Alasan: ${reason}.` : base;
        },
        replySentSentence: 'Balasan resmi BPD sudah dikirim ke pelapor.',
        verdictQuestion: 'Tentukan hasil verifikasi laporan ini',
        verdictHelp:
            'Pilih "Tandai valid" bila foto dan ukuran sesuai kondisi lapangan, atau "Tandai tidak valid" bila duplikat atau tidak relevan.',
        markValid: 'Tandai valid',
        markInvalid: 'Tandai tidak valid',
        confirmValidText: 'Nyatakan laporan ini valid? Pilihan ini tidak bisa diubah kembali.',
        confirmValidAction: 'Ya, tandai valid',
        quickTemplatesHeading: 'Contoh tanggapan cepat',
        replyLabel: 'Catatan balasan resmi BPD',
        replyPlaceholder: 'Tulis tanggapan resmi BPD untuk warga...',
        replyDisabledReason: 'Tulis minimal 3 karakter untuk mengirim balasan.',
        replySubmit: 'Kirim balasan',
        cancel: 'Batal',
        closePreview: 'Tutup pratinjau',
        prevPhoto: 'Foto sebelumnya',
        nextPhoto: 'Foto berikutnya',
        invalidateDialogTitle: 'Tandai laporan tidak valid',
        invalidateDialogBody: (reporterName: string) =>
            `Pilih atau tulis alasan mengapa laporan dari ${reporterName} ditandai tidak valid. Keputusan ini tidak bisa dibatalkan.`,
        invalidateReasonLabel: 'Alasan (wajib)',
        invalidateReasonPlaceholder: 'Contoh: Foto tidak memperlihatkan lokasi proyek...',
        invalidateConfirm: 'Konfirmasi tidak valid',
        invalidReasonPresets: ['Foto tidak relevan', 'Bukan proyek ini', 'Duplikat'] as const,
        quickReplyTemplates: [
            {
                title: 'Terima & cek lokasi',
                subtitle: 'Jadwalkan pengecekan fisik bersama Pemdes',
                text: 'Terima kasih atas laporan pengecekan lapangan Anda. BPD sudah menerima bukti foto dan menjadwalkan pengecekan fisik bersama Pemerintah Desa.',
            },
            {
                title: 'Masuk bahasan BPD',
                subtitle: 'Catat sebagai bahan tinjauan resmi',
                text: 'Laporan dan hasil ukur lapangan ini dinyatakan valid dan dicatat sebagai bahan tinjauan resmi BPD.',
            },
            {
                title: 'Sesuai rencana anggaran',
                subtitle: 'Konfirmasi ukuran sudah sesuai dokumen',
                text: 'Terima kasih atas partisipasinya. Hasil pengukuran lapangan sudah sesuai dengan rencana pekerjaan pada dokumen proyek.',
            },
            {
                title: 'Minta foto lebih jelas',
                subtitle: 'Titik ukur belum terlihat jelas di foto',
                text: 'Foto bukti belum memperlihatkan titik pengukuran secara jelas. Silakan kirim laporan baru dari lokasi proyek bila diperlukan.',
            },
        ] as const,
        feedback: {
            validated: 'Laporan warga berhasil ditandai valid.',
            invalidated: 'Laporan warga ditandai tidak valid.',
            replied: 'Balasan resmi BPD berhasil dikirim ke pelapor.',
        },
    },
    empty: {
        title: 'Belum ada laporan',
        description: 'Laporan dari warga akan muncul di sini.',
        action: 'Kembali ke Tinjauan BPD',
    },
    emptyFiltered: {
        title: 'Tidak ada hasil',
        description: 'Coba kata kunci lain atau hapus filter.',
        action: 'Hapus filter',
    },
} as const;

/** DESIGN.md §§8.8-8.10, §9.2, §9.3, §9.5: Halaman Periksa rincian RAB (/audits/{id}). */
export const auditReview = {
    title: 'Periksa rincian RAB',
    description:
        'Cocokkan setiap baris yang ditandai dengan dokumen asli. Pilih Sudah benar atau perbaiki datanya, lalu terbitkan.',
    sourceLabels: {
        ocr: 'Dibaca otomatis',
        demo_sample: 'Contoh RAB',
        upload: 'Unggah berkas',
    },
    fileCard: {
        replaceAction: 'Ganti berkas',
        replacingAction: 'Mengunggah...',
        deleteAction: 'Hapus berkas',
        deletingAction: 'Menghapus...',
        deleteDialogTitle: 'Hapus dokumen RAB ini?',
        deleteDialogBody: (fileName: string) =>
            `Dokumen "${fileName}" beserta draf pemeriksaannya akan dihapus dan tidak bisa dikembalikan.`,
        deleteDialogConfirm: 'Hapus berkas',
    },
    totalCheck: {
        title: 'Ringkasan total anggaran',
        subtitle: 'Bandingkan total tertulis di dokumen RAB dengan jumlah seluruh baris rincian.',
        writtenTotal: 'Total di dokumen',
        calculatedTotal: 'Jumlah semua baris',
        diff: 'Selisih',
        matchBadge: 'Sesuai',
        diffBadge: 'Ada selisih',
        ackConfirmedBadge: 'Sudah dikonfirmasi',
        ackLabel: 'Saya sudah memeriksa selisih total ini',
        ackSaving: 'Menyimpan...',
    },
    progress: {
        label: (checked: number, total: number) => `${checked} dari ${total} baris sudah diperiksa`,
        allDone: (total: number) => `${total} dari ${total} baris sudah diperiksa`,
    },
    filters: {
        all: 'Semua',
        needs_check: 'Perlu dicek',
        above_standard: 'Di atas standar',
        within_standard: 'Sesuai',
        no_reference: 'Tanpa acuan',
    },
    toolbar: {
        addRow: 'Tambah baris',
    },
    columns: {
        no: 'No',
        description: 'Uraian',
        volumeUnit: 'Vol / sat',
        unitPrice: 'Harga satuan',
        subtotal: 'Subtotal',
        status: 'Status',
        action: 'Aksi',
    },
    pagination: {
        showing: (start: number, end: number, total: number) => `Menampilkan ${start}-${end} dari ${total}`,
        previous: 'Sebelumnya',
        next: 'Berikutnya',
    },
    row: {
        inspect: 'Periksa',
        closeInspect: 'Tutup',
        noStandardPrice: 'Belum ada standar harga untuk item ini',
        standardPricePrefix: 'Standar harga:',
        checkedBadge: 'Sudah diperiksa',
        panelProblemHeading: 'Apa yang perlu dicek',
        panelActionHeading: 'Pilih tindakan',
        panelActionHelper: 'Pilih "Sudah benar" bila angkanya sama dengan dokumen asli.',
        confirmCorrect: 'Sudah benar',
        editData: 'Koreksi data',
        deleteRow: 'Hapus baris',
        nextNeedsCheck: 'Baris berikutnya',
        multiplicationMismatch: (vol: string, unitPrice: string, expected: string, written: string) =>
            `Hitungan tidak cocok. ${vol} × ${unitPrice} = ${expected}, tetapi di dokumen tertulis ${written}. Cocokkan dengan dokumen asli.`,
        genericNeedsCheck:
            'Angka atau uraian baris ini perlu dicocokkan dengan dokumen RAB asli sebelum proyek diterbitkan.',
        checkedDetail:
            'Baris ini sudah dicocokkan dengan dokumen asli. Kamu tetap bisa mengoreksi atau menghapusnya bila perlu.',
        deleteDialogTitle: 'Hapus baris ini?',
        deleteDialogBody: (name: string) => `Baris "${name}" akan dihapus dan tidak bisa dikembalikan.`,
        deleteDialogConfirm: 'Hapus baris',
        cancel: 'Batal',
    },
    stickyBar: {
        summaryLabel: 'Jumlah rincian belanja',
        rowsCount: (count: number) => `${count} baris`,
        publishAction: 'Lanjut terbitkan proyek',
        publishBpdAction: 'Terbitkan ke Publik (Jalur Musdes)',
        manageAction: 'Kelola proyek fisik',
        publishedNotice: 'Proyek sudah diterbitkan ke halaman warga.',
        readyNotice: 'Semua baris sudah diperiksa.',
        blockNeedsCheck: (count: number) => `Periksa ${count} baris dulu sebelum diterbitkan. Sisa ${count}.`,
        blockUnacknowledgedDiff: 'Centang konfirmasi selisih total dulu sebelum diterbitkan.',
        blockNoItems: 'Tambahkan minimal satu baris belanja dulu sebelum diterbitkan.',
        blockReading: 'Dokumen sedang dibaca otomatis. Tunggu sebentar.',
        blockReadFailed: 'Dokumen belum terbaca. Coba baca ulang atau isi manual.',
        blockDefault: 'Lengkapi pemeriksaan dulu sebelum diterbitkan.',
    },
    empty: {
        noItemsTitle: 'Belum ada baris belanja RAB',
        noItemsDescription: 'Tambahkan baris belanja secara manual atau unggah ulang berkas RAB.',
        filteredTitle: 'Tidak ada hasil',
        filteredDescription: 'Coba kata kunci lain atau hapus filter.',
        filteredAction: 'Hapus filter',
        allCheckedTitle: 'Semua baris sudah diperiksa',
        allCheckedDescription: 'Kamu bisa melanjutkan untuk menerbitkan proyek.',
        allCheckedAction: 'Lanjut terbitkan proyek',
    },
} as const;

/** DESIGN.md §§8.12-8.16, §9.2, §9.3, §9.5: Halaman Detail proyek desa (/desa/projects/{id}). */
export const projectManage = {
    breadcrumbParent: 'Proyek',
    description: 'Rincian anggaran, perbandingan dengan standar harga, dan laporan warga untuk proyek ini.',
    statusPublished: 'Terbit',
    statusDraft: 'Draf',
    statusInReview: 'Dalam tinjauan BPD',
    statusReviewed: 'Ditinjau BPD',
    yearPrefix: 'Tahun',
    actions: {
        printQr: 'Cetak poster QR',
        viewPublic: 'Lihat halaman publik',
        deleteDraft: 'Hapus draf proyek',
        moreActions: 'Aksi lainnya',
    },
    deleteDraftDialog: {
        title: 'Hapus draf proyek ini?',
        body: (name: string) => `Draf proyek "${name}" akan dihapus dan tidak bisa dikembalikan.`,
        confirm: 'Hapus draf proyek',
        cancel: 'Batal',
    },
    freezeNotice: {
        title: 'Perubahan proyek dibekukan selama dalam tinjauan BPD',
        body: 'Proyek ini sedang dalam tinjauan BPD. Perubahan item belanja RAB, ukuran Cek Spek, dan lokasi GPS dibekukan sementara sampai tinjauan selesai. Pembaruan progres fisik dan foto lapangan tetap bisa dilakukan.',
    },
    tabs: {
        ariaLabel: 'Bagian detail proyek',
        progress: 'Progres dan foto',
        items: 'Item RAB',
        measurements: 'Ukuran Cek Spek',
        gps: 'Lokasi GPS',
        changes: 'Riwayat',
    },
    progress: {
        title: 'Pembaruan progres dan foto lapangan',
        subtitle: 'Unggah foto dokumentasi lapangan dan perbarui persentase capaian pekerjaan.',
        tipsHeading: 'Panduan unggah foto',
        tipsBody: 'Unggah 1 sampai 5 foto. Foto jelas, siang hari, memperlihatkan pekerjaan.',
        currentSavedLabel: 'Progres tersimpan saat ini',
        sliderLabel: 'Persentase progres',
        sliderStart: 'Mulai',
        sliderEnd: 'Selesai',
        decreaseHeading: 'Alasan penurunan progres',
        decreaseHint: (from: number, to: number) =>
            `Progres turun dari ${from}% ke ${to}%. Tulis alasan penurunan agar perubahan ini tercatat di riwayat warga.`,
        decreasePlaceholder: 'Contoh: Koreksi pengukuran ulang konsultan pengawas',
        dropzoneLabel: 'Foto dokumentasi lapangan',
        dropzoneHint: '1 sampai 5 foto, JPG atau PNG, maksimal 5 MB',
        statusUnchanged: 'Belum ada perubahan',
        statusUnsaved: 'Ada perubahan yang belum disimpan',
        disabledNeedPhoto: 'Pilih minimal 1 foto untuk menyimpan',
        disabledNeedReason: 'Tulis alasan penurunan progres untuk menyimpan',
        submit: 'Simpan progres dan foto',
        submitting: 'Menyimpan...',
        savedNotice: (pct: number, photoCount: number) => `Progres ${pct}% dan ${photoCount} foto tersimpan.`,
        closeNotice: 'Tutup pemberitahuan',
        galleryTitle: 'Galeri foto dokumentasi',
        galleryEmptyTitle: 'Belum ada foto',
        galleryEmptyDescription: 'Foto lapangan akan tampil di sini setelah diunggah.',
        galleryEmptyAction: 'Unggah foto',
    },
    gps: {
        title: 'Titik lokasi proyek (GPS)',
        subtitle: 'Titik lokasi dipakai untuk memeriksa apakah warga mengirim Cek Spek dari sekitar lokasi proyek.',
        tipsHeading: 'Panduan titik lokasi',
        tipsBody:
            'Pastikan koordinat berada tepat di lokasi pekerjaan fisik. Perubahan lokasi akan tercatat di riwayat.',
        latLabel: 'Latitude',
        lngLabel: 'Longitude',
        reasonLabel: 'Alasan perubahan lokasi',
        reasonPlaceholder: 'Contoh: Penyesuaian patok lokasi setelah musyawarah',
        openMaps: 'Buka di Google Maps',
        disabledNeedReason: 'Tulis alasan perubahan lokasi untuk menyimpan',
        disabledFrozen: 'Perubahan dibekukan selama tinjauan BPD',
        submit: 'Simpan koordinat baru',
        submitting: 'Menyimpan...',
    },
} as const;

/** PRD-Fitur-Pemda (SD-PEMDA) & DESIGN.md §§7-10: Halaman Pemerintah Kabupaten (/pemda, /pemda/acuan, /pemda/tanpa-acuan). */
export const pemda = {
    yearLabel: 'Tahun anggaran',
    demoReadOnlyTitle: 'Mode demo baca-saja',
    demoReadOnlyBody:
        'Di mode demo Pemda, kamu dapat menelusuri seluruh data tetapi tidak dapat menambah, mengubah, atau menghapus katalog acuan harga.',
    recap: {
        title: 'Rekap kabupaten',
        description: (regency: string, year: number) =>
            `Pantau keterbukaan anggaran desa, temuan harga di atas acuan, dan status tinjauan BPD di Kabupaten ${regency} tahun ${year}.`,
        openQueueAction: 'Antrean tanpa acuan',
        openStandardsAction: 'Kelola katalog acuan',
        kpi: {
            villagesPublished: 'Desa sudah terbit',
            villagesPublishedComparison: (published: number, total: number) =>
                `Dari ${total} desa terdaftar (${published} sudah menerbitkan proyek)`,
            aboveStandard: 'Item di atas acuan',
            aboveStandardComparison: 'Baris RAB terbit yang melebihi harga standar kabupaten',
            noReference: 'Item tanpa acuan',
            noReferenceComparison: 'Belum punya harga pembanding di katalog kabupaten',
            inReview: 'Dalam tinjauan BPD',
            inReviewComparison: 'Proyek desa yang sedang ditinjau oleh BPD',
        },
        districtsTitle: 'Ringkasan per kecamatan',
        districtsSubtitle: 'Klik kecamatan untuk menyaring daftar desa di bawahnya.',
        districtsAll: 'Semua kecamatan',
        districtsColumns: {
            district: 'Kecamatan',
            villages: 'Desa terbit',
            aboveStandard: 'Di atas acuan',
            inReview: 'Tinjauan BPD',
        },
        villagesTitle: 'Daftar desa',
        villagesSubtitle: 'Rincian proyek terbit, catatan harga, dan laporan warga per desa.',
        searchPlaceholder: 'Cari nama desa atau kecamatan',
        filterAll: 'Semua desa',
        filterAttention: 'Perlu perhatian',
        filterUnpublished: 'Belum terbit',
        villagesColumns: {
            village: 'Desa',
            published: 'Proyek terbit',
            priceNotes: 'Catatan harga',
            bpdStatus: 'Tinjauan & laporan',
            action: 'Aksi',
        },
        publishedBadge: (count: number) => `${count} terbit`,
        unpublishedBadge: 'Belum terbit',
        aboveStandardChip: (count: number) => `${count} di atas acuan`,
        noReferenceChip: (count: number) => `${count} tanpa acuan`,
        withinStandardChip: 'Sesuai acuan',
        inReviewChip: (count: number) => `${count} ditinjau BPD`,
        mismatchReportersChip: (count: number) => `${count} pelapor berbeda`,
        openPublicVillage: 'Lihat halaman desa',
        emptyVillagesTitle: 'Belum ada data desa',
        emptyVillagesDescription: 'Desa di kabupaten ini akan tampil di sini setelah terdaftar.',
        emptyFilteredTitle: 'Tidak ada desa yang cocok',
        emptyFilteredDescription: 'Coba ubah kata kunci pencarian atau pilih semua kecamatan.',
        resetFilter: 'Hapus filter',
    },
    standards: {
        title: 'Katalog acuan harga',
        description: (regency: string, year: number) =>
            `Kelola daftar harga standar material dan upah Kabupaten ${regency} untuk tahun ${year} sebagai acuan pemeriksaan RAB desa.`,
        addAction: 'Tambah acuan harga',
        copyYearAction: 'Salin dari tahun lain',
        searchPlaceholder: 'Cari kode, nama material, satuan, atau sumber rujukan',
        fallbackTitle: (year: number) => `Belum ada acuan harga untuk tahun ${year}`,
        fallbackBody: (fallbackYear: number, year: number) =>
            `Katalog tahun ${year} masih kosong. Kamu dapat menyalin seluruh acuan dari tahun ${fallbackYear} lalu menyesuaikan harganya.`,
        fallbackCopyAction: (fallbackYear: number) => `Salin dari tahun ${fallbackYear}`,
        countChip: (count: number) => `${count} acuan`,
        columns: {
            code: 'Kode',
            name: 'Uraian & rujukan',
            unit: 'Satuan',
            price: 'Harga acuan',
            usage: 'Dipakai RAB',
            action: 'Aksi',
        },
        usageCount: (count: number) => `${count} baris`,
        unusedLabel: 'Belum dipakai',
        editAction: 'Ubah',
        deleteAction: 'Hapus',
        cannotDeleteHint: 'Dipakai RAB desa',
        emptyTitle: 'Belum ada acuan harga',
        emptyDescription: 'Tambahkan acuan harga baru atau salin dari katalog tahun sebelumnya.',
        emptyFilteredTitle: 'Tidak ada acuan yang cocok',
        emptyFilteredDescription: 'Coba kata kunci lain untuk mencari kode atau nama material.',
        resetFilter: 'Hapus pencarian',
        form: {
            createTitle: 'Tambah acuan harga',
            editTitle: 'Ubah acuan harga',
            codeLabel: 'Kode acuan (wajib)',
            codePlaceholder: 'Contoh: MAT-001',
            nameLabel: 'Nama barang atau upah (wajib)',
            namePlaceholder: 'Contoh: Semen Portland 50 kg',
            unitLabel: 'Satuan (wajib)',
            unitPlaceholder: 'Contoh: sak, m3, OH',
            priceLabel: 'Harga acuan dalam Rupiah (wajib)',
            pricePlaceholder: 'Contoh: 78000',
            sourceRefLabel: 'Sumber rujukan (wajib)',
            sourceRefPlaceholder: 'Contoh: Perbup SSH Kab. Gianyar 2026',
            cancel: 'Batal',
            saveCreate: 'Simpan acuan',
            saveEdit: 'Simpan perubahan',
            saving: 'Menyimpan...',
        },
        deleteDialog: {
            title: 'Hapus acuan harga ini?',
            body: (code: string, name: string) =>
                `Acuan "${code} — ${name}" akan dihapus dari katalog tahun ini dan tidak bisa dikembalikan.`,
            cancel: 'Batal',
            confirm: 'Hapus acuan',
        },
        copyDialog: {
            title: 'Salin katalog dari tahun lain',
            body: (toYear: number) =>
                `Seluruh acuan harga yang belum ada kodenya di tahun ${toYear} akan disalin dari tahun sumber pilihanmu.`,
            fromYearLabel: 'Salin dari tahun',
            cancel: 'Batal',
            confirm: 'Salin katalog',
            copying: 'Menyalin...',
        },
    },
    queue: {
        title: 'Antrean tanpa acuan',
        description: (regency: string, year: number) =>
            `Daftar uraian RAB desa di Kabupaten ${regency} tahun ${year} yang belum punya harga pembanding di katalog acuan.`,
        openStandardsAction: 'Buka katalog acuan',
        tabOpen: 'Belum ada acuan',
        tabCovered: 'Sudah dibuatkan acuan',
        searchPlaceholder: 'Cari nama uraian, satuan, atau nama desa',
        columns: {
            item: 'Uraian & satuan',
            spread: 'Cakupan desa',
            median: 'Harga tengah desa',
            action: 'Aksi',
        },
        villageCount: (villages: number, items: number) => `${villages} desa · ${items} baris RAB`,
        medianUnavailable: 'Satuan beragam',
        createStandardAction: 'Buat acuan',
        coveredBadge: 'Sudah ada acuan',
        emptyOpenTitle: 'Semua uraian sudah punya acuan',
        emptyOpenDescription: 'Tidak ada baris RAB tanpa harga pembanding untuk tahun ini.',
        emptyCoveredTitle: 'Belum ada uraian yang ditandai tercakup',
        emptyCoveredDescription: 'Uraian yang baru dibuatkan acuan harganya akan tampil di tab ini.',
        emptyFilteredTitle: 'Tidak ada uraian yang cocok',
        emptyFilteredDescription: 'Coba kata kunci lain atau hapus pencarian.',
        resetFilter: 'Hapus pencarian',
        createDialog: {
            title: 'Buat acuan harga dari antrean',
            subtitle: (sampleName: string, villages: number) =>
                `Diisi otomatis dari uraian "${sampleName}" yang muncul di ${villages} desa. Lengkapi kode dan sumber rujukan.`,
        },
    },
} as const;
