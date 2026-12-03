# Modul Pemda (Peran Pemerintah Kabupaten)

- **Owner:** Dev 2 (Backend)
- **Spec:** `docs/prd/PRD-Fitur-Pemda.pdf` (Epic `SD-PEMDA`, DP1–DP13)
- **Tanggung jawab:**
  - `RegencyVillages` — satu-satunya Action yang melepas global scope `village` untuk akses lintas desa dalam satu kabupaten (`DP2`).
  - `BlockDemoPemdaWrites` (`pemda.write`) — menolak semua request tulis dari akun demo Pemda di backend (`DP10`).
  - `PemdaRecapController` + `BuildRegencyRecap` — rekap kabupaten per kecamatan & per desa (`GET /pemda`).
  - `PemdaStandardController` + `CopyCatalogToYear` — katalog acuan harga per tahun (`GET/POST/PATCH/DELETE /pemda/acuan`).
  - `PemdaQueueController` + `BuildNoReferenceQueue` — antrean item tanpa acuan lintas desa + median antar-desa (`GET /pemda/tanpa-acuan`).
