# Rencana Rebuild: Aplikasi PPG Jamsirat Bekasi Barat

> **Dari**: HRIS (Human Resource Information System)  
> **Menjadi**: Sistem Manajemen PPG Bekasi Barat  
> **Stack**: Laravel 7 + Vue.js + Inertia.js (tidak berubah)  
> **Database**: MySQL  

---

## Daftar Isi

1. [Gambaran Sistem](#1-gambaran-sistem)
2. [Struktur Hierarki Organisasi](#2-struktur-hierarki-organisasi)
3. [Role & Permission](#3-role--permission)
4. [Modul Aplikasi](#4-modul-aplikasi)
5. [Desain Database](#5-desain-database)
6. [Arsitektur Teknis](#6-arsitektur-teknis)
7. [Peta Komponen yang Dipertahankan](#7-peta-komponen-yang-dipertahankan)
8. [Phase Eksekusi](#8-phase-eksekusi)
9. [Checklist Detail per Phase](#9-checklist-detail-per-phase)

---

## 1. Gambaran Sistem

Aplikasi PPG Bekasi Barat adalah sistem informasi manajemen untuk organisasi PPG (Persatuan/Program Guru/Gerakan) di wilayah Bekasi Barat yang mengelola:

- **Data Santri** — identitas, riwayat, dan status keanggotaan
- **Absensi Santri** — kehadiran per kegiatan/pertemuan
- **Agenda Kegiatan** — pelaporan kegiatan oleh tiap tingkatan organisasi
- **Hierarki Organisasi** — struktur Daerah → Desa → Kelompok
- **Manajemen Role** — hanya Admin yang bisa kelola role, Super Admin akses penuh

---

## 2. Struktur Hierarki Organisasi

```
SUPER ADMIN
    │
    └── ADMIN
            │
            └── DAERAH (Tingkat Wilayah/Kabupaten)
                    │
                    └── DESA (Tingkat Kelurahan/Desa)
                            │
                            └── KELOMPOK (Tingkat Ranting/Unit Terkecil)
```

### Penjelasan Tingkatan

| Tingkat    | Scope Data                                  | Contoh Posisi                         |
|------------|---------------------------------------------|---------------------------------------|
| Daerah     | Bisa lihat semua data Desa & Kelompok di bawahnya | Ketua Daerah, Sekretaris Daerah  |
| Desa       | Bisa lihat semua data Kelompok di bawahnya  | Ketua Desa, Sekretaris Desa           |
| Kelompok   | Hanya data kelompoknya sendiri              | Ketua Kelompok, Bendahara, Anggota    |

### Aturan Akses Data (Hierarki ke Bawah)

- Daerah dapat melihat & merekap data seluruh Desa dan Kelompok di bawahnya
- Desa dapat melihat & merekap data seluruh Kelompok di bawahnya
- Kelompok hanya dapat mengelola data internal kelompok sendiri
- Admin dapat mengelola semua data tanpa batasan hierarki
- Super Admin memiliki akses penuh ke seluruh sistem

---

## 3. Role & Permission

### Daftar Role Default

| Role          | Level      | Dikelola Oleh | Deskripsi                                      |
|---------------|------------|---------------|------------------------------------------------|
| `super_admin` | System     | System        | Akses penuh, tidak bisa dihapus                |
| `admin`       | System     | Super Admin   | Kelola user, role, dan konfigurasi sistem      |
| `ketua_daerah`| Daerah     | Admin         | Pimpinan tingkat daerah                        |
| `sekretaris_daerah` | Daerah | Admin      | Sekretaris tingkat daerah                      |
| `bendahara_daerah` | Daerah | Admin       | Bendahara tingkat daerah                       |
| `ketua_desa`  | Desa       | Admin         | Pimpinan tingkat desa                          |
| `sekretaris_desa` | Desa   | Admin         | Sekretaris tingkat desa                        |
| `bendahara_desa` | Desa    | Admin         | Bendahara tingkat desa                         |
| `ketua_kelompok` | Kelompok | Admin       | Pimpinan tingkat kelompok                      |
| `sekretaris_kelompok` | Kelompok | Admin | Sekretaris tingkat kelompok                  |
| `anggota`     | Kelompok   | Admin         | Anggota biasa                                  |

### Matriks Permission per Modul

| Permission                  | Super Admin | Admin | Ketua Daerah | Ketua Desa | Ketua Kelompok | Anggota |
|-----------------------------|:-----------:|:-----:|:------------:|:----------:|:--------------:|:-------:|
| Kelola Role & User          | ✅          | ✅    | ❌           | ❌         | ❌             | ❌      |
| Kelola Konfigurasi Sistem   | ✅          | ✅    | ❌           | ❌         | ❌             | ❌      |
| Input Data Santri           | ✅          | ✅    | ✅           | ✅         | ✅             | ❌      |
| Lihat Data Santri (semua)   | ✅          | ✅    | ✅ (daerahnya)| ✅ (desanya)| ✅ (kelompoknya)| ❌    |
| Input Absensi               | ✅          | ✅    | ✅           | ✅         | ✅             | ❌      |
| Lihat Rekap Absensi         | ✅          | ✅    | ✅ (daerahnya)| ✅ (desanya)| ✅ (kelompoknya)| ❌    |
| Buat Agenda Kegiatan        | ✅          | ✅    | ✅           | ✅         | ✅             | ❌      |
| Approve Agenda              | ✅          | ✅    | ✅ (desa bawahnya)| ✅ (kelompok bawahnya)| ❌  | ❌ |
| Lihat Laporan               | ✅          | ✅    | ✅ (daerahnya)| ✅ (desanya)| ✅ (kelompoknya)| ❌    |
| Export Data                 | ✅          | ✅    | ✅           | ✅         | ❌             | ❌      |

> Role selain `super_admin` hanya bisa dibuat/diedit/dihapus oleh **Admin**.

---

## 4. Modul Aplikasi

### 4.1 Modul Autentikasi
- Login / Logout
- Lupa password & reset via email
- Session management
- Middleware hierarki (scope data per level)

### 4.2 Modul Manajemen Wilayah
Mengelola struktur organisasi:

**Sub-modul:**
- **Daerah** — CRUD data daerah (nama, kode, alamat, koordinator)
- **Desa** — CRUD data desa, relasi ke Daerah
- **Kelompok** — CRUD data kelompok, relasi ke Desa

### 4.3 Modul Manajemen User & Role
- CRUD user akun (hanya Admin & Super Admin)
- Assign role ke user
- Assign user ke wilayah (Daerah/Desa/Kelompok)
- CRUD role kustom (hanya Admin & Super Admin)
- Assign permission ke role

### 4.4 Modul Data Santri
Data master seluruh santri/anggota:

**Field utama:**
- NIK / No. Anggota (auto-generate)
- Nama lengkap
- Tanggal lahir / Tempat lahir
- Jenis kelamin
- Alamat lengkap
- No. HP / WhatsApp
- Foto profil
- Status aktif/non-aktif
- Tanggal bergabung
- Kelompok (relasi ke tabel Kelompok)
- Catatan tambahan

**Fitur:**
- CRUD data santri
- Filter berdasarkan wilayah (Daerah/Desa/Kelompok)
- Pencarian by nama / NIK / nomor anggota
- Import massal via Excel
- Export data ke Excel/PDF
- Riwayat perubahan data santri

### 4.5 Modul Absensi Santri
Kehadiran santri per kegiatan/pertemuan:

**Field absensi:**
- Referensi ke Agenda Kegiatan (opsional, bisa standalone)
- Tanggal & waktu
- Daftar santri + status kehadiran (Hadir / Izin / Alpha / Sakit)
- Keterangan
- Dicatat oleh (user)
- Kelompok penyelenggara

**Fitur:**
- Input absensi per kegiatan (checklist santri)
- Rekap kehadiran per santri (persentase)
- Rekap kehadiran per kelompok/desa/daerah
- Filter by periode (minggu/bulan/tahun)
- Export rekap absensi ke Excel/PDF

### 4.6 Modul Agenda Kegiatan
Pelaporan dan dokumentasi kegiatan per tingkatan:

**Field agenda:**
- Judul kegiatan
- Deskripsi / tujuan
- Tanggal & waktu pelaksanaan
- Tempat
- Tingkatan penyelenggara (Daerah / Desa / Kelompok)
- Wilayah penyelenggara (relasi ke tabel Daerah/Desa/Kelompok)
- Status (Draft / Diajukan / Disetujui / Ditolak / Selesai)
- Dokumentasi (foto/file upload)
- Peserta (jumlah / daftar santri)
- Catatan dari atasan (approval/rejection note)
- Dibuat oleh (user)

**Alur Status Agenda:**
```
Draft → Diajukan → [Disetujui / Ditolak] → Selesai
```

**Fitur:**
- CRUD agenda per tingkatan
- Upload dokumentasi (foto/PDF)
- Approval agenda oleh tingkatan di atasnya
- Notifikasi status agenda
- Rekap agenda per periode per wilayah
- Timeline kegiatan

### 4.7 Modul Dashboard
Dashboard berbeda per role:

**Super Admin / Admin:**
- Total santri aktif seluruh wilayah
- Grafik absensi agregat
- Daftar agenda terbaru semua tingkatan
- Statistik per Daerah

**Daerah:**
- Total santri di wilayah daerah
- Rekap absensi per Desa
- Daftar agenda Desa & Kelompok yang butuh approval
- Statistik kelompok aktif

**Desa:**
- Total santri di wilayah desa
- Rekap absensi per Kelompok
- Daftar agenda Kelompok yang butuh approval

**Kelompok:**
- Total santri kelompok
- Rekap absensi kelompok bulan ini
- Daftar agenda kelompok

### 4.8 Modul Laporan
- Laporan absensi (per santri / per kelompok / per periode)
- Laporan kegiatan (per wilayah / per periode)
- Laporan data santri (aktif/non-aktif, sebaran wilayah)
- Semua dapat di-export ke Excel dan PDF

### 4.9 Modul Konfigurasi Sistem
- Pengaturan nama organisasi, logo
- Pengaturan format nomor anggota
- Pengaturan email notifikasi
- Manajemen tahun periode aktif

---

## 5. Desain Database

### Tabel Utama (Baru / Dimodifikasi)

```sql
-- Wilayah
wilayah_daerah      (id, kode, nama, alamat, created_by, timestamps)
wilayah_desa        (id, daerah_id, kode, nama, alamat, created_by, timestamps)
wilayah_kelompok    (id, desa_id, kode, nama, alamat, created_by, timestamps)

-- Role & User
roles               (id, name, slug, level[system/daerah/desa/kelompok], guard_name, timestamps)
role_user           (role_id, user_id)
users               (id, name, email, password, level, wilayah_type, wilayah_id, is_active, timestamps)

-- Santri
santri              (id, no_anggota, nik, nama, tempat_lahir, tgl_lahir,
                     jenis_kelamin, alamat, no_hp, foto, status,
                     kelompok_id, tgl_bergabung, catatan, timestamps, deleted_at)

santri_history      (id, santri_id, field_changed, old_value, new_value,
                     changed_by, timestamps)

-- Absensi
absensi             (id, agenda_id[nullable], kelompok_id, judul,
                     tanggal, dicatat_oleh, timestamps)

absensi_detail      (id, absensi_id, santri_id,
                     status[hadir/izin/sakit/alpha], keterangan, timestamps)

-- Agenda Kegiatan
agenda              (id, judul, deskripsi, tujuan, tempat,
                     tgl_mulai, tgl_selesai,
                     penyelenggara_type[daerah/desa/kelompok],
                     penyelenggara_id,
                     status[draft/diajukan/disetujui/ditolak/selesai],
                     catatan_approver, disetujui_oleh, tgl_disetujui,
                     dibuat_oleh, timestamps, deleted_at)

agenda_dokumentasi  (id, agenda_id, file_path, file_type, keterangan,
                     uploaded_by, timestamps)

agenda_peserta      (id, agenda_id, santri_id, timestamps)

-- Konfigurasi
app_config          (id, key, value, timestamps)
```

### Tabel yang Dipertahankan dari HRIS
- `users` — dimodifikasi (tambah kolom level & wilayah)
- `notifications` — dipertahankan
- `activity_log` — dipertahankan (audit trail)
- `failed_jobs`, `jobs` — dipertahankan (queue)

### Tabel HRIS yang Dihapus
Semua tabel terkait employee, leave, permit, overtime, attendance karyawan, working hours, submission approval, warning letter, dan HOPES integration.

---

## 6. Arsitektur Teknis

### Backend (Laravel 7)
```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/               ← Dipertahankan & disesuaikan
│   │   ├── Admin/
│   │   │   ├── UserController.php
│   │   │   ├── RoleController.php
│   │   │   └── AppConfigController.php
│   │   ├── Wilayah/
│   │   │   ├── DaerahController.php
│   │   │   ├── DesaController.php
│   │   │   └── KelompokController.php
│   │   ├── SantriController.php
│   │   ├── AbsensiController.php
│   │   ├── AgendaController.php
│   │   ├── LaporanController.php
│   │   └── DashboardController.php
│   └── Middleware/
│       ├── CheckRole.php        ← Baru
│       └── ScopeByWilayah.php  ← Baru
├── Models/
│   ├── User.php                ← Dimodifikasi
│   ├── Role.php                ← Baru
│   ├── WilayahDaerah.php       ← Baru
│   ├── WilayahDesa.php         ← Baru
│   ├── WilayahKelompok.php     ← Baru
│   ├── Santri.php              ← Baru
│   ├── Absensi.php             ← Baru
│   ├── AbsensiDetail.php       ← Baru
│   ├── Agenda.php              ← Baru
│   ├── AgendaDokumentasi.php   ← Baru
│   └── AppConfig.php           ← Dipertahankan
├── Policies/                   ← Dibuat ulang sesuai modul baru
└── Events/ & Listeners/        ← Dibuat ulang (notifikasi agenda)
```

### Frontend (Vue.js + Inertia.js)
```
resources/js/
├── Pages/
│   ├── Auth/                   ← Dipertahankan & re-style
│   ├── Dashboard/              ← Dibuat ulang (per role)
│   ├── Admin/
│   │   ├── User/
│   │   ├── Role/
│   │   └── Config/
│   ├── Wilayah/
│   │   ├── Daerah/
│   │   ├── Desa/
│   │   └── Kelompok/
│   ├── Santri/
│   ├── Absensi/
│   ├── Agenda/
│   └── Laporan/
└── Shared/
    ├── Layout.vue              ← Dimodifikasi
    ├── Navbar.vue              ← Dimodifikasi
    └── Components/             ← Reuse yang relevan
```

---

## 7. Peta Komponen yang Dipertahankan

### Dari HRIS yang DIPERTAHANKAN (reuse/modifikasi ringan)

| Komponen             | Jenis       | Aksi           | Keterangan                                 |
|----------------------|-------------|----------------|--------------------------------------------|
| Auth controllers     | Controller  | Modifikasi     | Login/forgot password tetap dipakai        |
| AppConfig model      | Model       | Modifikasi     | Ubah field yang relevan                    |
| Activity log         | System      | Pertahankan    | Audit trail tetap dibutuhkan               |
| Notification system  | System      | Pertahankan    | Notifikasi agenda approval                 |
| Email templates      | Blade       | Modifikasi     | Ubah konten untuk PPG                      |
| Pagination component | Vue         | Pertahankan    | Komponen generik                           |
| Alert component      | Vue         | Pertahankan    | Komponen generik                           |
| Breadcrumb component | Vue         | Pertahankan    | Komponen generik                           |
| Search component     | Vue         | Pertahankan    | Komponen generik                           |
| Upload image         | Vue         | Pertahankan    | Untuk foto santri & dokumentasi            |
| Editor (rich text)   | Vue         | Pertahankan    | Untuk deskripsi agenda                     |
| Export (Excel/PDF)   | Package     | Pertahankan    | Maatwebsite/Excel & DomPDF                 |
| Login layout         | Vue         | Modifikasi     | Ubah branding                              |
| User layout          | Vue         | Modifikasi     | Sesuaikan menu & sidebar                   |
| Queue/Jobs system    | System      | Pertahankan    | Untuk async notifikasi                     |

### Dari HRIS yang DIHAPUS

| Komponen                        | Alasan Dihapus                            |
|---------------------------------|-------------------------------------------|
| Semua controller Employee       | Tidak relevan (bukan sistem karyawan)     |
| Leave, Permit, Overtime modules | Tidak relevan                             |
| Attendance karyawan             | Diganti absensi santri                    |
| HOPES API integration           | Tidak dibutuhkan                          |
| Warning letter system           | Tidak relevan                             |
| Device/fingerprint management   | Tidak relevan                             |
| Dual database (opis_db)         | Disederhanakan ke 1 database              |
| JWT Auth (mobile API)           | Fase awal web-only, bisa ditambahkan nanti|

---

## 8. Phase Eksekusi

### Ringkasan Phase

| Phase | Nama                         | Durasi Estimasi | Status   |
|-------|------------------------------|-----------------|----------|
| 0     | Persiapan & Cleanup          | 3 hari          | Pending  |
| 1     | Auth & Hierarki Role         | 1 minggu        | Pending  |
| 2     | Manajemen Wilayah            | 3-4 hari        | Pending  |
| 3     | Data Santri                  | 1 minggu        | Pending  |
| 4     | Absensi Santri               | 1 minggu        | Pending  |
| 5     | Agenda Kegiatan              | 1.5 minggu      | Pending  |
| 6     | Dashboard & Laporan          | 1 minggu        | Pending  |
| 7     | Testing & Polish             | 3-4 hari        | Pending  |

**Total estimasi**: ~7-8 minggu

---

## 9. Checklist Detail per Phase

---

### PHASE 0 — Persiapan & Cleanup
> Bersihkan codebase HRIS, siapkan fondasi PPG

- [ ] Backup full project & database HRIS
- [ ] Buat branch baru `feature/ppg-rebuild` di git
- [ ] Hapus migration HRIS yang tidak diperlukan
- [ ] Drop tabel-tabel HRIS lama dari database
- [ ] Hapus controllers yang tidak dipakai (Employee, Leave, Permit, Overtime, dll)
- [ ] Hapus models yang tidak dipakai
- [ ] Hapus routes yang tidak dipakai di `web.php` dan `api.php`
- [ ] Hapus Vue pages & komponen yang tidak dipakai
- [ ] Hapus email templates HRIS
- [ ] Hapus jobs HRIS (PostToHopesJob)
- [ ] Hapus events & listeners HRIS
- [ ] Hapus config `hopes.php`
- [ ] Update `config/database.php` — hapus koneksi `opis_db`
- [ ] Update `.env.example` — sesuaikan variabel
- [ ] Update `composer.json` — hapus package yang tidak terpakai (ctwillie/expo jika tidak butuh push notif)
- [ ] Update nama aplikasi di `config/app.php` → "PPG Bekasi Barat"

---

### PHASE 1 — Auth & Hierarki Role
> Sistem login dan manajemen role/user berbasis hierarki

**Database:**
- [ ] Buat migration `create_roles_table` (id, name, slug, level, timestamps)
- [ ] Buat migration `create_role_permissions_table`
- [ ] Modifikasi migration `users` — tambah kolom: `role_id`, `level`, `wilayah_type`, `wilayah_id`, `is_active`
- [ ] Buat seeder `RoleSeeder` — isi role default
- [ ] Buat seeder `UserSeeder` — isi super_admin default

**Backend:**
- [ ] Buat model `Role.php` dengan relasi ke User
- [ ] Modifikasi model `User.php` — relasi ke Role & wilayah, helper method `isSuperAdmin()`, `isAdmin()`, `getWilayah()`, `canAccessWilayah()`
- [ ] Buat middleware `CheckRole.php` — validasi role user
- [ ] Buat middleware `ScopeByWilayah.php` — scope query berdasarkan wilayah user
- [ ] Buat `Admin/RoleController.php` — CRUD role (hanya admin)
- [ ] Buat `Admin/UserController.php` — CRUD user, assign role & wilayah
- [ ] Modifikasi Auth controllers — sesuaikan redirect setelah login berdasarkan role
- [ ] Buat policies untuk Role dan User

**Routes:**
- [ ] Setup route group `/admin` dengan middleware role admin
- [ ] Route untuk CRUD role (`/admin/roles`)
- [ ] Route untuk CRUD user (`/admin/users`)

**Frontend:**
- [ ] Buat halaman `Pages/Admin/Role/index.vue` — list & form role
- [ ] Buat halaman `Pages/Admin/User/index.vue` — list user
- [ ] Buat halaman `Pages/Admin/User/form.vue` — form create/edit user dengan select role & wilayah
- [ ] Update `Shared/UserLayout.vue` — sidebar menu dinamis berdasarkan role
- [ ] Update halaman login — branding PPG Bekasi Barat
- [ ] Buat halaman 403 — akses ditolak

---

### PHASE 2 — Manajemen Wilayah
> CRUD Daerah, Desa, Kelompok

**Database:**
- [ ] Buat migration `create_wilayah_daerah_table`
- [ ] Buat migration `create_wilayah_desa_table` (foreign key ke daerah)
- [ ] Buat migration `create_wilayah_kelompok_table` (foreign key ke desa)
- [ ] Buat seeder `WilayahSeeder` — isi data awal wilayah Bekasi Barat

**Backend:**
- [ ] Buat model `WilayahDaerah.php` (hasMany Desa)
- [ ] Buat model `WilayahDesa.php` (belongsTo Daerah, hasMany Kelompok)
- [ ] Buat model `WilayahKelompok.php` (belongsTo Desa, hasMany Santri)
- [ ] Buat `Wilayah/DaerahController.php` — CRUD daerah
- [ ] Buat `Wilayah/DesaController.php` — CRUD desa
- [ ] Buat `Wilayah/KelompokController.php` — CRUD kelompok
- [ ] Scope: Daerah hanya lihat desa miliknya, Desa hanya lihat kelompok miliknya

**Frontend:**
- [ ] Buat `Pages/Wilayah/Daerah/index.vue`
- [ ] Buat `Pages/Wilayah/Desa/index.vue` (dengan filter by daerah)
- [ ] Buat `Pages/Wilayah/Kelompok/index.vue` (dengan filter by desa)
- [ ] Buat komponen `ModalFormDaerah.vue`
- [ ] Buat komponen `ModalFormDesa.vue`
- [ ] Buat komponen `ModalFormKelompok.vue`
- [ ] Tambahkan menu Wilayah di sidebar (hanya Admin & Super Admin)

---

### PHASE 3 — Data Santri
> Manajemen data anggota/santri

**Database:**
- [ ] Buat migration `create_santri_table`
- [ ] Buat migration `create_santri_history_table`
- [ ] Setup auto-generate nomor anggota (format: PPG-YYYYMMDD-XXXX)

**Backend:**
- [ ] Buat model `Santri.php` — relasi ke WilayahKelompok, scopeByWilayah
- [ ] Buat model `SantriHistory.php`
- [ ] Buat `SantriController.php` — CRUD dengan scope wilayah
- [ ] Buat `SantriController@import` — import dari Excel
- [ ] Buat `SantriController@export` — export ke Excel & PDF
- [ ] Buat `SantriImport.php` di `app/Imports/`
- [ ] Buat `SantriExport.php` di `app/Exports/`
- [ ] Buat observer `SantriObserver.php` — catat history perubahan
- [ ] Validasi: NIK unik, no_anggota auto-generate
- [ ] Policy `SantriPolicy` — scope akses berdasarkan wilayah

**Frontend:**
- [ ] Buat `Pages/Santri/index.vue` — tabel dengan filter (kelompok/desa/daerah, status aktif)
- [ ] Buat `Pages/Santri/show.vue` — detail profil santri
- [ ] Buat `Pages/Santri/form.vue` — form create/edit (dengan upload foto)
- [ ] Fitur search by nama / NIK / no anggota
- [ ] Tombol import Excel + template download
- [ ] Tombol export Excel & PDF
- [ ] Badge status aktif/non-aktif
- [ ] Pagination

---

### PHASE 4 — Absensi Santri
> Pencatatan kehadiran santri per kegiatan

**Database:**
- [ ] Buat migration `create_absensi_table`
- [ ] Buat migration `create_absensi_detail_table`

**Backend:**
- [ ] Buat model `Absensi.php` (belongsTo Kelompok, hasMany AbsensiDetail)
- [ ] Buat model `AbsensiDetail.php` (belongsTo Absensi, belongsTo Santri)
- [ ] Buat `AbsensiController.php`
  - `index` — list absensi (scope wilayah)
  - `create` — form absensi baru (auto-load daftar santri aktif kelompok)
  - `store` — simpan absensi + detail
  - `show` — detail 1 sesi absensi
  - `edit` / `update` — edit absensi
  - `rekap` — rekap kehadiran per santri
  - `export` — export ke Excel/PDF
- [ ] Hitung persentase kehadiran per santri otomatis
- [ ] Policy `AbsensiPolicy` — scope wilayah

**Frontend:**
- [ ] Buat `Pages/Absensi/index.vue` — list sesi absensi (filter by kelompok/periode)
- [ ] Buat `Pages/Absensi/create.vue` — form absensi (checklist santri dengan toggle status)
- [ ] Buat `Pages/Absensi/show.vue` — detail sesi absensi
- [ ] Buat `Pages/Absensi/Rekap.vue` — rekap kehadiran (tabel santri vs pertemuan)
- [ ] Filter by periode (bulan/tahun)
- [ ] Tampilkan persentase kehadiran per santri
- [ ] Export rekap ke Excel/PDF

---

### PHASE 5 — Agenda Kegiatan
> Pelaporan kegiatan per tingkatan dengan alur approval

**Database:**
- [ ] Buat migration `create_agenda_table`
- [ ] Buat migration `create_agenda_dokumentasi_table`
- [ ] Buat migration `create_agenda_peserta_table`

**Backend:**
- [ ] Buat model `Agenda.php` — polymorphic ke penyelenggara (Daerah/Desa/Kelompok)
- [ ] Buat model `AgendaDokumentasi.php`
- [ ] Buat `AgendaController.php`
  - `index` — list agenda (scope wilayah + filter status)
  - `create` / `store` — buat agenda baru
  - `show` — detail agenda + dokumentasi
  - `edit` / `update` — edit agenda (hanya jika masih Draft)
  - `submit` — ubah status Draft → Diajukan
  - `approve` — ubah status Diajukan → Disetujui (tingkat atas)
  - `reject` — ubah status Diajukan → Ditolak (dengan catatan)
  - `complete` — ubah status Disetujui → Selesai
  - `uploadDokumentasi` — upload foto/file
- [ ] Buat event `OnAgendaSubmitted`, `OnAgendaApproved`, `OnAgendaRejected`
- [ ] Buat listener notifikasi email saat status berubah
- [ ] Policy `AgendaPolicy` — siapa yang bisa approve (tingkat atasnya)
- [ ] Validasi: hanya Kelompok yang bisa ajukan ke Desa, Desa ke Daerah, dst.

**Frontend:**
- [ ] Buat `Pages/Agenda/index.vue` — list agenda (tab: Semua/Draft/Menunggu Approval/Disetujui/Selesai)
- [ ] Buat `Pages/Agenda/form.vue` — form buat/edit agenda
- [ ] Buat `Pages/Agenda/show.vue` — detail agenda + galeri dokumentasi + timeline status
- [ ] Buat `Pages/Agenda/NeedApproval.vue` — list agenda yang perlu di-approve (untuk Daerah/Desa)
- [ ] Komponen timeline status agenda
- [ ] Upload multi-foto dengan preview
- [ ] Badge status warna berbeda (Draft=abu, Diajukan=kuning, Disetujui=hijau, Ditolak=merah, Selesai=biru)

---

### PHASE 6 — Dashboard & Laporan
> Tampilan ringkasan dan laporan per role

**Backend:**
- [ ] Buat `DashboardController.php` — query statistik sesuai scope role
  - Total santri (aktif/non-aktif)
  - Persentase kehadiran bulan ini
  - Jumlah agenda per status
  - Grafik kehadiran 6 bulan terakhir
- [ ] Buat `LaporanController.php`
  - Laporan absensi (filter: wilayah, periode, santri)
  - Laporan kegiatan (filter: wilayah, periode, status)
  - Laporan data santri (filter: wilayah, status)

**Frontend:**
- [ ] Buat `Pages/Dashboard/index.vue` — dashboard dinamis per role
  - Kartu statistik (total santri, kehadiran, agenda)
  - Grafik kehadiran (line chart)
  - Daftar agenda terbaru
  - Daftar santri baru bergabung
- [ ] Buat `Pages/Laporan/Absensi.vue` — laporan absensi dengan filter
- [ ] Buat `Pages/Laporan/Agenda.vue` — laporan kegiatan dengan filter
- [ ] Buat `Pages/Laporan/Santri.vue` — laporan data santri
- [ ] Integrasi chart library (Chart.js sudah ada di project)
- [ ] Semua laporan bisa di-export (Excel & PDF)

---

### PHASE 7 — Testing & Polish
> QA, bug fix, dan penyempurnaan UI

- [ ] Test semua alur berdasarkan role (Super Admin, Admin, Daerah, Desa, Kelompok)
- [ ] Test scope data — pastikan setiap role hanya bisa lihat data sesuai wilayahnya
- [ ] Test alur approval agenda end-to-end
- [ ] Test import/export Excel santri
- [ ] Test notifikasi email agenda
- [ ] Review & seragamkan UI (warna, font, logo PPG)
- [ ] Responsive check (mobile browser)
- [ ] Optimasi query N+1 (eager loading)
- [ ] Tambah loading state di setiap form submit
- [ ] Tambah konfirmasi dialog untuk aksi hapus & approval
- [ ] Review pesan error — pastikan semua dalam Bahasa Indonesia
- [ ] Update `APP_NAME`, favicon, dan logo PPG
- [ ] Buat `DatabaseSeeder` lengkap untuk demo data
- [ ] Review security: pastikan tidak ada data leak antar wilayah
- [ ] Update file `README.md` project

---

## Catatan Penting

### Keputusan Teknis
1. **Tidak mengganti stack** — tetap Laravel 7 + Vue.js + Inertia.js untuk meminimalkan risiko
2. **1 database** — sederhanakan dari dual-database HRIS menjadi 1 koneksi MySQL
3. **Role custom** — tidak pakai package Spatie Permission agar tetap ringan; kelola sendiri via tabel `roles`
4. **Scope hierarki** — implementasi via middleware + model scope, bukan hard-coded di controller
5. **Soft delete** — tetap dipakai untuk data santri dan agenda agar data historis tidak hilang

### Risiko & Mitigasi
| Risiko                                    | Mitigasi                                              |
|-------------------------------------------|-------------------------------------------------------|
| Data HRIS lama terhapus tidak sengaja     | Backup database sebelum Phase 0                       |
| Scope wilayah bocor antar role            | Test menyeluruh di Phase 7, tambah test case khusus   |
| Performa query dengan banyak santri       | Eager loading, pagination, index database             |
| Upload foto/dokumen memenuhi storage      | Konfigurasi max upload size, kompresi foto otomatis   |

---

*Dokumen ini adalah panduan hidup — update setiap kali ada perubahan keputusan teknis atau scope.*
