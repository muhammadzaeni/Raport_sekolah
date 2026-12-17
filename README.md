# e-Rapor SMA Kurikulum Merdeka (Laravel + MySQL + API Dapodik)

Template aplikasi **e-Rapor SMA Kurikulum Merdeka** khusus sekolah swasta yang dibangun dengan **Laravel 11 + MySQL**, mencakup tata kelola multi-role user, input Tujuan Pembelajaran (TP) & nilai otomatis, cetak rapor kop yayasan, serta integrasi **Web Service Dapodik** (mode lokal LAN maupun Sync Bridge untuk VPS online).

## Fitur Utama

1. **Tata Kelola User & Multi-Role (RBAC):**
   - Mendukung role: `admin` (Operator), `kepsek` (Kepala Sekolah/Waka), `guru` (Guru Mapel), `walas` (Wali Kelas), `bk`, `pembina`, dan `siswa`.
   - Satu guru bisa memiliki lebih dari satu role sekaligus (misalnya `guru` + `walas`).
   - **Generate Akun Otomatis** dari data GTK & Siswa hasil tarikan Dapodik.

2. **Integrasi API / Key Dapodik (`DapodikSyncService`):**
   - Menarik data dari 4 endpoint utama Web Service lokal Dapodik (`port 5774`):
     - `getSekolah`
     - `getGtk`
     - `getRombonganBelajar` (beserta anggota rombel & pembelajaran guru-mapel)
     - `getPesertaDidik`
   - Token/Key Dapodik disimpan terenkripsi di database (`dapodik_settings`).
   - Tersedia **Mode Simulasi** untuk uji coba langsung di laptop tanpa harus terhubung ke server Dapodik terlebih dahulu.

3. **Kurikulum Merdeka SMA & Fitur Sekolah Swasta:**
   - Pengelolaan **Tujuan Pembelajaran (TP)** per mata pelajaran/rombel.
   - Input nilai akhir + checklist ketercapaian TP (**Tercapai** & **Perlu Bimbingan**) dengan generator deskripsi rapor otomatis.
   - Tambah **Mata Pelajaran Khas Yayasan / Muatan Lokal** di luar struktur Dapodik.
   - Input absensi (Sakit/Izin/Alpa), nilai ekstrakurikuler, catatan wali kelas, dan **Cetak Rapor / PDF** lengkap dengan kop yayasan.

---

## Cara Instalasi di Server Lokal (Windows / Laragon / XAMPP)

1. Buka terminal di folder proyek `erapor-sma`:
   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
2. Buat database MySQL bernama `erapor_sma`, lalu sesuaikan kredensial `DB_*` di file `.env`.
3. Jalankan migrasi dan seeder awal:
   ```bash
   php artisan migrate --seed
   ```
4. Jalankan server lokal (gunakan `--host=0.0.0.0` agar bisa diakses guru lewat jaringan LAN/Wi-Fi sekolah):
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
5. Login di browser (`http://localhost:8000`):
   - **Admin/Operator:** `admin` / `admin123`
   - **Kepala Sekolah:** `kepsek` / `kepsek123`

---

## Menghubungkan ke Dapodik Sekolah

1. Login ke aplikasi **Dapodik** (sebagai Operator) → **Pengaturan** → **Web Service**.
2. Klik **Tambah**, beri nama aplikasi (misal `eRapor_SMA_Swasta`), masukkan IP server aplikasi ini (atau `localhost` jika satu PC), lalu simpan dan salin **Token / Key**.
3. Di e-Rapor SMA, masuk sebagai `admin` → menu **Koneksi & Sync Dapodik**:
   - Pilih mode **Direct Lokal / LAN**.
   - Isi **URL Server Dapodik** (misal `http://localhost:5774` atau `http://192.168.1.10:5774`), **NPSN**, dan **Token/Key**.
   - Klik **Simpan Pengaturan** → **Tes Koneksi** → **Tarik Semua Data Dapodik**.
   - Setelah data masuk, buka menu **Tata Kelola User & Role** → klik **Generate Akun Otomatis**.

*(Jika belum terhubung ke Dapodik asli, biarkan mode **Simulasi** dan langsung klik **Tarik Semua Data Dapodik** untuk mengisi data contoh SMA Swasta.)*

---

## Persiapan Migrasi ke VPS Online

Saat aplikasi sudah di-deploy ke VPS online, VPS tidak bisa langsung mengakses `localhost:5774` di komputer sekolah. Anda bisa menggunakan salah satu dari 2 cara:
1. **Sync Bridge (Direkomendasikan):**
   - Set `DAPODIK_SYNC_BRIDGE_SECRET` yang kuat di `.env` VPS.
   - Jalankan `scripts/dapodik_bridge_sync.php` (bisa dijadwalkan di Task Scheduler Windows) dari komputer Dapodik sekolah untuk mendorong data JSON ke endpoint `POST https://domain-vps/api/v1/dapodik-push`.
2. **Tunneling Aman:** Gunakan Cloudflare Tunnel / WireGuard VPN agar port `5774` lokal terhubung aman ke VPS.
