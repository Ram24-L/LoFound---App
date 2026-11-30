# Masukan Revisi Dokumen RKPL & Penyelarasan SRS ↔ Implementasi LoFound

**Proyek:** LoFound — *Lost & Found Information System* KRL Commuter Line  
**Kelompok:** Kelompok 1 (Kelas B — Program Studi Teknologi Rekayasa Perangkat Lunak, Sekolah Vokasi IPB University)  
**Anggota:**
- Ludmilla Riza Maharuni (`J0403251001`)
- Cinta Asih Salaamina (`J0403251045`)
- Dawam Raihan Zufar (`J0403251099`)
- Muhammad Ramdhan Maulana (`J0403251110`)
- Vezilatun Nisa (`J0403251134`)
- Muhammad Faqih Husnan (`J0403251137`)

**Sumber Audit:** Folder Google Drive [Pengumpulan Tugas RKPL](https://drive.google.com/drive/folders/1gr6gATJKFZdIA-xmLi6F7d5unNxR3jm9) (Pertemuan 3 s.d. Pertemuan 12 — *catatan: di Drive tidak terdapat folder Pertemuan 8–10, urutan langsung dari Pertemuan 7 ke Pertemuan 11–12*) dan codebase aktual `lofound-app`.  
**Tanggal Audit:** 29 November 2026 *(posisi catatan terhadap snapshot Drive saat audit: Pertemuan 12 `Kelompok 1_SRS` terakhir dimodifikasi 17 Nov 2026)*.

---

## Daftar Tautan Dokumen Kelompok 1 (Kelas B)

| Pertemuan / Milestone | Nama Dokumen di Drive | Link Dokumen |
|---|---|---|
| **Pertemuan 3** (Awal) | `Kelompok 1 - Requirements Elicitation.docx` | [Buka Dokumen](https://docs.google.com/document/d/1iXxHuz-_mErb8D5fUo874ShKCHSnOKF6/edit) |
| **Pertemuan 3** (Revisi) | `Kelompok 1 - Requirements Elicitation (Rev 1).docx` | [Buka Dokumen](https://docs.google.com/document/d/1B9qA7HLnnroPJqLxOg_wh6s8-SIdvJXB/edit) |
| **Pertemuan 4** | `Kelompok 1 - Form Review dan Finalisasi Rencana Elisitasi.docx` | [Buka Dokumen](https://docs.google.com/document/d/16U40Mfirjq4LDxVfEVU_k0xGJ1uFsUMM/edit) |
| **Pertemuan 5 / M1** (Awal) | `Kelompok 1 - Dokumen Elisitasi` | [Buka Dokumen](https://docs.google.com/document/d/1vMSMWrk5La8ADCBNqdfXzIOM-uGMpjB4/edit) |
| **Pertemuan 5 / M1** (Revisi) | `Kelompok 1 - Dokumen Elisitasi (Revisi)` | [Buka Dokumen](https://docs.google.com/document/d/1j2MWMDykP-1O-LH_VdH7rnO9HExOf2uf/edit) |
| **Pertemuan 6** (Awal) | `Kelompok 1_Draft Analisis.docx` | [Buka Dokumen](https://docs.google.com/document/d/1nAZn5FKnLHH14Sg6f6eLaxyaWI5V5TIg/edit) |
| **Pertemuan 6** (Revisi) | `Kelompok 1_Draft Analisis (Rev 1).docx` | [Buka Dokumen](https://docs.google.com/document/d/1_qwmtnPmo2lecBx_n-Dvmi2VAQIqTVqT/edit) |
| **Pertemuan 7 / M2** | `Kelompok 1_Dokumen Analisis_M2.pdf` | [Buka Dokumen](https://drive.google.com/file/d/1QRAAY4Zw3sPHuawLH_glO-nPk-1gE2B4/view) |
| **Pertemuan 11 / M3** | `Kelompok 1_Validasi Prototype.docx` | [Buka Dokumen](https://docs.google.com/document/d/17pLRisHwTL0RdwC9R-39dUEuUuSGh3De/edit) |
| **Pertemuan 12 / M4** | `Kelompok 1_SRS` *(Google Docs aktif)* | [Buka Dokumen](https://docs.google.com/document/d/15MjIek20eVV7ktz8FZ1y-0Ifoc2cE2M6SEEeV7Rszg0/edit) |

---

## Ringkasan Prioritas Revisi

| Prioritas | Fokus Masalah | Lokasi Terdampak |
|---|---|---|
| **P0 — Kritis** | Sinkronisasi **RTM (Bab 5.1)** & **Bab 5.3** terhadap Bab 3 (`FR-01..10`, `BR-01..14`), penutupan 2 komentar belum *resolved*, pengisian cover/riwayat dokumen & Bab 5.2 (*Change Control*), serta penutupan gap RBAC **BR-11** & **BR-09** di backend. | P12 SRS, `routes/api.php`, `UploadController.php` |
| **P1 — Penting** | Penyelarasan jumlah responden kuesioner (`N = 41` vs `N = 42`) dan persentase hasil antar dokumen, pelengkapan diagram/tabel yang masih tertinggal (`UC-02/09/10`, `Entity Catalogue vs ERD`, `Data Derivation Summary`), serta dokumentasi fitur aplikasi LoFound aktual ke SRS (atau klausa *post-SRS enhancements*). | P5, P6, P7 (M2), P12 (M4), `StaffManagerController.php` |
| **P2 — Penyempurnaan** | Pembersihan sisa teks template (`Petunjuk:`, `[Isi sesuai proyek]`, contoh `Lab A`), perbaikan typo/markup LaTeX (`3 detik3\text{ detik}3 detik`, `$\leftrightarrow$`), serta penyelarasan instrumen `GrabExpress` & `Bekukan Klaim` di P3 Rev 1 sesuai komitmen P4 Form C. | P3 Rev 1, P4, P7, P11, P12 |

---

## Bagian 1 — Masukan Revisi Per Pertemuan (P3 – P12)

### 1. Pertemuan 3 — *Requirements Elicitation*
- **Ringkasan isi:** Pemetaan 5 stakeholder (*Penumpang, Petugas CS, Petugas Keamanan/Security, Admin IT, Kepala Stasiun*), *Power–Interest Grid*, *Information Needs*, pemilihan teknik, rencana elisitasi, dan draf instrumen (`F.1`–`F.5`).
- **Sudah diperbaiki di `(Rev 1)`:**
  - Status keterlibatan **Petugas Keamanan** di tabel `B.3` diubah dari `Tidak` menjadi `Ya`.
  - Pertanyaan teknis IT (*backup/RTO/RPO*) yang salah tempat di draf wawancara *Security* sudah dihapus.
  - Penambahan lengkap **Plan B (Studi Literatur)** di bagian `D`, `E`, dan `F.5` karena izin wawancara/observasi resmi pihak KAI belum turun.
- **Masukan revisi yang masih harus dibereskan:**
  1. **Masih ada pertanyaan menggiring (*leading*) di `Rev 1` padahal sudah disepakati dihapus di P4 Form C:**
     - Pada instrumen kuesioner `F.2` no. 6 masih tertulis merek spesifik **`GrabExpress`** (seharusnya diganti *"layanan kurir/ekspedisi logistik terintegrasi"*).
     - Pada instrumen wawancara Kepala Stasiun `F.1` no. 5 masih tertulis **`tombol 'Investigasi/Bekukan Klaim'`** (seharusnya diganti pertanyaan terbuka mengenai mekanisme penangguhan/penanganan sengketa).
  2. **Tabel telaah studi literatur `F.5` belum lengkap:** Di `F.5`, baru stakeholder **CS** dan **Admin IT** yang memiliki tabel telaah literatur. Stakeholder **Petugas Keamanan (Security)** dan **Kepala Stasiun** baru tertulis judul/fokus telaahnya tanpa tabel pertanyaan telaah.

---

### 2. Pertemuan 4 — *Form Review & Finalisasi Rencana Elisitasi*
- **Ringkasan isi:** Berisi *Review Mandiri* (Form A), *Peer Review* terhadap Kelompok 5 *NearUs* (Form B), *Tanggapan Review* Kelompok 1 (Form C), dan *Checklist Kesiapan* (Form D).
- **Masukan revisi:**
  1. **Checklist belum ditandai selesai:** Kotak centang (`☐`) pada **Form A** (no. 1–20, kecuali no. 5 yang sengaja `Tidak Sesuai`), **Form D** (11 butir kesiapan), dan pilihan **Status Akhir** (`SIAP MELAKUKAN ELISITASI DI LAPANGAN`) masih belum dicentang/dipilih.
  2. **Keputusan pada Form C (no. 1–3) masih menampilkan ketiga teks opsi sekaligus** (`Diterima | Diterima Sebagian | Tidak Diterima`) tanpa penebalan/penandaan opsi mana yang dipilih.
  3. Pastikan seluruh perbaikan yang dijanjikan pada Form C benar-benar tercermin ke file P3 Rev 1 (`GrabExpress` & `Bekukan Klaim`).

---

### 3. Pertemuan 5 (M1) — *Dokumen Elisitasi Kebutuhan*
- **Ringkasan isi:** Dokumentasi hasil Kuesioner Daring (`24–26 September 2026`, Google Forms) serta pelaksanaan Studi Literatur (Plan B) untuk 4 stakeholder internal, menghasilkan rekap `J01–J08`, temuan awal `F01–F13`, dan 4 isu klarifikasi.
- **Sudah diperbaiki di `(Revisi)`:** Penambahan lengkap bagian `4.5 Studi Literatur (Plan B)`, `J05–J08`, `F06–F13`, dan Lampiran `H`.
- **Masukan revisi yang masih harus dibereskan:**
  1. **Inkonsistensi angka responden & persentase kuesioner (`N = 41` vs `N = 42`):**
     - Di bagian `4.1.A` & `4.1.C` (`N = 41`): manual tidak praktis = `85,4%`, butuh pelaporan smartphone = `95,1%`, pencarian terpusat = `97,6%`, pengiriman kurir = `78,0%`.
     - Di bagian `8` (**Kesimpulan**) tertulis: manual tidak praktis = `92,9%`, pelaporan smartphone & pencarian terpusat = `100%`, notifikasi = `95,2%`, pengiriman kurir = `92,9%` *(angka tersebut berasal dari snapshot kuesioner lama N = 42, sama seperti yang terbaca pada `Evidence` di P6 & P7)*. Pilih satu basis final (`N = 41` atau `N = 42` sesuai lampiran Google Form di SRS) lalu seragamkan di P5, P6, P7, dan P12.
  2. **Inkonsistensi demografi usia di 4.1:** Bagian `4.1.A` menyebut `1 usia > 35 tahun`, sedangkan tabel `4.1.C` no. 1 menyebut `26–35 tahun (1 responden / 2,4%)`.
  3. **Ketidaktepatan redaksi di `4.1.D`:** Tertulis *"belum melampaui target kuantitatif minimal dengan menjaring 41 responden"* padahal konteksnya 41 dari target 50 sudah cukup mewakili validasi awal (atau ubah menjadi *"belum mencapai target rencana 50 responden, tetapi 41 responden dinilai memadai..."*).
  4. **Skala Likert tidak seragam:** Bagian `4.1.B` dan Lampiran `A` menyebut `Skala Likert 1–4`, sedangkan tabel hasil `4.1.C` no. 4 menyebut `"9 responden Ragu-ragu/Netral"` (ciri skala 5 poin). Cek ulang kuesioner aslinya di Lampiran D SRS (yang menunjukkan 42 jawaban).
  5. **Bagian kosong:** Bagian `4.3` (Observasi Plan A) dan `4.4` (Analisis Dokumen Plan A) serta tabel `4.5.C` untuk *Security*, *Admin IT*, dan *Kepala Stasiun* masih berupa header kosong—tambahkan keterangan singkat *"Belum dilaksanakan (mengikuti Plan B pada 4.5)"* / lengkapi tabel telaah seperti CS.

---

### 4. Pertemuan 6 — *Draft Analisis Kebutuhan*
- **Ringkasan isi:** Evidence Analysis (`QUE-01..04`, `OBS-01`, `DOC-01..02`), Requirement Catalogue (`REQ-01..18`), dan Use Case Specification (`UC-01..13`).
- **Sudah diperbaiki di `(Rev 1)`:** Evidence bertambah `OBS-01` & `DOC-01`, katalog meluas dari 11 ke 18 requirement (`REQ-12..18`), Use Case lengkap `UC-01..13`, dan keterangan `N = 42` pada header evidence diubah ke `N = 41`.
- **Masukan revisi yang masih harus dibereskan:**
  1. **`Evidence 7` (`DOC-02`) kosong:** Hanya tertulis judul `Evidence 7` tanpa tabel isian, padahal `DOC-02` sudah dirujuk sebagai sumber oleh `REQ-18`.
  2. **Area kosong:** Bagian `5` (*Use Case Diagram*: `Daftar Actor`, `Jumlah Use Case`, `AREA USE CASE DIAGRAM`) dan bagian `7` (*Ringkasan Open Issues*) masih kosong.
  3. **Ketidaksinkronan `Related Requirement ID`:** Pada `UC-08` s.d. `UC-13`, kolom `Related Requirement ID` masih merujuk ke ID awal (`REQ-01, REQ-02, REQ-03`), belum diperbarui ke `REQ-12` s.d. `REQ-18`.
  4. **Kutipan statistik di `QUE-01..04`:** Header sudah diubah ke `N = 41`, tetapi angka persentase di dalamnya masih memakai angka `N = 42` (`92,9%`, `100%`, `95,2%`).

---

### 5. Pertemuan 7 (M2) — *Dokumen Analisis Kebutuhan*
- **Ringkasan isi:** Dokumen M2 konsolidasi 69 halaman berisi Evidence Summary, Requirement Catalogue (`FR-01..10`, `DR-01..03`, `NFR-PERF-01..03`, `NFR-SEC-01`, `BR-01`), Use Case Analysis + Diagram, Data Analysis + ERD + Data Dictionary, High-Level Logical Architecture, Extended Traceability Matrix, 4 Open Issues (`OI-01..04`), dan Prototype Readiness Summary.
- **Masukan revisi:**
  1. **Use Case Diagram (hal. 15) tidak sinkron dengan tabel UC (hal. 14 & 16–34):** Diagram masih menggunakan versi lama (`UC-00` SSO, `UC-06a/06b`, `UC-10` Sengketa, `UC-13` Hak Akses; aktor `Superadmin` & `Petugas Lost & Found`), serta mengandung typo `API Ekspedis` dan `Payment Gatewayi`.
  2. **Entity Catalogue (hal. 41–42) vs ERD Diagram (hal. 45) tidak seragam:** `Entity Catalogue` memuat `Admin` dan `Kandidat Kecocokan` (tanpa `Stasiun`, `BAST`, `Riwayat Status`), sedangkan gambar ERD memuat `STASIUN`, `BAST`, dan `RIWAYAT_STATUS` (tanpa `Admin` dan `Kandidat Kecocokan`).
  3. **Tabel `5.1 Data Derivation Summary` (hal. 34–38) rusak copy-paste:** Kolom `Candidate Data`, `Read/Write`, dan `Reason/Catatan` justru berisi salinan persis dari 3 kolom sebelah kirinya (`Source Req/UC`, `Flow/Rule`, `Kalimat/Aktivitas`), bukan nama kandidat entitas/atribut.
  4. **Duplikasi baris di tabel:**
     - `5.6 Data Dictionary` (hal. 49): 4 baris entitas `Penumpang` terulang lagi di bagian akhir tabel; `email` diberi domain `Varchar(20)` (terlalu pendek untuk banyak email); selain itu entitas `Stasiun` dan `Admin` belum masuk Data Dictionary.
     - `6.1 System Boundary` (hal. 50–52): baris `Penumpang` terduplikasi 3 kali di awal setiap halaman tabel.
     - `6.4` (hal. 58): terdapat halaman kosong `AREA HIGH-LEVEL LOGICAL SYSTEM ARCHITECTURE` padahal gambar diagramnya sudah ditempel di halaman 57.
  5. **Sisa markup LaTeX & typo:** Di halaman 55 (`6.3`) tertulis `$\leftrightarrow$` dan `$\rightarrow$`, dan di halaman 67–68 tertulis `$\leftrightarrow$` yang tidak ter-render oleh Word/PDF.
  6. **Teks Use Case tertinggal dari Requirement Catalogue:** `UC-02` masih menulis menampilkan foto barang temuan (melanggar `NFR-SEC-01`), `UC-09` lupa mencantumkan upload KTP/NIK, `UC-10` belum menyebut penerbitan BAST QR, `UC-12` tidak mencantumkan `FR-09`, `UC-13` hanya menulis aktor `Admin` dan belum mencantumkan `FR-10`, dan `OBS-01` disebut *non-participant* (berbeda dari P6 yang menulis *partisipatif*). *(Catatan: poin ini sebagian besar sudah diselesaikan di P12 SRS, namun arsip M2 tetap perlu dirapikan jika dinilai terpisah).*

---

### 6. Pertemuan 11 (M3) — *Validasi Prototype*
- **Ringkasan isi:** Hasil *peer review* Kelompok 13 (10 November 2026) terhadap Prototype Figma v1.0 (`Node 140:1590`, 11 layar). Menguji 18 requirement (`VAL-01..18`) dan 10 skenario (`SC-01..10`): **5 PASS, 4 PARTIAL, 1 FAIL**, menghasilkan 7 *Change Request* (`CHG-REQ-01..07`).
- **Masukan revisi:**
  1. **Sisa contoh template belum dihapus:** Pada bagian `3.1`/`3.2` masih terdapat tabel hijau bertajuk **`Contoh Skenario (SC-01: Ajukan pada slot yang sudah terpakai — Lab A 09:00-11:00)`**. Harus dihapus.
  2. **Keputusan `CHG-REQ-01` (`VAL-02`) dan `CHG-REQ-04` (`VAL-05/06`) masih `Pending / Open`:** Kelompok perlu mengonfirmasi keputusan finalnya—apakah menggunakan *Blind Reporting + Public Trust Feed* (seperti prototype & aplikasi sekarang) atau menambah katalog publik, serta menyepakati mekanisme sinkronisasi tracking (polling/refresh vs WebSocket/SSE).
  3. **Ketidakakuratan redaksi kecil:** Di `Coverage Summary` baris `Must Requirement` tertulis total `11 Must Req (4 Pass, 5 Partial, 1 Fail, 1 NT)` dan `Core Use Case` tertulis `15 skenario`, sedangkan di bagian `5.1 Kesimpulan Validasi` tertulis `10 skenario (SC-01 s.d. SC-10): 5 PASS, 4 PARTIAL, 1 FAIL`.

---

### 7. Pertemuan 12 (M4) — *Software Requirements Specification (SRS)*
Dokumen [**Kelompok 1_SRS**](https://docs.google.com/document/d/15MjIek20eVV7ktz8FZ1y-0Ifoc2cE2M6SEEeV7Rszg0/edit) sudah mengadopsi banyak perbaikan dari M3 (termasuk `CHG-REQ-02` multi-barang & deteksi duplikat, `CHG-REQ-05` in-app notification, `CHG-REQ-06` KTP + NIK 16 digit + BAST QR pada UC-09/UC-10, pembaruan Use Case Diagram & ERD 10 entitas `USERS`, dan tabel 4.7 Pemeriksaan Konsistensi Model). Namun masih ada **masalah fatal yang wajib dibereskan sebelum pengumpulan final:**

1. **Komentar belum diselesaikan (*unresolved comments* oleh `cinta asih`, 17 Nov 2026):**
   - *"ini berarti masih draft ya"* pada bagian `Draft / Final SRS M4` → Ubah status menjadi **`Final SRS M4`** dan tutup komentar.
   - *"blm ke isi"* pada tabel **`Riwayat dokumen`** → Isi riwayat versi (misal `v0.1 Draft Analisis M2`, `v0.2 Revisi Pasca Validasi M3`, `v1.0 Final SRS M4`), lalu tutup komentar.
2. **Identitas & placeholder template masih tersisa:**
   - Halaman judul masih bertuliskan **`[NAMA SISTEM / PROYEK]`** dan **`SRS-RKPL-[KODE]-001`** → Ganti menjadi nama proyek resmi (**LoFound — Sistem Informasi Pengelolaan Barang Temuan dan Kehilangan KRL Commuter Line**) dan ID dokumen **`SRS-RKPL-LOFOUND-001`**.
   - Hapus teks **`Petunjuk: ...`** dan **`[Tuliskan uraian proyek secara lengkap di sini.]`** yang masih muncul pada Subbab `1.3`, `1.4`, `3.1`, `3.2`, `3.3`, `3.4`, `3.5`, `3.6`, `4.5`, `4.6`, `4.7`, `5.2`, dan `Lampiran`.
3. **Bab 5.1 (RTM) & Bab 5.3 tidak sinkron total dengan Bab 3 (CRITICALLY BROKEN):**
   - **Jumlah & nomor kode bentrok:** Bab 3.1 hanya memiliki **`FR-01` s.d. `FR-10`** (10 FR) dan Bab 3.4 memiliki **`BR-01` s.d. `BR-14`** (14 BR). Namun tabel **RTM Bab 5.1** dan narasi **Bab 5.3** justru mencantumkan **`FR-01` s.d. `FR-13`** dan **`BR-01` s.d. `BR-05`**, di mana setiap `FR-0X` dipetakan 1-lawan-1 ke `UC-0X` yang salah (misalnya di Bab 3 `FR-06` = Autentikasi/RBAC `UC-08`, tetapi di RTM `FR-06` dipetakan ke `UC-06` Ekspedisi; `FR-08` dipetakan ke `UC-08` padahal di Bab 3 `FR-08` = Verifikasi Klaim & BAST).
   - **Screen ID bentrok:** Bab 4.6 menggunakan kode **`SCR-01` s.d. `SCR-09`, `POPUP-01`, `ADM01–ADM04`**, sedangkan Bab 5.1 & 5.3 menggunakan **`S01` s.d. `S10`**.
   - **Perbaikan wajib:** Susun ulang seluruh baris Bab 5.1 RTM memakai `FR-01..10`, `NFR-PERF-01..04`, `NFR-SEC-01`, `BR-01..14`, dan Screen ID `SCR-01..ADM04` sesuai Bab 3 & Bab 4.6, serta perbaiki narasi Bab 5.3.
4. **Bab 5.2 (*Change Control*) masih kosong (`-`):**
   - Padahal di P11 sudah ada **7 perubahan nyata (`CHG-REQ-01` s.d. `CHG-REQ-07`)** dari M2/M3 ke M4. Masukkan riwayat perubahan tersebut (plus penyelarasan final ke aplikasi) ke tabel Bab 5.2 agar keterlacakan dari M3 ke M4 terbukti.
5. **Typo, sisa teks draf, dan inkonsistensi internal SRS:**
   - `NFR-PERF-01` (Bab 3.2): tertulis `kurang dari 3 detik3\text{ detik}3 detik.` → rapikan menjadi `kurang dari 3 detik.`.
   - `NFR-SEC-01` (Bab 3.2): tertulis `nspeksi struktur...` → perbaiki menjadi `Inspeksi struktur...`.
   - Bab 3.6 baris 3.2 menyebut `NFR-PERF-04 sampai 06`, padahal tabel 3.2 hanya memiliki `NFR-PERF-01` s.d. `NFR-PERF-04`.
   - Kalimat pembuka Bab 4.2 masih tertulis *"Tahap 1 ini memuat UC-01 s.d. UC-07"* dan *"revisi M3 pada Tahap 2"* → hapus kalimat sisa draf tersebut karena seluruh `UC-01` s.d. `UC-13` sudah tercantum lengkap.
   - Sumber `QUE-01..04` di Bab 3.1 tertulis `N = 42` (sesuai diagram kuesioner di Lampiran A), perlu diseragamkan narasinya dengan P5/P6 Revisi yang menyebut `N = 41`.
   - Bab 4.7 (*Pemeriksaan Konsistensi Model*) masih menandai **UC-02 vs FR-02** sebagai `TIDAK SESUAI`, **Guest-first** sebagai `SEBAGIAN SESUAI (Open)`, dan **Statistik Beranda** sebagai `PERLU KLARIFIKASI`. Di SRS final M4, keputusan resmi atas isu-isu tersebut harus ditetapkan di Bab 3 & Bab 5.2 agar tidak menggantung sebagai dokumen draft.

---

## Bagian 2 — Penyelarasan SRS (`Kelompok 1_SRS`) ↔ Project LoFound Aktual

### 2A. Gap di Kode LoFound Terhadap Spesifikasi SRS

| ID SRS | Kebutuhan di SRS | Kondisi Kode Saat Ini | Rekomendasi Perbaikan Kode |
|---|---|---|---|
| **BR-11, FR-10, UC-13** | Kepala Stasiun (`kepala_stasiun` / `manager`) harus **read-only** pada data operasional; permintaan ubah/hapus ditolak di server. | Di UI (`StaffApp.tsx`) menu sudah dibatasi, **namun di server** `routes/api.php` masih mengizinkan peran `manager` memanggil endpoint mutasi CS, Logistik, dan Admin (`staff.role:cs,admin,manager`, `staff.role:logistik,admin,manager`, `staff.role:admin,manager`). | Hapus `manager` dari middleware route CS, Logistik, dan Admin di `routes/api.php`; sisakan `manager` hanya pada endpoint read-only (`GET /staff/manager/stats`, `GET /staff/admin/audit-logs`, dsb.). |
| **BR-09, NFR-SEC-01** | Foto identitas KTP hanya boleh diakses oleh **Petugas CS verifikator** (dan pemilik klaim). | `UploadController::showKtp()` menggunakan `$user->isStaff()`, sehingga Logistik dan Manager juga bisa membuka URL file KTP. | Ubah cek otorisasi di `UploadController::showKtp()` menjadi hanya `in_array($user->role, ['cs', 'debug'])` (plus pemilik klaim). |
| **UC-13, FR-10** | Dashboard analitik mendukung filter **stasiun** & **rentang periode**, menampilkan `Turnaround Time` nyata, dan unduh `.xlsx`. | `StaffManagerController::stats()` masih memakai `avg_time = '2.4 Jam'` hardcoded, grafik 12 bulan masih sebagian hardcoded, belum ada query filter stasiun/tanggal, dan `Manager.tsx` mengunduh ekstensi `.xls`. | Hitung `avg_time` & seri 12 bulan dari query DB nyata, tambahkan parameter filter `?stasiun_id=&from=&to=`, dan sesuaikan format/label ekspor. |
| **FR-04, EIR-03, UC-05** | Notifikasi eksternal memprioritaskan **WhatsApp** dengan fallback Email + retry queue, serta entitas `NOTIFIKASI` terpisah. | `NotificationService.php` mengirim via **Email SMTP** (`phone: null`) dengan tabel notifikasi *in-app* membaca `RiwayatLaporan`. Belum ada gateway WhatsApp aktif. | Jika tidak memakai WA API, ubah pernyataan SRS menjadi *"Email (utama aktif) dan Notifikasi In-App; integrasi WhatsApp disiapkan sebagai pengembangan lanjutan"*. |
| **BR-14, UC-07, CHG-REQ-07** *(Opsional)* | Batas masa simpan (`retention_days`), batas bayar 24 jam otomatis kedaluwarsa, dan batas tahan kandidat 3×24 jam. | Belum ada scheduled job (`cron`) di `routes/console.php` yang mengubah status kedaluwarsa otomatis di latar belakang. | Tambahkan Laravel Scheduler command ringan bila ingin mematuhi aturan retensi & kedaluwarsa otomatis tanpa intervensi manual. |
| **FR-02, BR-02, UC-02** | `FR-02` masih meminta katalog barang temuan belum diklaim + filter tanggal, dan `BR-02` mewajibkan login di awal sebelum buka laporan/katalog. | Aplikasi menggunakan **Blind Reporting** (Beranda = *Public Trust Feed / Baru Dikembalikan* + filter rute & kategori tanpa filter tanggal) dan pola **Guest-first with Login Gate on Submit**. | Sesuaikan teks `FR-02`, `BR-02`, `UC-01`, dan `UC-02` di SRS agar resmi mengikuti arsitektur *Blind Reporting* & *Guest-first* yang sudah terbukti aman (*anti-fraud*). |

### 2B. Fitur, FR/UC, & BR di Aplikasi LoFound yang Belum Masuk ke SRS

Untuk mencegah temuan *gold-plating* (fitur aplikasi tanpa dasar kebutuhan di Bab 5.3 SRS), daftar fitur di bawah ini perlu **ditambahkan ke SRS** atau dicatat eksplisit pada **Bab 5.2 (Change Control)** sebagai pengembangan implementasi pasca-M3:

1. **Serah Terima Langsung di Loket CS & Scan/Verifikasi QR BAST (`POST /api/staff/cs/bast/handover`):**
   - *Gap:* `UC-10` berhenti saat BAST terbit, sedangkan `UC-12` hanya membahas pengiriman kurir. Alur petugas CS memindai/memverifikasi kode QR BAST saat penumpang mengambil langsung di posko sampai status laporan menjadi `Selesai` belum punya spesifikasi UC/FR.
2. **Manajemen Profil, Alamat Tersimpan, Riwayat Transaksi, & Hapus Akun (`AuthController` & `Support.tsx`):**
   - `UC-08` baru mencakup *Register/Login/Logout*. Fitur ubah profil, kelola daftar alamat pengiriman, lihat/hapus riwayat transaksi, dan **hapus akun mandiri** (relevan dengan hak subjek data di **UU No. 27 Tahun 2022 / UU PDP**) sudah jalan di aplikasi tetapi belum masuk SRS.
3. **Edit, Pembatalan, Reaktivasi Laporan, & Draf Otomatis 24 Jam (`ReportController` & `Wizard.tsx`):**
   - Penumpang dapat mengubah detail laporan aktif, membatalkan, mengaktifkan ulang laporan yang dibatalkan, serta menyimpan draf form otomatis di perangkat selama 24 jam.
4. **Verifikasi OTP Email 6 Digit & Proteksi Brute-Force (`AuthController`, `OtpService`, `routes/api.php`):**
   - Registrasi wajib verifikasi OTP (masa berlaku 5 menit, cooldown kirim ulang 45 detik), rate limiting API (`10 req/menit` auth/OTP, `15 req/menit` upload), dan penguncian UI sementara setelah 5 kali gagal login.
5. **Log Audit Aktivitas Sistem / *Audit Trail* (`AuditLog`, `StaffAdminController::auditLogs`, `Admin.tsx`):**
   - Tercatat sejak P3 sebagai kebutuhan Admin IT (`information need` no. 6), namun hilang di Bab 3–4 SRS padahal sudah diimplementasikan lengkap untuk mencatat aksi CS, Logistik, Admin, dan webhook.
6. **Pencocokan Manual (*Manual Matching*) & Status `Perlu Info Tambahan` (`StaffCsController`):**
   - Selain *auto-matching* (`UC-05`), Petugas CS dapat memasangkan barang temuan ke laporan secara manual dan meminta klarifikasi tambahan (`perlu_info`) jika bukti klaim kurang meyakinkan (hal ini sesuai dengan `UC-10 ALT-02`, namun status `perlu_info` belum tercantum dalam daftar status terkendali di Bab 3.5/UC-03).
7. **Multi-Point Origin per Stasiun, Spesifikasi Paket (`P × L × T`, Berat, Nilai), & Rumus Berat Volumetrik (`Stasiun`, `BarangTemuan`, `BiteshipService`):**
   - Setiap stasiun memiliki `alamat_posko`, `kode_pos`, dan `telepon_posko` sebagai *pickup origin*, sedangkan barang temuan memiliki atribut `berat_gram`, `panjang_cm`, `lebar_cm`, `tinggi_cm`, dan `estimasi_nilai`, dengan aturan perhitungan ongkir memakai nilai terbesar antara berat aktual dan berat volumetrik `(P × L × T) / 6000 × 1000`.
8. **Integrasi Nyata Payment Gateway (Midtrans Snap) & Kurir (Biteship) + Live Tracking 15 Status (`PaymentGatewayService`, `BiteshipService`, `WebhookController`, `shipping.ts`, `Logistics.tsx`):**
   - SRS (`Bab 1.2`, `2.4`, `EIR-04`, `EIR-05`, `UC-07`, `UC-12`) masih menyatakan layanan pembayaran dan kurir bersifat **simulasi/mock** dengan 3 status kirim sederhana. Di aplikasi, keduanya sudah terintegrasi ke API nyata (Snap checkout + callback signature + cancel/sync payment; cek tarif multi-kurir + create order + AWB otomatis + webhook tracking 15 status yang dipetakan ke 4 milestone UI + modal detail tracking di Logistik & Penumpang + dukungan `PAYMENT_OVERRIDE_AMOUNT` opsional untuk pengujian lokal).
9. **Instalasi Aplikasi Web (PWA) & Pusat Bantuan/FAQ (`manifest.webmanifest`, `sw.js`, `pwa.ts`, `Support.tsx`):**
   - SRS menyebut platform murni *Web-Only* tanpa aplikasi yang dapat diinstal, sementara aplikasi sudah mendukung PWA (*installable* ke layar utama Android/iOS/Desktop).

---

## Bagian 3 — Checklist Tindak Lanjut Tim Kelompok 1

### A. Revisi Dokumen Google Docs (Prioritas Tugas RKPL)
- [ ] **P12 (`Kelompok 1_SRS`):** Ganti placeholder cover `[NAMA SISTEM / PROYEK]` & `SRS-RKPL-[KODE]-001`, ubah status ke `Final SRS M4`, isi tabel **Riwayat dokumen**, lalu *resolve* 2 komentar dari `cinta asih`.
- [ ] **P12 (`Kelompok 1_SRS`):** Hapus semua sisa teks `Petunjuk: ...`, `[Tuliskan uraian proyek secara lengkap di sini.]`, dan kalimat *"Tahap 1 ini memuat UC-01 s.d. UC-07"* di Bab 4.2.
- [ ] **P12 (`Kelompok 1_SRS`):** Perbaiki penuh tabel **Bab 5.1 RTM** & **Bab 5.3** agar cocok dengan `FR-01..10`, `NFR-*`, `BR-01..14`, dan Screen ID `SCR-01..ADM04`.
- [ ] **P12 (`Kelompok 1_SRS`):** Isi tabel **Bab 5.2 Change Control** dengan `CHG-REQ-01..07` dari M3 serta pembaruan nyata saat implementasi (Midtrans, Biteship multi-origin, BAST loket, OTP, Audit Log, PWA).
- [ ] **P12 (`Kelompok 1_SRS`):** Perbaiki typo `3 detik3\text{ detik}3 detik`, `nspeksi`, referensi `NFR-PERF-04 sampai 06`, dan selaraskan angka `N = 41` vs `N = 42` dengan P5/P6/P7.
- [ ] **P12 (`Kelompok 1_SRS`):** Perbarui `Bab 1.2`, `2.4`, `3.1`, `3.3`, `3.5`, dan `4.2–4.7` agar mencerminkan keputusan final (*Blind Reporting*, *Guest-first*, Email aktif, integrasi nyata Midtrans/Biteship, Serah Terima QR di Loket, Audit Log, OTP, & Multi-Origin Stasiun).
- [ ] **Arsip P3–P11:** Hapus sisa kata `GrabExpress` & `Bekukan Klaim` di P3 Rev 1; centang Form A/D di P4; selaraskan angka kesimpulan `N=41` di P5 & P6; perbaiki `5.1` & diagram/ERD di M2 P7 bila masih direvisi; hapus tabel contoh `Lab A` di P11.

### B. Revisi Kode Aplikasi LoFound (Penutupan Gap Terhadap SRS)
- [ ] **RBAC Kepala Stasiun (`BR-11`):** Keluarkan peran `manager` dari route mutasi CS, Logistik, dan Admin di `routes/api.php` agar benar-benar *read-only* di server.
- [ ] **Privasi Foto KTP (`BR-09`):** Batasi `UploadController::showKtp()` hanya untuk `cs` (dan `debug` / pemilik klaim), bukan seluruh staf.
- [ ] **Dashboard Manager (`UC-13`):** Buat `avg_time` dan grafik 12 bulan di `StaffManagerController::stats()` dinamis dari database, tambahkan filter stasiun & rentang tanggal, serta gunakan ekstensi/format `.xlsx` bila diperlukan.
- [ ] **Otomasi Retensi & Kedaluwarsa (`BR-14`, `UC-07`, `CHG-REQ-07`) *(Opsional untuk Produksi)*:** Tambahkan Laravel Scheduler di `routes/console.php` untuk menandai tagihan lewat 24 jam, kandidat lewat 3×24 jam, dan barang temuan lewat `retention_days`.
