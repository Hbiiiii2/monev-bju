# Panduan Penggunaan Lengkap (Guidebook Bergambar) — MONEV Scholarship & Empowering (BJU)

Dokumen ini merupakan panduan operasional lengkap berbasis visual (*step-by-step* dengan tangkapan layar asli) untuk seluruh pengguna aplikasi **MONEV Scholarship & Empowering**, platform monitoring dan evaluasi Beasiswa Jalur Undangan (**BJU 100%**, **BJU 75%**, dan **BJU 50%**) serta program pemberdayaan / magang mahasiswa.

---

## Daftar Isi

1. [Pengenalan & Skema Beasiswa](#1-pengenalan--skema-beasiswa)
2. [Daftar 7 Peran Pengguna & Akun Demo](#2-daftar-7-peran-pengguna--akun-demo)
3. [Login & Navigasi Umum](#3-login--navigasi-umum)
4. [Tutorial Lengkap Semua Peran (Beserta Screenshot)](#4-tutorial-lengkap-semua-peran-beserta-screenshot)
   - [4.1 Mahasiswa Awardee (`student`)](#41-mahasiswa-awardee-student)
   - [4.2 Kepala Kampus (`campus_head`)](#42-kepala-kampus-campus_head)
   - [4.3 Tim Beasiswa (`scholarship_staff`)](#43-tim-beasiswa-scholarship_staff)
   - [4.4 Tim Akademik (`academic_staff`)](#44-tim-akademik-academic_staff)
   - [4.5 PIC Magang / Empowering (`internship_pic`)](#45-pic-magang--empowering-internship_pic)
   - [4.6 Mentor Magang (`internship_mentor`)](#46-mentor-magang-internship_mentor)
   - [4.7 Ketua Organisasi / HIMA / BEM (`organization_chair`)](#47-ketua-organisasi--hima--bem-organization_chair)
5. [Diagram Alur Kerja End-to-End](#5-diagram-alur-kerja-end-to-end)
6. [FAQ & Troubleshooting Singkat](#6-faq--troubleshooting-singkat)

---

## 1. Pengenalan & Skema Beasiswa

Sistem MONEV memantau kepatuhan penerima beasiswa pada **3 skema tier BJU** beserta **3 Periode Evaluasi** terpisah:

| Kode Skema | Nama Skema Beasiswa | Target Kontribusi Minimum | Target Konten Digital Wajib |
| --- | --- | --- | --- |
| `BJU-100` | Beasiswa Jalur Undangan 100% | 6 kontribusi kampus | 4 konten digital |
| `BJU-75` | Beasiswa Jalur Undangan 75% | 4 kontribusi kampus | 2 konten digital |
| `BJU-50` | Beasiswa Jalur Undangan 50% | 2 kontribusi kampus | 1 konten digital |

Perilaku utama sistem:
- **Periode Evaluasi Otomatis (*Auto-Assign*)**: Periode evaluasi dikunci otomatis mengikuti persentase beasiswa aktif milik mahasiswa (`100%`, `75%`, atau `50%`), baik pada formulir Kontribusi/Prestasi/Organisasi, halaman Target & Progress, maupun sebagai default saat PIC Magang membuat Penempatan Magang.
- **Katalog Kegiatan Kampus (`Seminar / Workshop / Delegasi`)**: Kepala Kampus mendaftarkan agenda resmi di **Kegiatan Kampus** (`/campus-events`), dan mahasiswa cukup memilih nama kegiatan di formulir kontribusi (*auto-fill*) atau memilih **Isi Manual** bila kegiatan berasal dari luar daftar.
- **Tampilan Magang Khusus Mahasiswa**: Mahasiswa hanya melihat **Logbook Magang** (`/internship-logs`) yang merangkum kartu posisi magang aktif beserta fitur **Ajukan Pindah Magang**.

---

## 2. Daftar 7 Peran Pengguna & Akun Demo

Seluruh akun demo hasil seeder memakai password standar: **`password`**.

| Peran (`UserRole`) | Email Demo Utama | Cakupan Akses | Fokus Penggunaan |
| --- | --- | --- | --- |
| **Mahasiswa Awardee** (`student`) | `mahasiswa@monev.ac.id` *(Budi)*<br>`siti@monev.ac.id`, `andi@monev.ac.id`, `dewi@monev.ac.id`<br>`<nim>@student.bju.ac.id` | Data pribadi | Lapor Kontribusi Kampus, Prestasi, Organisasi, Logbook Magang (+ Pindah Magang), cek Progress & Hasil Evaluasi, Ajukan Banding |
| **Kepala Kampus** (`campus_head`) | `kepala@monev.ac.id` *(Global)*<br>`kepala.bandung@monev.ac.id`<br>`mahfud@bsi.ac.id` | Global / per kampus | Kelola master data, pengguna & peran, **Kegiatan Kampus**, skema/periode evaluasi & bobot, review kontribusi/prestasi, finalisasi & putuskan evaluasi |
| **Tim Beasiswa** (`scholarship_staff`) | `beasiswa@monev.ac.id` | Sesuai kampus akun | Kelola daftar awardee & status penerima beasiswa, review kontribusi/prestasi, hitung ulang evaluasi, eksekusi pencabutan, pantau mutasi magang |
| **Tim Akademik** (`academic_staff`) | `akademik@monev.ac.id` *(Global)*<br>`akademik.bsd@monev.ac.id` | Global / per kampus | Pantau & import data akademik (IPS/IPK/SKS), **Review Keputusan Akademik** hasil evaluasi, penanganan banding |
| **PIC Magang** (`internship_pic`) | `pic@monev.ac.id`<br>`pic.bsd@monev.ac.id` | Sesuai kampus akun | Kelola mitra, program & penempatan magang, review logbook, evaluasi bulanan & amandemen nilai, persetujuan/mutasi **Pemindahan Magang** |
| **Mentor Magang** (`internship_mentor`) | `mentor@monev.ac.id` | Mahasiswa bimbingan | Review logbook bimbingan, isi & finalisasi evaluasi bulanan, pantau mutasi magang |
| **Ketua Organisasi** (`organization_chair`) | `bem@monev.ac.id` *(BEM)*<br>`hima.ti@monev.ac.id`, `hima.bsd@monev.ac.id` | Organisasi yang dijabat | Setujui / tolak laporan portofolio acara keanggotaan organisasi mahasiswa |

---

## 3. Login & Navigasi Umum

1. Buka `/login`, masukkan **Alamat Email** dan **Kata Sandi** (atau klik **Masuk dengan Passkey** jika perangkat sudah didaftarkan di Pengaturan Keamanan), lalu klik **Masuk**.

![Halaman Login MONEV BJU](screenshots/guidebook/00-login.png)

2. Setelah berhasil masuk:
   - **Sidebar Kiri** menyesuaikan menu berdasarkan peran akun dan menampilkan *badge* jumlah item tertunda.
   - **Bilah Atas** menyediakan tombol *Command Palette* (`Ctrl+K`), pengalih tema Terang/Gelap, lonceng **Notifikasi** (`/notifications`), dan menu profil pengguna (`/settings/profile`, `/settings/security`).

---

## 4. Tutorial Lengkap Semua Peran (Beserta Screenshot)

### 4.1 Mahasiswa Awardee (`student`)

#### Langkah 1 — Dashboard Mahasiswa (`/dashboard`)
Menampilkan ringkasan KPI (IPK terkini, jumlah kontribusi disetujui, status logbook magang, dan status evaluasi), timeline aktivitas, serta tombol akses cepat ke modul mahasiswa.

![Dashboard Mahasiswa](screenshots/guidebook/01-student-dashboard.png)

#### Langkah 2 — Memantau Nilai Akademik (`/academic-records`)
Buka **Akademik → Nilai Akademik** untuk melihat IPS, IPK, SKS semester/total, dan status akademik hasil sinkronisasi SIAKAD pada setiap periode akademik.

![Nilai Akademik Mahasiswa](screenshots/guidebook/02-student-academic.png)

#### Langkah 3 — Cek Target & Progress Kontribusi (`/contribution-progress`)
Buka **Kontribusi Kampus → Target & Progress**. **Periode Evaluasi** tampil otomatis sesuai tier beasiswa Anda (*Otomatis*), dan progres batang menunjukkan jumlah laporan yang sudah berstatus **Disetujui (`Approved`)** dibandingkan target wajib/opsional.

![Target & Progress Kontribusi Mahasiswa](screenshots/guidebook/03-student-contribution-progress.png)

#### Langkah 4 — Kelola Laporan Kontribusi Kampus (`/contributions`)
Buka **Kontribusi Kampus → Laporan Kontribusi** untuk melihat daftar laporan beserta status (`Draft`, `Diajukan`, `Perlu Revisi`, `Disetujui`, `Ditolak`). Klik **Tambah Kontribusi** untuk membuat laporan baru.

![Daftar Laporan Kontribusi Mahasiswa](screenshots/guidebook/04-student-contributions.png)

#### Langkah 5 — Mengisi Form Kontribusi (Pilih Kegiatan Kampus atau Isi Manual)
Pada dialog **Tambah Laporan Kontribusi Kampus**:
1. **Periode Evaluasi** terkunci otomatis sesuai beasiswa Anda (*Otomatis sesuai beasiswa*).
2. Pilih **Kategori Kontribusi**:
   - Pada kategori **Kepesertaan / Delegasi**, gunakan dropdown **Pilih Kegiatan Kampus (Seminar / Workshop / Delegasi)** untuk memilih acara resmi dari Kepala Kampus (waktu mulai/selesai, lokasi, dan penyelenggara otomatis terisi). Jika acara tidak ada di daftar, pilih **Isi Manual (Kegiatan tidak ada di daftar)** dan isi manual.
   - Untuk kategori **Kepanitiaan** atau **Konten Digital**, formulir otomatis menyesuaikan field yang dibutuhkan.
3. Unggah bukti/tautan pendukung lalu pilih **Simpan Draft** atau **Kirim untuk Review**.

![Form Kontribusi dengan Periode Otomatis & Pilihan Kegiatan Kampus](screenshots/guidebook/05-student-contribution-form.png)

#### Langkah 6 — Mengisi Prestasi Opsional (`/achievements`)
Buka **Prestasi (Opsional) → Daftar Prestasi** untuk melaporkan pencapaian lomba (memilih tingkat perlombaan dan peringkat) yang dihitung sebagai bonus poin evaluasi.

![Daftar Prestasi Mahasiswa](screenshots/guidebook/06-student-achievements.png)

#### Langkah 7 — Mengisi Keanggotaan & Portofolio Organisasi (`/organizations`)
Buka **Organisasi / Komunitas → Keanggotaan & Portofolio**. Pilih organisasi terdaftar (sehingga Ketua Organisasi penilai terisi otomatis sesuai masa jabatan aktif) dan tambahkan daftar portofolio acara untuk divalidasi Ketua Organisasi terlebih dahulu.

![Keanggotaan & Portofolio Organisasi Mahasiswa](screenshots/guidebook/07-student-organizations.png)

#### Langkah 8 — Logbook Magang & Posisi Magang Aktif (`/internship-logs`)
Buka **Magang (Opsional) → Logbook Magang**. Bagian atas langsung menampilkan kartu **Posisi Magang / Empowering Anda** (Mitra, Program, Divisi, Mentor, PIC, dan periode penempatan), sedangkan tabel di bawah digunakan untuk mencatat logbook sesuai divisi aktif.

![Logbook Magang dan Kartu Posisi Aktif Mahasiswa](screenshots/guidebook/08-student-internship-logs.png)

#### Langkah 9 — Mengajukan Pemindahan / Mutasi Magang
Pada kartu **Posisi Magang / Empowering Anda**, klik **Ajukan Pindah Magang** untuk membuka modal pengajuan pindah divisi atau program/mitra. Isi **Divisi Tujuan**, **Program / Mitra Tujuan** *(opsional)*, **Tanggal Efektif Diinginkan**, dan **Alasan Perpindahan**, lalu klik **Kirim Pengajuan**.

![Modal Ajukan Pemindahan Magang Mahasiswa](screenshots/guidebook/09-student-transfer-modal.png)

#### Langkah 10 — Melihat Hasil Evaluasi Semester (`/evaluations`)
Buka **Evaluasi & Laporan → Evaluasi Semester** untuk memantau skor Akademik, Kontribusi, Magang, Bonus Prestasi, tingkat kepatuhan, dan keputusan akhir beasiswa per periode.

![Hasil Evaluasi Semester Mahasiswa](screenshots/guidebook/10-student-evaluations.png)

#### Langkah 11 — Mengajukan Keberatan / Banding (`/appeals`)
Buka **Evaluasi & Laporan → Keberatan (Appeal)** (atau ajukan langsung dari rincian evaluasi final) untuk mengirimkan sanggahan disertai alasan dan bukti dukung agar ditinjau Tim Akademik/Kepala Kampus.

![Halaman Keberatan / Appeal Mahasiswa](screenshots/guidebook/11-student-appeals.png)

---

### 4.2 Kepala Kampus (`campus_head`)

#### Langkah 1 — Dashboard Eksekutif Kepala Kampus (`/dashboard`)
Menampilkan agregat KPI kampus (jumlah awardee aktif, kontribusi menunggu review, progres magang, dan statistik evaluasi semester) beserta grafik ringkasan.

![Dashboard Kepala Kampus](screenshots/guidebook/12-head-dashboard.png)

#### Langkah 2 — Mengelola Daftar Kegiatan Kampus (`/campus-events`)
Buka **Kontribusi Kampus → Kegiatan Kampus**. Klik **New Kegiatan Kampus** untuk menambahkan **Seminar Kampus**, **Workshop Kampus**, atau **Delegasi Kampus** beserta waktu, lokasi, penyelenggara, dan cakupan kampus. Kegiatan berstatus `Aktif` otomatis muncul sebagai pilihan di formulir kontribusi mahasiswa.

![Manajemen Kegiatan Kampus oleh Kepala Kampus](screenshots/guidebook/13-head-campus-events.png)

#### Langkah 3 — Review & Approval Kontribusi Mahasiswa (`/contributions`)
Buka **Kontribusi Kampus → Laporan Kontribusi**, filter status `Diajukan`, klik pratinjau/detail untuk memeriksa lampiran bukti, lalu berikan keputusan **Setujui**, **Minta Revisi**, atau **Tolak**.

![Review Kontribusi Mahasiswa oleh Kepala Kampus](screenshots/guidebook/14-head-contributions.png)

#### Langkah 4 — Mengatur Periode Evaluasi & Bobot Penilaian (`/evaluation-periods`)
Buka **Awardee & Kebijakan → Periode Evaluasi & Bobot** untuk memantau atau menyesuaikan 3 periode evaluasi (`BJU 100%`, `BJU 75%`, `BJU 50%`), bobot `Akademik / Kontribusi / Magang` (total 100%), minimum IPK/IPS, dan batas bonus prestasi.

![Periode Evaluasi & Bobot](screenshots/guidebook/15-head-evaluation-periods.png)

#### Langkah 5 — Mengatur Target Kontribusi per Periode (`/contribution-targets`)
Buka **Kontribusi Kampus → Target per Periode** untuk menentukan jumlah minimum kegiatan wajib/opsional pada masing-masing kategori untuk periode evaluasi `100%`, `75%`, dan `50%`.

![Target Kontribusi per Periode](screenshots/guidebook/16-head-contribution-targets.png)

#### Langkah 6 — Hitung Ulang, Finalisasi & Keputusan Evaluasi Semester (`/evaluations`)
Buka **Evaluasi & Laporan → Evaluasi Semester**. Pilih periode evaluasi, klik **Hitung Ulang**, tinjau kesiapan data (*readiness*) & rekomendasi sistem, lakukan **Finalisasi**, lalu tetapkan **Keputusan Beasiswa** (`Lanjut` / `Cabut`) untuk diteruskan ke Tim Akademik.

![Evaluasi Semester Kepala Kampus](screenshots/guidebook/17-head-evaluations.png)

#### Langkah 7 — Kelola Data Awardee (`/students`) & Program Beasiswa (`/scholarships`)
Gunakan menu **Awardee & Kebijakan → Daftar Awardee** untuk melihat profil lengkap mahasiswa, serta **Program Beasiswa** untuk mengelola ketentuan tiap tier skema (`BJU-100`, `BJU-75`, `BJU-50`).

![Daftar Awardee Kepala Kampus](screenshots/guidebook/18-head-students.png)

![Program Beasiswa](screenshots/guidebook/19-head-scholarships.png)

#### Langkah 8 — Manajemen Pengguna & Peran (`/users`)
Buka **Administrasi → Pengguna & Peran**. Di sini Kepala Kampus dapat menambah akun baru dan menentukan peran (`CampusHead`, `ScholarshipStaff`, `AcademicStaff`, `InternshipPic`, `InternshipMentor`, `OrganizationChair`, atau `Student`) beserta penempatan kampusnya.

![Manajemen Pengguna & Peran](screenshots/guidebook/20-head-users.png)

#### Langkah 9 — Laporan & Ekspor (`/reports`) dan Audit Log (`/logs/activity`)
Gunakan **Laporan & Ekspor** untuk mengunduh rekap evaluasi/kontribusi/magang, serta **Audit Log** untuk melacak seluruh aktivitas penting (approval, perubahan periode, transfer magang, hingga keputusan beasiswa).

![Laporan & Ekspor](screenshots/guidebook/21-head-reports.png)

![Audit Log Sistem](screenshots/guidebook/22-head-audit-logs.png)

---

### 4.3 Tim Beasiswa (`scholarship_staff`)

#### Langkah 1 — Dashboard Tim Beasiswa (`/dashboard`)
Menampilkan statistik penerima beasiswa di kampus, antrean review kontribusi, status kesiapan evaluasi, dan ringkasan kepatuhan awardee.

![Dashboard Tim Beasiswa](screenshots/guidebook/23-staff-dashboard.png)

#### Langkah 2 — Kelola Penerima & Tier Beasiswa (`/scholarship-recipients`)
Buka **Awardee & Kebijakan → Penerima Beasiswa** untuk menetapkan mahasiswa ke skema `BJU 100%`, `BJU 75%`, atau `BJU 50%` serta memperbarui status penerima (`Aktif`, `Dalam Monitoring`, `Dicabut`, dll.). Penetapan ini otomatis menentukan periode evaluasi mahasiswa yang bersangkutan.

![Penerima Beasiswa - Tim Beasiswa](screenshots/guidebook/24-staff-recipients.png)

#### Langkah 3 — Persiapan Evaluasi & Eksekusi Administratif (`/evaluations`)
Buka **Evaluasi & Laporan → Evaluasi Semester** untuk melakukan perhitungan awal, memantau *missing data* awardee, serta mengeksekusi pencabutan beasiswa setelah disetujui Tim Akademik.

![Evaluasi Semester - Tim Beasiswa](screenshots/guidebook/25-staff-evaluations.png)

#### Langkah 4 — Monitoring Pemindahan Magang (`/internship-transfers`)
Buka **Magang (Opsional) → Pemindahan Magang** untuk memantau mutasi divisi/program/mentor awardee secara *read-only*. Tim Beasiswa juga dapat meninjau **Kegiatan Kampus** (`/campus-events`) dan **Laporan & Ekspor** (`/reports`).

![Monitoring Pemindahan Magang - Tim Beasiswa](screenshots/guidebook/26-staff-transfers.png)

---

### 4.4 Tim Akademik (`academic_staff`)

#### Langkah 1 — Dashboard Tim Akademik (`/dashboard`)
Menampilkan jumlah keputusan evaluasi yang menunggu review akademik, status banding terbuka, dan ringkasan catatan akademik kampus.

![Dashboard Tim Akademik](screenshots/guidebook/27-academic-dashboard.png)

#### Langkah 2 — Monitoring & Import Data Akademik (`/academic-records`)
Buka **Akademik → Nilai Akademik** untuk meninjau IPS/IPK/SKS/status mahasiswa dan mengunggah data CSV resmi SIAKAD jika sinkronisasi otomatis belum aktif.

![Monitoring Nilai Akademik - Tim Akademik](screenshots/guidebook/28-academic-records.png)

#### Langkah 3 — Review Keputusan Akademik (`/academic-reviews`)
Buka **Evaluasi & Laporan → Review Keputusan Akademik**. Halaman ini menampilkan antrean rekomendasi keputusan beasiswa dari Kepala Kampus. Klik **Buka Rincian Evaluasi** bila perlu memeriksa detail skor, lalu pilih **Setujui Hasil** atau **Kembalikan ke Kepala Kampus** dengan catatan akademik.

![Review Keputusan Akademik - Tim Akademik](screenshots/guidebook/29-academic-reviews.png)

#### Langkah 4 — Penanganan Keberatan / Appeal (`/appeals`)
Buka **Evaluasi & Laporan → Keberatan (Appeal)** untuk meninjau banding yang diajukan mahasiswa terhadap keputusan evaluasi dan memberikan keputusan resmi (`Diterima/Dibatalkan` atau `Ditolak/Dipertahankan`).

![Halaman Keberatan / Appeal - Tim Akademik](screenshots/guidebook/30-academic-appeals.png)

---

### 4.5 PIC Magang / Empowering (`internship_pic`)

#### Langkah 1 — Dashboard PIC Magang (`/dashboard`)
Menampilkan jumlah penempatan magang aktif, logbook menunggu review, status evaluasi bulanan, dan pengajuan pemindahan magang yang perlu ditindaklanjuti.

![Dashboard PIC Magang](screenshots/guidebook/31-pic-dashboard.png)

#### Langkah 2 — Kelola Mitra & Program Magang (`/internship-partners` & `/internship-programs`)
Tambahkan daftar institusi/perusahaan mitra beserta kontak PIC mitra pada **Mitra Magang**, lalu buat periode program magang pada **Program Magang**.

![Mitra Magang - PIC Magang](screenshots/guidebook/32-pic-partners.png)

![Program Magang - PIC Magang](screenshots/guidebook/33-pic-programs.png)

#### Langkah 3 — Penempatan Magang (`/internship-assignments`)
Buka **Magang (Opsional) → Penempatan Magang**, klik **New Penempatan Magang**. Pilih mahasiswa (label menampilkan tier beasiswa), program/mitra, divisi (`Media`, `EO`, `Marketing`, `IT Support`), dan mentor. **Periode Evaluasi** boleh dikosongkan agar otomatis mengikuti tier beasiswa mahasiswa. Tersedia pula tombol aksi cepat mutasi magang langsung pada setiap baris.

![Penempatan Magang - PIC Magang](screenshots/guidebook/34-pic-assignments.png)

#### Langkah 4 — Review Logbook & Penilaian Evaluasi Bulanan (`/internship-logs` & `/internship-evaluations`)
Pantau logbook harian mahasiswa di **Logbook Magang** dan kelola penilaian bulanan berbasis kriteria di **Evaluasi Bulanan** (termasuk fitur *Amandemen Nilai* jika nilai final perlu direvisi dengan jejak audit).

![Review Logbook Magang - PIC Magang](screenshots/guidebook/35-pic-logs.png)

![Evaluasi Bulanan - PIC Magang](screenshots/guidebook/36-pic-evaluations.png)

#### Langkah 5 — Memproses & Melakukan Pemindahan Magang (`/internship-transfers`)
Buka **Magang (Opsional) → Pemindahan Magang**:
- **Persetujuan Pengajuan Mahasiswa**: setujui pengajuan `Pending` (dapat sekaligus menunjuk mentor baru) atau tolak dengan alasan wajib.
- **Mutasi Langsung**: klik **+ Pindahkan Mahasiswa** untuk langsung memindahkan mahasiswa ke divisi/program/mentor baru tanpa menghilangkan histori divisi pada logbook lama.

![Monitoring & Pemindahan Magang - PIC Magang](screenshots/guidebook/37-pic-transfers.png)

---

### 4.6 Mentor Magang (`internship_mentor`)

#### Langkah 1 — Dashboard Mentor Magang (`/dashboard`)
Menampilkan ringkasan peserta bimbingan, logbook masuk yang menunggu persetujuan mentor, dan pengingat evaluasi bulanan.

![Dashboard Mentor Magang](screenshots/guidebook/38-mentor-dashboard.png)

#### Langkah 2 — Review Logbook Mahasiswa Bimbingan (`/internship-logs`)
Buka **Magang (Opsional) → Logbook Magang** untuk melihat logbook khusus mahasiswa yang sedang Anda bimbing. Klik pratinjau lalu berikan keputusan **Setujui**, **Minta Revisi**, atau **Tolak**.

![Review Logbook Bimbingan - Mentor Magang](screenshots/guidebook/39-mentor-logs.png)

#### Langkah 3 — Pengisian & Finalisasi Evaluasi Bulanan (`/internship-evaluations`)
Buka **Magang (Opsional) → Evaluasi Bulanan** untuk menginput skor seluruh kriteria penilaian mahasiswa bimbingan setiap bulan dan melakukan **Finalisasi** agar nilai masuk ke perhitungan Evaluasi Semester.

![Evaluasi Bulanan - Mentor Magang](screenshots/guidebook/40-mentor-evaluations.png)

#### Langkah 4 — Monitoring Pemindahan Magang (`/internship-transfers`)
Buka **Magang (Opsional) → Pemindahan Magang** untuk memantau riwayat perpindahan masuk/keluar mahasiswa bimbingan Anda secara *read-only*.

![Monitoring Pemindahan Magang - Mentor Magang](screenshots/guidebook/41-mentor-transfers.png)

---

### 4.7 Ketua Organisasi / HIMA / BEM (`organization_chair`)

#### Langkah 1 — Dashboard Ketua Organisasi (`/dashboard`)
Menampilkan ringkasan portofolio acara organisasi yang menunggu verifikasi, jumlah yang telah disetujui/ditolak, serta identitas organisasi & masa jabatan aktif Anda.

![Dashboard Ketua Organisasi](screenshots/guidebook/42-chair-dashboard.png)

#### Langkah 2 — Approval Portofolio Acara Organisasi (`/organization-approvals`)
Buka **Organisasi / Komunitas → Approval Ketua Organisasi**. Periksa daftar acara yang dilaporkan mahasiswa (jabatan, waktu pelaksanaan, lokasi, jobdesk acara, deskripsi, dan lampiran bukti), lalu klik **Setujui Acara** atau **Tolak Acara** (dengan catatan penolakan).

![Approval Portofolio Acara - Ketua Organisasi](screenshots/guidebook/43-chair-approvals.png)

#### Langkah 3 — Melihat Daftar Keanggotaan & Portofolio (`/organizations`)
Buka **Organisasi / Komunitas → Keanggotaan & Portofolio** untuk melihat daftar keanggotaan mahasiswa pada organisasi yang Anda pimpin secara *read-only* beserta progres persetujuan acaranya.

![Daftar Keanggotaan & Portofolio - Ketua Organisasi](screenshots/guidebook/44-chair-organizations.png)

---

## 5. Diagram Alur Kerja End-to-End

### 5.1 Alur Kontribusi Kampus & Katalog Kegiatan Resmi
```mermaid
flowchart LR
    K["Kepala Kampus: Input Kegiatan Kampus (Seminar/Workshop/Delegasi)"] --> F["Mahasiswa: Buka Laporan Kontribusi"]
    F --> P{"Periode Evaluasi Otomatis Sesuai Tier BJU"}
    P --> S{"Pilih Kegiatan Kampus atau Isi Manual"}
    S --> D["Simpan Draft / Kirim untuk Review"]
    D --> R["Kepala Kampus / Tim Beasiswa: Review & Approval"]
    R -->|Disetujui| T["Masuk ke Progress Target & Evaluasi Semester"]
    R -->|Perlu Revisi| F
```

### 5.2 Alur Logbook & Pemindahan Magang (`Empowering`)
```mermaid
flowchart LR
    PIC["PIC Magang: Buat Penempatan & Tunjuk Mentor"] --> LOG["Mahasiswa: Lihat Posisi Aktif & Isi Logbook Magang"]
    LOG --> REV["Mentor / PIC: Review Logbook & Isi Evaluasi Bulanan"]
    LOG --> REQ["Mahasiswa: Ajukan Pindah Magang"]
    PIC --> DIR["PIC: Mutasi Langsung / Putuskan Pengajuan"]
    REQ --> DIR
    DIR -->|Disetujui| UPD["Update Divisi/Program & Mentor (Histori Logbook Lama Tetap Utuh)"]
```

### 5.3 Alur Evaluasi Semester, Review Akademik & Banding
```mermaid
flowchart LR
    DATA["Akademik + Kontribusi Disetujui + Magang Final + Bonus Prestasi"] --> ENG["Evaluation Engine: Hitung Skor & Rekomendasi"]
    ENG --> FIN["Kepala Kampus: Finalisasi & Tetapkan Keputusan"]
    FIN --> AKAD["Tim Akademik: Review Keputusan Akademik"]
    AKAD -->|Disetujui| EXEC["Tim Beasiswa / Kepala Kampus: Eksekusi Status Penerima"]
    FIN -->|Keberatan Mahasiswa| APP["Alur Keberatan / Appeal"]
    APP --> AKAD
```

---

## 6. FAQ & Troubleshooting Singkat

1. **Mengapa dropdown Periode Evaluasi mahasiswa tidak menampilkan tier BJU lain?**
   - Periode Evaluasi dikunci otomatis berdasarkan skema beasiswa aktif milik mahasiswa (`BJU-100`, `BJU-75`, atau `BJU-50`) agar klaim kontribusi dan target selalu konsisten. Jika tier mahasiswa salah, perbaiki melalui **Penerima Beasiswa** (`/scholarship-recipients`).

2. **Nama seminar/workshop yang diikuti mahasiswa tidak ada di dropdown Kegiatan Kampus?**
   - Pilih **Isi Manual (Kegiatan tidak ada di daftar)** di urutan teratas dropdown *Pilih Kegiatan Kampus*, lalu ketik nama kegiatan, waktu, dan lokasi secara manual. Kepala Kampus juga dapat menambahkannya di `/campus-events`.

3. **Mengapa akun Mahasiswa tidak melihat menu Penempatan Magang dan Evaluasi Bulanan?**
   - Kedua menu tersebut sengaja disembunyikan dari mahasiswa agar fokus pada pengisian **Logbook Magang** (`/internship-logs`). Detail posisi magang aktif tetap tampil lengkap di kartu bagian atas halaman Logbook Magang.

4. **Mengapa laporan Kontribusi yang sudah dikirim tidak bisa diedit atau dihapus?**
   - Hanya laporan berstatus `Draft` dan `Perlu Revisi` yang boleh diubah mahasiswa demi menjaga jejak audit setelah diajukan atau disetujui.

5. **Apa syarat nilai Magang dan Kontribusi masuk ke perhitungan Evaluasi Semester?**
   - Kontribusi kampus harus berstatus **Disetujui (`Approved`)**, sedangkan Evaluasi Bulanan magang harus berstatus **Final (`Finalized`)** oleh Mentor atau PIC Magang.
