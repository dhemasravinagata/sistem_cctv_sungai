<<<<<<< HEAD
# Smart River Monitor (Demo EWS Banjir Kota Bandar Lampung)

Prototipe aplikasi web berbasis **PHP 8+ native (PDO + MySQL + Bootstrap 5 + Leaflet.js)** yang merepresentasikan *Application Layer* pada laporan *Analisis Kota Cerdas: Analisis Permasalahan Pembuangan Sampah di DAS dan Belum Terintegrasinya Sistem Peringatan Dini Banjir Berbasis CCTV "Seribu Wajah" di Kota Bandar Lampung*.

> **Catatan Demo Akademik:**
> Proyek demo akademik, Analisis Kota Cerdas, Prodi S1 Sistem Informasi, Universitas Lampung.
> Sumber CCTV: **CCTV Seribu Wajah, Diskominfo Kota Bandar Lampung**. Data tinggi muka air dan curah hujan bersifat **simulasi**.

---

## Fitur Utama

### Role Admin (Command Center)
- **Dashboard**: Ringkasan jumlah wilayah, CCTV aktif, distribusi status siaga (*Normal / Waspada / Siaga / Awas*), laporan warga terbaru, dan jejak audit `log_status_siaga`.
- **Simulasi Sensor & Human-in-the-Loop**: Sistem memberi rekomendasi status siaga dari simulasi tinggi air (`public/api/sensor_dummy.php`), namun status resmi baru berubah setelah admin menekan **Terapkan Status**.
- **Pemantauan CCTV**: Grid CCTV (`hls.js`, `mjpeg`, `snapshot` auto-refresh, `iframe`), filter wilayah & kategori, peta Leaflet, serta mode *fullscreen*.
- **CRUD Wilayah CCTV**: Tambah, cari, filter, ubah, dan hapus wilayah (dengan Leaflet *coordinate picker*, validasi koordinat, proteksi hapus bila masih ada CCTV, dan POST + CSRF).
- **CRUD Penempatan CCTV**: Tautkan kamera dari adapter `SeribuWajahClient` ("Ambil dari API Seribu Wajah") ke wilayah lokal atau input URL stream manual.
- **Kelola Laporan Warga & Pengguna**: Verifikasi status laporan (`Baru`, `Diverifikasi`, `Ditangani`, `Ditolak`) serta aktif/nonaktifkan akun user.

### Role User (Warga)
- **Beranda**: Banner peringatan bila ada wilayah berstatus **Siaga/Awas**, kartu status siaga tiap wilayah beserta simulasi tinggi air.
- **Lihat CCTV (Read-Only)**: Grid dan peta CCTV tanpa aksi ubah/hapus.
- **Peta Wilayah Rawan**: Peta Leaflet dengan marker berwarna sesuai status siaga.
- **Lapor Genangan / Sampah Liar**: Form laporan dengan pilihan wilayah, upload foto aman (`finfo` MIME check, maks 2 MB), dan koordinat GPS / klik peta.
- **Riwayat & Profil**: Pantau status laporan sendiri serta ubah nama dan password.

---

## Struktur Folder

```text
SmartCityUAP/
├── config/
│   ├── app.php
│   ├── database.php
│   └── seribuwajah.php
├── database/
│   ├── schema.sql
│   └── seed.sql
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   ├── helpers.php
│   ├── header.php
│   └── footer.php
├── services/
│   └── SeribuWajahClient.php
├── cache/
└── public/
    ├── index.php
    ├── login.php
    ├── register.php
    ├── logout.php
    ├── api/
    │   ├── cctv.php
    │   ├── stream.php
    │   └── sensor_dummy.php
    ├── admin/
    │   ├── dashboard.php
    │   ├── cctv_monitor.php
    │   ├── laporan.php
    │   ├── users.php
    │   ├── wilayah/ (index, create, edit, delete)
    │   └── cctv/ (index, create, edit, delete)
    ├── user/
    │   ├── dashboard.php
    │   ├── cctv.php
    │   ├── peta.php
    │   ├── lapor.php
    │   ├── riwayat_laporan.php
    │   └── profil.php
    └── assets/
        ├── css/app.css
        ├── js/cctv-grid.js
        ├── js/map.js
        ├── img/
        └── uploads/
```

---

## Instalasi & Menjalankan Lokal (Laragon / XAMPP)

1. **Siapkan Database MySQL**
   - Jalankan Apache & MySQL di Laragon/XAMPP.
   - Import `database/schema.sql`, lalu `database/seed.sql`:
     ```bash
     mysql -u root < database/schema.sql
     mysql -u root < database/seed.sql
     ```
   - Sesuaikan kredensial DB di `config/database.php` (atau environment variable `SRM_DB_HOST`, `SRM_DB_NAME`, `SRM_DB_USER`, `SRM_DB_PASS`) bila berbeda dari default Laragon (`root` tanpa password).

2. **Akses Aplikasi**
   - **Disarankan**: Arahkan Virtual Host Laragon ke folder `public/` (mis. `http://smartcityuap.test`), atau jalankan PHP built-in server:
     ```bash
     php -S localhost:8000 -t public
     ```
   - Atau akses langsung lewat Apache: `http://localhost/SmartCityUAP/public/` (folder sensitif seperti `config/`, `cache/`, `includes/`, `services/`, `database/` sudah diproteksi `.htaccess`).

3. **Akun Demo Bawaan**
   - **Admin**: `admin@demo.local` / `Admin#12345`
   - **Warga**: `warga@demo.local` / `Warga#12345`
   *(Wajib ganti password bila digunakan di luar demo lokal.)*

---

## Konfigurasi Endpoint API Seribu Wajah

Aplikasi mengambil daftar kamera dari endpoint portal Seribu Wajah:
`https://seribuwajah.bandarlampungkota.go.id/local-api/cctvs`.

Adapter di `services/SeribuWajahClient.php` memetakan metadata, status, lokasi, dan URL HLS; respons disimpan dalam cache lokal selama 60 detik. Kategori `Sungai` difilter dari daftar yang sama. Snapshot memakai endpoint publik `api-newseribuwajah.bandarlampungkota.go.id`, sedangkan playback HLS melalui `public/api/stream.php` karena host stream sumber tidak mengaktifkan CORS. Hanya kamera yang ditandai publik yang ditampilkan.

Verifikasi TLS tetap aktif. PHP memakai `curl.cainfo` bila berkasnya tersedia, lalu mencari bundle `etc/ssl/cacert.pem` relatif ke instalasi PHP. Jika bundle berada di lokasi lain, atur environment variable `SRM_CA_BUNDLE` ke path berkas CA yang valid.

Jika portal sumber tidak dapat dihubungi, aplikasi memakai data SVG demo lokal dan menandainya secara jelas. URL endpoint, pemetaan field, host proxy, dan waktu cache dapat diubah di `config/seribuwajah.php`. Endpoint sumber merupakan endpoint portal dan dapat berubah sewaktu-waktu.

---

## Skenario Uji Manual

1. **Role & Hak Akses**:
   - Login sebagai `warga@demo.local` → diarahkan ke `/user/dashboard.php`.
   - Coba buka `/admin/dashboard.php` langsung → sistem mengembalikan **HTTP 403**.
   - Login sebagai `admin@demo.local` → diarahkan ke `/admin/dashboard.php`.
2. **CRUD Wilayah & Audit Log**:
   - Buka `Wilayah` → tambah wilayah baru dengan klik peta Leaflet.
   - Ubah `status_siaga` pada wilayah → cek `Command Center` bahwa perubahan tercatat di `log_status_siaga`.
   - Coba hapus wilayah yang masih memiliki CCTV → sistem menolak dan menampilkan peringatan.
3. **Penempatan CCTV & Fallback**:
   - Buka `Penempatan CCTV` → `Tambah / Tautkan CCTV` → klik **Ambil dari API Seribu Wajah** → pilih kamera dan tautkan ke wilayah.
   - Buka `Monitor CCTV` → periksa sumber data, cari/filter kamera, dan putar feed dari kartu kamera bila tersedia. Playback membuka satu feed pada satu waktu.
4. **Pelaporan Warga**:
   - Login sebagai warga → buka `Lapor` → kirim laporan dengan foto (< 2 MB, JPG/PNG/WEBP).
   - Login sebagai admin → buka `Laporan` → ubah status menjadi `Diverifikasi` / `Ditangani`.
=======
# sistem_cctv_sungai
>>>>>>> 75d3b03fb9cb7db1c4293466969e18ae9017649a
