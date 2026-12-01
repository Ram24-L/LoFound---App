# Draft Presentasi RKPL — LoFound (Format 19 Slide Kelompok 4)

**Acuan Format:** `Kelompok4_RKPL_20261130_170758_0000.pdf` (19 Slide)  
**Sumber Data:** `Kelompok1_SRS_Revisi.docx` (Versi 1.1 — 30 November 2026) & Implementasi Aktual `https://lofound.web.id/`  
**Rekomendasi Palet Warna LoFound:** Biru Utama (`#318FB5` / `#18364A`), Aksen Coral (`#E5604F`), Latar Bersih (`#FFFFFF` / `#F6FAFC`) — menggantikan tema kuning Jelantara.

---

## Slide 1 — Cover
- **Judul Utama:** `LoFound`
- **Subjudul (1 kalimat):** `Perumusan Kebutuhan & Sistem Lost & Found Terpusat KAI Commuter yang Menyatukan Lima Peran dalam Satu Ekosistem Terstruktur`
- **Visual Background:** Foto/ilustrasi KRL Commuter Line / stasiun modern dengan overlay gelap lembut.
- **Footer — Disusun oleh: Kelompok 1**
  1. Ludmilla Riza Maharuni — `J0403251001`
  2. Cinta Asih Salaamina — `J0403251045`
  3. Dawam Raihan Zufar — `J0403251099`
  4. Muhammad Ramdhan Maulana — `J0403251110`
  5. Vezilatun Nisa — `J0403251134`
  6. Muhammad Faqih Husnan — `J0403251137`

---

## Slide 2 — Background & Objectives (Bagian 1)
**Header:** `Background & Objectives`  
**Subheader:** `SRS LoFound menjadi acuan kebutuhan yang terukur dan dapat ditelusuri untuk membangun layanan Lost & Found KRL yang aman dan transparan`

### Kolom Kiri — Tujuan Dokumen
SRS merumuskan kebutuhan sistem LoFound berdasarkan hasil elisitasi (kuesioner penumpang, observasi posko CS, dan studi regulasi UU PDP & SPM).
- **Tujuan Dokumen:**
  - Merumuskan kebutuhan sistem secara terukur dan dapat ditelusuri ke bukti elisitasi.
  - Menjadi acuan perancangan basis data, arsitektur, dan implementasi web responsif.
  - Menjadi dasar pemeriksaan kesesuaian antara kebutuhan (SRS), model (Use Case/ERD), dan prototipe.
- **Pembaca Dokumen:**
  - Dosen pengampu RKPL: mengevaluasi kelengkapan & ketertelusuran SRS.
  - Tim pengembang Kelompok 1: acuan perancangan & implementasi.
  - Pihak Operasional Stasiun (CS, Logistik, Kepala Stasiun): acuan alur kerja & parameter bisnis.
- **Isi Dokumen:**
  - Pendahuluan · Deskripsi Umum · Spesifikasi Kebutuhan · Pemodelan & Prototype · Ketertelusuran & Batasan Evaluasi.

### Kolom Kanan — Permasalahan Nyata & Urgensi
- **Highlight Angka:** **`7`** — *7 modul utama dirancang untuk mengatasi pencatatan semi-manual, pelacakan lambat, dan risiko klaim palsu*
- **Kondisi Saat Ini:** Database internal sudah terpusat, tetapi input laporan dan pencocokan masih semi-manual lewat petugas, belum ada pelacakan *real-time* bagi penumpang, dan pengambilan mengharuskan datang ke stasiun penyimpanan.
- **Masalah yang Diselesaikan:**
  - **Pelaporan & Antrean:** Pencatatan semi-manual memicu antrean di posko dan pencocokan lambat.
  - **Transparansi:** Penumpang tidak mendapat pembaruan status progres secara *real-time*.
  - **Keamanan & Privasi:** Publikasi foto barang temuan terbuka rawan klaim palsu dan pelanggaran UU PDP.
  - **Jarak Pengambilan:** Penumpang luar kota kesulitan mengambil barang di stasiun yang jauh.
- **Dampak:** Waktu tunggu verifikasi lama, beban kerja CS tinggi, dan barang temuan berisiko tertahan lama atau tidak terambil.
- **Catatan Kaki:** *Mengacu pada ISO/IEC/IEEE 29148:2018 · Platform web responsif (PWA)*

---

## Slide 3 — Background & Objectives (Bagian 2)
**Header:** `Background & Objectives`  
**Subheader:** `Ruang lingkup fungsi, solusi terpadu, 5 peran pengguna, dan batasan sistem LoFound`

### Kolom Kiri — Ruang Lingkup Fungsi (Alur 8 Kotak)
`Akun & RBAC (OTP)` → `Lapor Kehilangan (1-5 Item)` → `Input Temuan & Auto-Matching` → `Live Tracking (11 Status)` → `Klaim Buta & KTP (Maks. 2×)` → `Verifikasi CS & BAST QR` → `Ekspedisi Biteship & Midtrans` → `Master Data & Analitik`

### Kolom Kanan — Solusi yang Diusulkan
Sistem informasi terpusat berbasis web responsif (*mobile-first* penumpang & *desktop-first* staf) dengan *auto-matching*, *Blind Verification* (UU PDP), BAST QR, serta integrasi kurir dan pembayaran.

- **Pengguna (5 Role RBAC):**
  1. **Penumpang:** Lapor kehilangan, lacak status, ajukan klaim buta, pilih ambil di stasiun atau ekspedisi.
  2. **Petugas CS:** Catat barang temuan, verifikasi klaim *split-screen*, terbitkan & scan serah terima BAST QR.
  3. **Petugas Logistik:** Kelola dimensi paket, terbitkan resi/order Biteship, update pengiriman.
  4. **Administrator Sistem:** Kelola data master stasiun, kategori (`retention_days`, `shippable`), akun staf, & audit log.
  5. **Kepala Stasiun:** Pantau dashboard analitik & unduh laporan PDF/Excel secara *read-only*.
- **Batasan (3 Poin):**
  1. Pembayaran Midtrans Snap dan pengiriman Biteship API masih berjalan pada mode *Sandbox/Test* tahap akademik.
  2. Belum melalui pengesahan SOP resmi PT KAI Commuter (aturan `retention_days` & `shippable` berbasis keputusan desain tim).
  3. Tidak mencakup pemesanan tiket KRL, operasional armada kurir fisik, maupun proses investigasi tindak pidana.

---

## Slide 4 — Requirement Engineering Process (Ringkasan 5 Tahap)
**Header:** `Requirement Engineering Process`  
**Subheader:** `Tahapan sistematis dari elisitasi lapangan hingga evaluasi dan penyelarasan implementasi`

| 1. Elisitasi | 2. Analisis | 3. Pemodelan | 4. Prototype | 5. Evaluasi |
|---|---|---|---|---|
| Kuesioner 41–42 penumpang KRL, observasi Posko CS, studi UU PDP & SPM | 10 FR, 5 NFR, 14 Business Rules (ISO 29148) | 13 Use Case, 11 Entitas ERD, Arsitektur 3 Lapis | Wireframe & prototipe interaktif Figma + Web PWA (`lofound.web.id`) | Peer review internal, cross-check SRS vs UI, & uji 53 test case otomatis |

---

## Slide 5 — Requirement Engineering Process (Bukti Elisitasi)
**Header:** `Requirement Engineering Process`  
**Subheader:** `Bukti Elisitasi: Observasi, Kuesioner Penumpang, dan Kajian Regulasi`

- **Slot Gambar 1:** Dokumentasi/foto observasi alur Posko Lost & Found stasiun KRL (`OBS-01`).
- **Slot Gambar 2:** Tangkapan layar formulir kuesioner kebutuhan penumpang KRL (`QUE-01` s.d. `QUE-04`).
- **Slot Gambar 3:** Ringkasan hasil respon kuesioner (41–42 responden penumpang KRL).
- **Slot Gambar 4:** Rujukan regulasi (`LIT-01` UU No. 27/2022 UU PDP & `LIT-02` Permenhub PM 63/2019 SPM).

---

## Slide 6 — Requirements Analysis Results (Daftar FR — Bagian 1)
**Header:** `Requirements Analysis Results`  
**Subheader:** `Kebutuhan fungsional platform LoFound (FR-01 s.d. FR-06)`

| Req ID | Pernyataan Kebutuhan | Prioritas | Pengguna |
|---|---|---|---|
| FR-01 | Menyediakan formulir pelaporan barang hilang mandiri (*mobile-first*, 1–5 item) dengan kategori, ciri rahasia, rute KRL, waktu, dan foto opsional | Must | Penumpang |
| FR-02 | Menyediakan Papan Transparansi Publik (*Return Rate*, total kembali, riwayat anonim) tanpa mengekspos katalog barang gudang belum diklaim | Must | Pengunjung, Penumpang |
| FR-03 | Menampilkan pelacakan status laporan *real-time* (*live tracking*) dari 11 status terkontrol berdasarkan pembaruan petugas | Must | Penumpang |
| FR-04 | Mencocokkan laporan kehilangan dengan barang temuan baru secara otomatis (*auto-matching*) dan mengirim notifikasi WhatsApp/Email | Must | Sistem, Penumpang |
| FR-05 | Menyediakan pemesanan pengiriman ekspedisi (cek tarif *real-time* Biteship API), asuransi, dan pembayaran digital (Midtrans Snap Sandbox) | Should | Penumpang |
| FR-06 | Menyediakan registrasi OTP & login dengan pembatasan hak akses 5 peran (RBAC): Penumpang, CS, Logistik, Admin, Kepala Stasiun | Must | Semua Pengguna |

---

## Slide 7 — Requirements Analysis Results (Daftar FR — Bagian 2)
**Header:** `Requirements Analysis Results`  
**Subheader:** `Kebutuhan fungsional platform LoFound (FR-07 s.d. FR-10)`

| Req ID | Pernyataan Kebutuhan | Prioritas | Pengguna |
|---|---|---|---|
| FR-07 | Menyediakan formulir klaim kepemilikan dengan unggah KTP privat, NIK 16 digit, dan jawaban ciri rahasia (maksimal 2× pengajuan ulang) | Must | Penumpang |
| FR-08 | Menyediakan antarmuka *Blind Verification* (*split-screen*) bagi CS untuk menyetujui (terbit BAST QR), meminta info, atau menolak klaim dengan alasan wajib | Must | Petugas CS |
| FR-09 | Menyediakan pengelolaan order/resi pengiriman (auto `waybill_id` Biteship atau input manual) dan pembaruan status pengiriman setelah bayar Lunas | Should | Petugas Logistik |
| FR-10 | Menyajikan dashboard statistik kinerja (*Return Rate*, rata-rata waktu temu, tren 7H/30H/12B) & ekspor PDF/Excel (`.xls`) secara *read-only* | Could | Kepala Stasiun, Admin |

---

## Slide 8 — Requirements Analysis Results (Daftar NFR)
**Header:** `Requirements Analysis Results`  
**Subheader:** `Kebutuhan non-fungsional platform LoFound`

| Req ID | Pernyataan Kebutuhan | Prioritas | Aspek |
|---|---|---|---|
| NFR-PERF-01 | Antarmuka penumpang responsif (*Mobile-First UI*) dengan waktu muat halaman utama < 3 detik | Must | Performa & UI |
| NFR-PERF-02 | Pembaruan tampilan status pelacakan (*Live Tracking*) tersinkronisasi maksimal 2 detik setelah aksi petugas | Must | Sinkronisasi |
| NFR-PERF-03 | Notifikasi otomatis (WA/Email) terkirim < 1 menit pasca *auto-matching* dan dibatasi maksimal 1× per pasangan kandidat (*anti-spam*) | Must | Keandalan |
| NFR-PERF-04 | Proses autentikasi login selesai < 1,5 detik; agregasi analitik dan unduhan laporan rentang 1 tahun selesai < 5 detik | Must | Performa |
| NFR-SEC-01 | Enkripsi sandi *Bcrypt*, akses KTP privat khusus CS verifikator & pemilik, *data masking* publik, serta penyembunyian `ciri_kunci`/foto gudang (UU PDP) | Must | Keamanan & Privasi |

---

## Slide 9 — Requirements Analysis Results (Aturan Bisnis)
**Header:** `Requirements Analysis Results`  
**Subheader:** `Aturan bisnis LoFound (14 poin terpisah — BR-01 hingga BR-14)`

| ID | Aturan Bisnis | Pengguna |
|---|---|---|
| **BR-01** | Penyerahan barang ke ekspedisi hanya diproses jika verifikasi kepemilikan 100% valid dan pembayaran berstatus **Lunas** | CS, Logistik |
| **BR-02** | Pelaporan, pelacakan, dan klaim wajib login; **Papan Transparansi Publik** di beranda dapat diakses pengunjung tanpa login | Pengunjung, Penumpang |
| **BR-03** | Formulir laporan kehilangan wajib terstruktur (kategori, ciri-ciri, rute KRL, titik dan waktu kejadian) | Penumpang |
| **BR-04** | Pengajuan klaim wajib melampirkan foto identitas resmi (KTP/Kartu Pelajar) dan rincian ciri rahasia barang | Penumpang |
| **BR-05** | Maksimal 1 klaim aktif per barang temuan dan batas **maksimal 2× pengajuan ulang klaim online** (setelah 2× ditolak → wajib ke Posko CS) | Penumpang |
| **BR-06** | Klaim hanya boleh disetujui jika bukti yang dilampirkan cocok 100% dengan fisik barang temuan di stasiun | Petugas CS |
| **BR-07** | Penolakan klaim wajib disertai alasan tertulis; status barang kembali menjadi *Tersimpan* untuk pencocokan ulang | Petugas CS |
| **BR-08** | Barang tidak boleh diserahkan/dikirim sebelum identitas diverifikasi CS dan **BAST Digital** terbit; BAST hanya terbit saat klaim disetujui | Petugas CS |
| **BR-09** | Dokumen identitas pengklaim (foto KTP) hanya dapat diakses oleh petugas verifikator (CS) dan pemilik | Petugas CS |
| **BR-10** | Akun Petugas CS, Petugas Logistik, Admin, dan Kepala Stasiun dibuat & dikelola khusus oleh Administrator Sistem | Admin |
| **BR-11** | Kepala Stasiun hanya memiliki akses baca (*read-only*) pada data operasional, analitik, dan unduh laporan | Kepala Stasiun |
| **BR-12** | Data master kategori/stasiun yang terikat data aktif tidak boleh dihapus, hanya dapat dinonaktifkan (*soft deactivate*) | Admin |
| **BR-13** | Kategori tertentu tidak dapat dikirim via ekspedisi (`shippable = false`: Uang Tunai, Perhiasan, Cairan, Benda Berbahaya, Dokumen Identitas Vital) dan wajib diambil di stasiun *(keputusan desain / OI-02)* | Admin, CS |
| **BR-14** | Setiap kategori memiliki batas masa simpan gudang (`retention_days`): **1 hari** (makanan basah), **7 hari** (makanan kering), **30 hari** (umum), **90 hari** (berharga/dokumen) *(keputusan desain / OI-01)* | Admin, CS |

---

## Slide 10 — Requirements Analysis Results (Use Case Diagram)
**Header:** `Requirements Analysis Results`  
**Subheader:** `Use Case Diagram (5 Aktor Manusia, 3 Sistem Eksternal, 13 Use Case)`

- **Visual:** Tempelkan gambar **Use Case Diagram v1.1** (hasil render Mermaid monokrom UML).
- **Daftar 13 Use Case (1 per 1):**
  1. `UC-01` — Membuat Laporan Barang Hilang *(Penumpang)*
  2. `UC-02` — Memantau Papan Transparansi Publik *(Pengunjung, Penumpang)*
  3. `UC-03` — Melacak Status Laporan Real-Time *(Penumpang)*
  4. `UC-04` — Mengelola Status Laporan & Inventaris *(Petugas CS)*
  5. `UC-05` — Mengirim Notifikasi Kecocokan Barang *(Sistem / WA & Email Gateway)*
  6. `UC-06` — Memesan Pengiriman Ekspedisi *(Penumpang / Biteship API)*
  7. `UC-07` — Melakukan Pembayaran Layanan *(Penumpang / Midtrans Snap)*
  8. `UC-08` — Otentikasi & Registrasi Akun Pengguna *(Semua Pengguna)*
  9. `UC-09` — Mengajukan Klaim Kepemilikan Barang *(Penumpang — `«extend»` dari UC-03)*
  10. `UC-10` — Memverifikasi Klaim Kepemilikan Barang *(Petugas CS)*
  11. `UC-11` — Mengelola Data Master Kategori & Stasiun *(Administrator Sistem)*
  12. `UC-12` — Mengelola Resi & Status Pengiriman *(Petugas Logistik / Biteship API)*
  13. `UC-13` — Menghasilkan & Mengunduh Laporan Analitik *(Kepala Stasiun)*

---

## Slide 11 — System Design & Modeling (ERD dengan 11 Entitas)
**Header:** `System Design & Modeling`  
**Subheader:** `ERD dengan 11 Entitas Terintegrasi (PostgreSQL)`

- **Kolom Kiri — Daftar 11 Entitas Utama:**
  1. `users`
  2. `audit_logs`
  3. `stasiun`
  4. `kategori_barang`
  5. `laporan_barang_hilang`
  6. `detail_barang_hilang` *(weak entity, 1–5 item)*
  7. `riwayat_laporan` *(weak entity, timeline)*
  8. `barang_temuan`
  9. `pencocokan_kandidat` *(M:N associative)*
  10. `klaim_verifikasi` *(associative)*
  11. `bast_pengambilan` *(BAST + Midtrans + Biteship)*
- **Kolom Kanan:** Tempelkan gambar **ERD 11 Entitas LoFound**.

---

## Slide 12 — System Design & Modeling (Arsitektur / Alur Sistem)
**Header:** `System Design & Modeling`  
**Subheader:** `Arsitektur 3 Lapis & Alur Sistem LoFound`

- **Visual:** Tempelkan gambar **Diagram Arsitektur 3 Lapis** (*Presentation Layer* → *Business Logic Layer* → *Data Layer* + *External Services: Biteship API, Midtrans Snap, WA/Email Gateway* yang sudah diperbarui via Mermaid).
- **Tautan Bawah:** `User Flow Lengkap (16 Alur UC-01 s.d. UC-13): [Link FigJam User Flow v2 (Updated)]`

---

## Slide 13 — User Persona
**Header:** `User Persona`  
**Subheader:** `Pemetaan segmen dan profil pengguna utama ekosistem LoFound KAI Commuter`

### Kolom Kiri — STP
- **SEGMENTING:**
  - **Geografis:** Pengguna KRL Jabodetabek (lintas Bogor, Cikarang, Rangkasbitung, Tangerang, Tanjung Priok).
  - **Demografis:** Pelajar, mahasiswa, dan pekerja komuter usia 18–45 tahun serta petugas operasional posko stasiun.
  - **Psikografis:** Mobilitas tinggi, butuh kepastian cepat, peduli keamanan barang dan privasi data pribadi.
- **TARGETING:** Komuter harian KRL Jabodetabek dan petugas CS/Logistik posko KAI Commuter.
- **POSITIONING:** Platform Lost & Found terpusat yang transparan, aman (*Blind Verification* & UU PDP), dan fleksibel (QR Posko / Ekspedisi).

### Kolom Kanan — 2 User Persona
- **User 1 — Penumpang Komuter KRL** *(Usia: 22 Tahun · Mahasiswa / Pekerja · Domisili: Bogor)*
  - **Personality:** Mobilitas tinggi, mengandalkan smartphone, butuh kepastian status.
  - **Pain Points:** (1) Barang tertinggal saat buru-buru turun kereta; (2) Tidak tahu status pencarian lintas stasiun; (3) Sulit kembali ke stasiun jauh untuk mengambil barang.
  - **Goals & Needs:** (1) Lapor kehilangan cepat lewat HP; (2) Pantau status *real-time*; (3) Ambil via QR atau dikirim ekspedisi ke rumah.
- **User 2 — Petugas CS Posko Stasiun** *(Usia: 29 Tahun · Staf Customer Service · Stasiun Manggarai)*
  - **Personality:** Teliti, patuh SOP, menangani volume laporan harian tinggi.
  - **Pain Points:** (1) Input & pencocokan semi-manual memakan waktu; (2) Risiko salah serah / klaim palsu; (3) Administrasi BAST kertas rawan tercecer.
  - **Goals & Needs:** (1) Pencocokan kandidat otomatis; (2) Verifikasi *split-screen* dengan foto KTP aman; (3) Terbit & scan BAST QR cepat.

---

## Slide 14 — Perancangan Antarmuka & Live App
**Header:** `Perancangan Antarmuka`  
**Subheader:** `Prototipe Figma & implementasi web/PWA LoFound yang sudah di-hosting — scan QR untuk mencoba`

- **Visual Kiri:** Mockup HP menampilkan Beranda LoFound (`Papan Transparansi` + tombol `Laporkan Barang Hilang`).
- **Visual Tengah/Kanan:** Deretan layar utama (Wizard Lapor 1–5 item, Live Tracking, Blind Verification + Upload KTP, BAST QR & Ekspedisi Biteship/Midtrans, serta Dashboard CS/Logistik/Manager).
- **Tengah:** **`SCAN >>> [QR CODE KE https://lofound.web.id/] >>> TO TRY`**

---

## Slide 15 — Evaluate (Evaluasi Prototipe & Batasan)
**Header:** `Evaluate`  
**Subheader:** `Evaluasi Prototipe Awal, Audit Keamanan, dan Batasan Pengujian`

### Kolom Kiri
- **Cara Evaluasi (Who & Why):** Dilakukan melalui *peer review* internal, pemeriksaan silang (*cross-check*) SRS vs UI Figma, serta audit kode & pengujian otomatis (`53 test case` PHPUnit) pada implementasi web.
- **Batasan — Yang Belum Diuji:**
  1. Belum melalui uji pengguna (*usability testing*) dan pengesahan SOP resmi oleh petugas PT KAI Commuter.
  2. Integrasi Midtrans, Biteship, notifikasi WA/Email, dan parameter masa simpan masih menggunakan mode *Sandbox/asumsi desain*.

### Kolom Kanan — 4 Hasil Temuan
- **Alur Katalog (`FR-02`):** Prototipe awal membuka katalog temuan publik — berisiko klaim palsu & tidak selaras *Blind Verification*.
- **Keamanan & RBAC:** Ditemukan celah role `manager` di endpoint mutasi, akses KTP oleh non-CS, dan pengiriman sebelum bayar lunas.
- **Anti-Abuse Klaim:** Tombol klaim masih aktif meski sudah ditolak 2×, baru ditolak saat submit di server.
- **UI / UX & Data:** Data stasiun KRL belum lengkap dan beberapa elemen (reset sandi, filter laporan, grafik 12 bulan) masih statis.

---

## Slide 16 — Perbaikan (Transformasi Before → After)
**Header:** `Perbaikan`  
**Subheader:** `Transformasi dari Prototipe Awal Menuju Sistem Akhir`

| Aspek | Before *(Manual · Rawan Celah · Statis)* | After *(Aman · Sinkron · Real-Time)* |
|---|---|---|
| **Katalog & Privasi** | Katalog barang temuan terbuka di beranda | Diganti **Papan Transparansi Anonim** + *Blind Verification* |
| **RBAC & Keamanan** | Akses KTP luas, `manager` bisa mutasi, logistik bisa kirim sebelum lunas | KTP khusus **CS & pemilik**, `manager` strict *read-only*, wajib **Lunas** sebelum kirim |
| **Batas Klaim 2×** | Tombol tetap aktif lalu gagal di akhir | Tombol otomatis **disabled sejak awal** + arahan langsung ke Posko CS |
| **Integrasi & Data** | Simulasi statis & daftar stasiun terbatas | **Midtrans Snap + Biteship API**, stasiun KRL lengkap, & **53/53 test lulus** |

---

## Slide 17 — Lessons Learned & Challenges
**Header:** `Lessons Learned & Challenges`

### Kolom Kiri — Lesson Learned
1. **Traceability antardokumen itu wajib:** Setiap kebutuhan harus bisa ditelusuri dari Elisitasi (`M1`) → SRS (`FR/NFR/BR`) → Use Case/ERD (`M2`) → Prototipe (`M3`) → Kode. Cross-check mencegah kontradiksi antara dokumen dan aplikasi.
2. **Kebutuhan non-fungsional & keamanan baru terasa kritis saat diuji:** Aturan privasi UU PDP (akses KTP, *Blind Verification*), *rate limit*, dan RBAC sisi server harus ditegakkan di backend, bukan hanya menyembunyikan tombol di UI.
3. **Keterampilan baru & cara berpikir:** Dari sekadar "membuat fitur" menjadi "memvalidasi alur & edge case dulu" (termasuk *exception flow* seperti klaim ditolak 2×, barang non-*shippable*, dan status retur pengiriman).

### Kolom Kanan — Challenges
1. **Ketidaksinkronan awal SRS vs Prototipe (Katalog vs Blind Verification):**
   - *Kendala:* Katalog publik di rancangan awal bertabrakan dengan konsep *Blind Verification*.
   - *Dampak:* Perlu revisi `FR-02`, `BR-02`, `UC-02`, `UC-09`, dan User Flow.
   - *Respons:* Menetapkan SRS v1.1 sebagai satu sumber acuan dan menyelaraskan diagram + aplikasi.
2. **Belum ada validasi resmi dari PT KAI Commuter:**
   - *Kendala:* Akses wawancara/konfirmasi SOP resmi ke manajemen KAI tidak mudah diperoleh.
   - *Dampak:* Parameter `retention_days` dan daftar barang non-`shippable` masih berupa asumsi desain.
   - *Respons:* Mendokumentasikan seluruh asumsi secara transparan di SRS (`BR-13`, `BR-14`) dan slide batasan.

---

## Slide 18 — Conclusion
**Header:** `Conclusion`  
**Subheader:** `Kesimpulan perumusan kebutuhan dan implementasi platform LoFound`

1. **Hasil Utama:** Dokumen SRS v1.1 berbasis ISO 29148 (**10 FR, 5 NFR, 14 BR**), **13 Use Case**, **ERD 11 entitas**, Arsitektur 3 lapis, Prototipe Figma, RTM, serta aplikasi web/PWA (`https://lofound.web.id/`) terverifikasi **53/53 test lulus**.
2. **Batasan:** Belum melalui pengesahan resmi PT KAI Commuter; pembayaran Midtrans, kurir Biteship, notifikasi WA/Email, serta masa simpan masih tahap *Sandbox* dan asumsi desain.
3. **Kesesuaian Tujuan:** Masalah input semi-manual, pelacakan lintas stasiun, keamanan privasi, dan jarak pengambilan dijawab lewat:
   - Pelaporan mandiri *mobile-first* & *auto-matching*
   - *Blind Verification* + proteksi KTP sesuai UU PDP
   - BAST Digital QR & pengiriman ekspedisi terintegrasi

---

## Slide 19 — Penutup
- **Teks Tengah:** `TERIMA KASIH`
- **Subteks:** `- Kelompok 1 — LoFound -`
- **Link:** `https://lofound.web.id/`
