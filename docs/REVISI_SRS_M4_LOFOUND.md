# Catatan Revisi Final SRS M4 — LoFound

**Dokumen Acuan:** [Kelompok 1_SRS (`SRS-RKPL-LOFOUND-001` v1.0)](https://docs.google.com/document/d/1HpCRQ04WpFMqtD0r86iQzexaRcOVxmVd6UFXBrn-wFI/edit)  
**Basis Pembanding:** Implementasi aktual aplikasi LoFound (`lofound-app`) per 30 November 2026.

---

## Ringkasan Status Keselarasan

### Sudah Sinkron di SRS M4
- **11 Entitas Data (`Bab 3.5`):** `users`, `audit_logs`, `stasiun`, `kategori_barang`, `laporan_barang_hilang`, `detail_barang_hilang` (multi-barang 1–5 item), `riwayat_laporan`, `barang_temuan` (`ciri_kunci` & `secret`), `pencocokan_kandidat`, `klaim_verifikasi`, dan `bast_pengambilan`.
- **Atribut & Aturan Master (`BR-12`–`BR-14`):** `retention_days`, `shippable`, `active` (*soft deactivation*).
- **Kerapian Dokumen (`Bab 3.1`–`3.6`):** Placeholder kosong, typo LaTeX `NFR-PERF-01`, typo `NFR-SEC-01`, dan rujukan `3.6` sudah diperbaiki.

---

## Daftar Revisi yang Disarankan

### 1. [PRIORITAS TINGGI] Katalog Barang Temuan vs Papan Transparansi Publik (`FR-02`, `BR-02`, `BR-07`, `4.1`)

- **Lokasi:**
  - Bab `3.1` (`FR-02`)
  - Bab `3.4` (`BR-02`, `BR-07`)
  - Bab `4.1` (relasi `UC-09` dan `UC-02`)
- **Kondisi di SRS Saat Ini:**
  - `FR-02` masih menulis sistem menyediakan *"katalog terpusat untuk menampilkan daftar barang temuan yang belum diklaim beserta papan transparansi publik"*.
  - `BR-02` mewajibkan login untuk melihat katalog tersebut.
  - `4.1` menulis `UC-09` memperluas (`«extend»`) `UC-02` (*penelusuran katalog barang temuan*).
- **Kondisi di Aplikasi:**
  - Demi keamanan (*Blind Verification*), **katalog barang temuan belum diklaim tidak dibuka ke publik**. Kandidat hanya muncul di halaman laporan penumpang setelah dicocokkan CS.
  - Beranda menampilkan **Papan Transparansi Publik** (metrik kinerja & riwayat barang yang sudah kembali secara anonim) dan **dapat diakses tanpa login**.
- **Saran Teks Revisi (Siap Tempel):**
  - **`FR-02`:** *"Sistem harus menyediakan Papan Transparansi Publik yang menampilkan metrik kinerja layanan (Return Rate, total barang kembali) serta riwayat pengembalian barang yang disamarkan identitasnya tanpa mengekspos katalog barang gudang yang belum diklaim."*
  - **`BR-02`:** *"Pembuatan laporan kehilangan dan akses detail pelacakan/kandidat klaim hanya dapat dilakukan oleh pengguna yang telah login; Papan Transparansi Publik pada beranda dapat diakses oleh pengunjung tanpa login."*
  - **`BR-07`:** Hapus frasa *"dan terbuka kembali di katalog"*, ganti menjadi *"dan status barang kembali menjadi Tersimpan agar dapat dicocokkan ulang dengan laporan yang sesuai"*.
  - **`4.1`:** Ubah relasi `UC-09` agar terhubung dari alur pelacakan/kandidat (`UC-03` / `UC-05`), bukan penelusuran katalog `UC-02`.

---

### 2. [PRIORITAS TINGGI] Aturan Batas Pengajuan Klaim Online Maksimal 2× (`BR-05`, `UC-09`)

- **Lokasi:** Bab `3.4` (`BR-05`) dan tabel spesifikasi `UC-09` (`Bab 4.2`).
- **Kondisi di SRS Saat Ini:** Hanya mencantumkan *"Satu akun penumpang hanya dapat mengajukan 1 klaim aktif per barang temuan."*
- **Kondisi di Aplikasi:** Setelah **2 kali klaim ditolak**, pengajuan klaim online pada laporan tersebut dikunci permanen (`claimLimitReached`), tombol klaim dinonaktifkan, dan penumpang diarahkan melakukan verifikasi tatap muka di Posko CS stasiun terkait.
- **Saran Teks Revisi (Siap Tempel di `BR-05`):**
  - **Aturan:** *"Satu akun penumpang hanya dapat mengajukan 1 klaim aktif per barang temuan, serta dibatasi maksimal 2 kali pengajuan ulang klaim online apabila klaim sebelumnya ditolak."*
  - **Implikasi:** *"Sistem menolak klaim duplikat yang masih menunggu verifikasi dan mengunci pengajuan klaim online setelah 2 kali penolakan dengan mengarahkan penumpang verifikasi langsung di Posko CS."*

---

### 3. [PRIORITAS SEDANG] Integrasi Nyata Midtrans & Biteship (`EIR-04`, `EIR-05`, `4.1`)

- **Lokasi:** Bab `3.3` (`EIR-04`, `EIR-05`), Bab `3.1` (`FR-05`, `FR-09`), dan Bab `4.1`.
- **Kondisi di SRS Saat Ini:** Masih menyebut *"Simulated Payment Service"* dan *"Simulated Courier Service pada tahap prototipe"*, serta `FR-09` menyebut resi diinput manual oleh petugas.
- **Kondisi di Aplikasi:** Aplikasi sudah terintegrasi dengan **Midtrans Snap (Sandbox/Production)** beserta webhook pelunasan, serta **Biteship API** (cek tarif ongkir real-time, pembuatan order pengiriman, penerbitan nomor resi otomatis `waybill_id`, dan webhook status kurir).
- **Saran Teks Revisi:**
  - Sesuaikan `EIR-04` dan `EIR-05` dengan menyebut integrasi **Midtrans Snap (Sandbox)** dan **Biteship API** (dengan catatan tetap menggunakan mode *sandbox/test* selama tahap akademik sebelum produksi resmi KAI).
  - Pada `FR-09`, tambahkan bahwa nomor resi dapat diterbitkan otomatis dari integrasi kurir (Biteship) maupun diinput manual oleh Petugas Logistik setelah status bayar **Lunas**.

---

### 4. [PRIORITAS SEDANG] Penamaan Role & Pemisahan Petugas Logistik (`Bab 3.5` & `Bab 4.1`)

- **Lokasi:** Bab `3.5` (`users`) dan Bab `4.1` (daftar aktor).
- **Kondisi di SRS Saat Ini:**
  - Tabel `users` menulis nilai role: `penumpang, petugas_cs, admin_logistik, admin, kepala_stasiun`.
  - Bab `4.1` menyebut Petugas Logistik sebagai *"sub-peran operasional dari Petugas CS"*.
- **Kondisi di Aplikasi:** Role pada database dan middleware RBAC (`StaffRole`) terpisah tegas menjadi **`penumpang`**, **`cs`**, **`logistik`**, **`admin`**, dan **`kepala_stasiun`**.
- **Saran Teks Revisi:**
  - Samakan daftar nilai `role` di `Bab 3.5` menjadi `penumpang, cs, logistik, admin, kepala_stasiun` dan jelaskan pada `4.1` bahwa Petugas Logistik memiliki akun dan antarmuka operasional terpisah dari CS.

---

### 5. [OPSIONAL / PENYEMPURNAAN] Status Laporan, Format Kode, Ekspor `.xls`, & Fitur Tambahan

- **Status Laporan (`3.5` `laporan_barang_hilang`):**
  - Di SRS tertulis 6 status (`Diterima`, `Dalam Pencarian`, `Cocok Kandidat`, `Verifikasi`, `Selesai`, `Dibatalkan`).
  - Di aplikasi terdapat **11 status**: `diterima`, `pencarian`, `kandidat`, `ditinjau`, `perlu_info`, `ditolak`, `bast`, `dikirim`, `selesai`, `dibatalkan`, `kedaluwarsa`.
- **Format Kode Unik (`3.5`):**
  - SRS: `LPR-YYYYMM-XXXX`, `TMN-[KODE_STASIUN]-XXXX`, `KLM-YYYYMM-XXXX`, `BAST-YYYYMM-XXXX`.
  - Aplikasi: `LPD-YYYY-XXX`, `FND-XXXX`, `KLM-YYYY-XXX`, `BAST-YYYY-XXX`.
- **Format Unduhan Excel (`FR-10`):**
  - SRS menulis `.xlsx`, sedangkan aplikasi menghasilkan `.xls` (`Laporan_Eksekutif_LoFound_*.xls`).
- **Fitur Tambahan di Aplikasi yang Belum Tercatat di SRS:**
  - Penggabungan 2 laporan se-rute & se-tanggal (`merge`), reaktivasi laporan dibatalkan, konfirmasi kandidat tidak cocok oleh penumpang (`reject-candidates`), dan reset kata sandi via OTP.
