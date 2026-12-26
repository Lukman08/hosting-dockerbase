# Web Hosting Pribadi di CasaOS (`hosting-dockerbase`)

Proyek ini mengubah **Raspberry Pi (ARM64)** atau komputer/server biasa (**AMD64**) yang sudah terpasang **CasaOS** menjadi **web hosting pribadi siap pakai** — tanpa perlu konfigurasi yang rumit.

Semua aplikasi sudah dioptimalkan agar bisa langsung dipasang lewat **App Store CasaOS** (*Install secara khusus → Impor → Docker Compose*).

---

## Apa Saja Isi Paket Ini?

Di dalam satu paket instalasi, Anda langsung mendapatkan 4 bagian utama:

| Komponen | Kegunaan (Bahasa Sederhana) | Alamat / Port |
| :--- | :--- | :--- |
| **Nginx** | Mesin pengantar website agar cepat diakses dari browser (sudah aktif kompresi Gzip, cache, dan keamanan dasar). | `http://<IP-RASPBERRY-PI>:8787` |
| **PHP 8.3** | Mesin pemroses website modern. Ekstensi penting sudah lengkap (`pdo_mysql`, `mysqli`, `gd`, `zip`, `mbstring`, `intl`, `curl`, `opcache`) — siap untuk **PHP biasa, WordPress, Laravel, dan CodeIgniter**. | Internal |
| **MariaDB 10.11** | Tempat menyimpan data website (seperti akun pengguna, artikel, produk, dll.) dengan dukungan karakter/emoji penuh (`utf8mb4`). | Internal |
| **phpMyAdmin** | Tampilan website untuk mengatur database MariaDB dengan klik mouse (buat tabel, import/export `.sql`) tanpa mengetik perintah. | `http://<IP-RASPBERRY-PI>:8081` |

> **Ringkasan fitur unggulan:**
> - Mendukung upload file besar hingga **128 MB** (di PHP, Nginx, dan phpMyAdmin).
> - Zona waktu otomatis **WIB (`Asia/Jakarta`)**.
> - **Gzip & cache 30 hari** supaya loading website lebih ringan di Raspberry Pi.
> - **Keamanan dasar otomatis**: memblokir akses langsung ke file sensitif (`.env`, `.git`, `.sql`, `.bak`, `.ini`, `.log`, `.sh`).
> - Folder `nginx/` sudah dipasang sebagai folder penuh, jadi nanti Anda mudah menambahkan konfigurasi domain/website lain.
> - Halaman tes (`web/index.php`) otomatis mengecek status PHP, kelengkapan 8 ekstensi penting, dan koneksi database MariaDB.

---

## Cara Pasang Lewat App Store CasaOS (Paling Mudah)

Ini adalah cara yang **paling disarankan** untuk pemula.

### Langkah 1: Taruh File Proyek ke Folder `/DATA/AppData/hosting-dockerbase`

Pilih salah satu cara yang paling nyaman buat Anda:

- **Cara A — Tanpa Terminal (Lewat Browser & Menu Files CasaOS):**
  1. Buka halaman GitHub ini: `https://github.com/Lukman08/hosting-dockerbase`
  2. Klik tombol hijau **Code** → **Download ZIP**.
  3. Buka **CasaOS** → buka aplikasi **Files**.
  4. Masuk ke folder `DATA` → `AppData`.
  5. Upload file ZIP tadi, lalu ekstrak dan pastikan nama foldernya adalah **`hosting-dockerbase`**.
     *(Di dalam `/DATA/AppData/hosting-dockerbase/` harus langsung terlihat folder `web`, `nginx`, serta file `docker-compose.yml`.)*

- **Cara B — Lewat Terminal (1 Baris Perintah):**
  ```bash
  git clone https://github.com/Lukman08/hosting-dockerbase.git /DATA/AppData/hosting-dockerbase
  ```

### Langkah 2: Import ke App Store CasaOS

1. Buka dashboard **CasaOS**, lalu klik ikon **App Store**.
2. Klik tombol biru **Install secara khusus** (*Custom Install*).
3. Di jendela yang muncul, klik ikon **Impor** (di pojok kanan atas jendela).
4. Pastikan tab **Docker Compose** yang aktif.
5. **Upload / drag-and-drop** file `docker-compose.yml` dari komputer Anda (atau buka file tersebut, salin semua isinya, lalu tempel ke kotak teks), kemudian klik tombol **Kirim**.
6. CasaOS akan memuat otomatis 4 tab layanan (`nginx`, `php`, `db`, `phpmyadmin`).
7. **PENTING — Ganti password default sebelum install:**
   - Buka tab **`db`** → bagian **Variable lingkungan**:
     - Ubah `MARIADB_ROOT_PASSWORD` (default: `GantiPasswordRoot2026`) ke password kuat pilihan Anda.
     - Ubah `MARIADB_PASSWORD` (default: `GantiPasswordUser2026`) ke password pilihan Anda.
   - Buka tab **`php`** → bagian **Variable lingkungan**:
     - Ubah `DB_PASSWORD` agar **sama persis** dengan `MARIADB_PASSWORD` di tab `db`.
8. Klik tombol **Install** dan tunggu sampai proses download & pemasangan selesai.

> **Tips:** Tidak perlu mengedit atau mengupload file `.env` jika memasang lewat App Store CasaOS — semua pengaturan sudah langsung ada di dalam `docker-compose.yml` dan bisa diatur lewat tampilan CasaOS.

### Langkah 3: Cek Apakah Sudah Berhasil

1. Klik ikon **Web Hosting Docker** di dashboard CasaOS, atau buka browser ke:
   - **Halaman Website / Tes Server:** `http://<IP-RASPBERRY-PI>:8787`
   - **phpMyAdmin (Kelola Database):** `http://<IP-RASPBERRY-PI>:8081`
2. Pada halaman tes di port `8787`:
   - Pastikan status server bertuliskan **Online**.
   - Pastikan semua ekstensi PHP berstatus **OK**.
   - Pastikan koneksi database MariaDB bertuliskan **Terhubung**.
3. Untuk login ke **phpMyAdmin** (`:8081`):
   - **Server:** `db` *(sudah otomatis)*
   - **Username:** `hosting_user` *(atau `root` untuk akses penuh)*
   - **Password:** password yang Anda isi pada Langkah 2.

---

## Cara Upload Website Anda Sendiri

1. Buka aplikasi **Files** di CasaOS.
2. Masuk ke folder:
   ```text
   /DATA/AppData/hosting-dockerbase/web
   ```
3. Hapus atau ganti file `index.php` bawaan dengan file website Anda (HTML, PHP, WordPress, Laravel, CodeIgniter, dll.).
4. Refresh browser di `http://<IP-RASPBERRY-PI>:8787` — website Anda langsung tampil!

---

## Cara Alternatif Lewat Terminal / SSH (Untuk Pengguna Lanjutan)

Kalau Anda lebih suka menjalankan semuanya via terminal SSH menggunakan file `.env` dan image PHP custom dari `php/Dockerfile`, repositori ini juga menyediakan file `docker-compose.cli.yml`:

```bash
cd /DATA/AppData
git clone https://github.com/Lukman08/hosting-dockerbase.git hosting-dockerbase
cd hosting-dockerbase
cp .env.example .env
nano .env   # Ubah password database Anda di sini
docker compose -f docker-compose.cli.yml up -d --build
```

Perintah dasar lain untuk mode Terminal:

```bash
# Cek status layanan
docker compose -f docker-compose.cli.yml ps

# Lihat catatan log secara langsung
docker compose -f docker-compose.cli.yml logs -f

# Hentikan layanan (data website & database tetap aman)
docker compose -f docker-compose.cli.yml down
```

---

## Solusi Masalah Umum (FAQ Pemula)

### 1. Gagal Install karena "port already in use" (Port Bentrok)
Artinya port `8787` atau `8081` sudah dipakai aplikasi lain di CasaOS.
- **Solusi:** Di layar pengaturan App Store CasaOS sebelum klik **Install**, ubah angka port luar (`8787` atau `8081`) ke angka lain yang masih kosong (misalnya `8788` atau `8082`). Port dalam (`80`) **jangan** diubah.

### 2. Status Database di Halaman Tes Bertuliskan "Gagal Terhubung"
Biasanya ada 2 penyebab:
- **Database baru saja menyala pertama kali:** Tunggu sekitar 15–30 detik lalu refresh browser.
- **Password tidak cocok:** Pastikan nilai `DB_PASSWORD` di layanan **`php`** sama persis dengan `MARIADB_PASSWORD` di layanan **`db`**.

### 3. Bagaimana Cara Backup Website & Database?
Cukup salin (backup) dua folder ini dari menu **Files** CasaOS:
- `/DATA/AppData/hosting-dockerbase/web` → berisi semua file website Anda.
- `/DATA/AppData/hosting-dockerbase/db_data` → berisi semua data database MariaDB.
*(Untuk backup database yang lebih rapi, Anda juga bisa menekan menu **Export** di phpMyAdmin.)*

### 4. Mau Menambah Website / Domain Lain?
Taruh file konfigurasi baru berakhiran `.conf` di folder `/DATA/AppData/hosting-dockerbase/nginx/`, lalu restart container **`nginx`** dari dashboard CasaOS.

### 5. Mau Mengganti Password Setelah Database Sudah Jalan?
Perlu diketahui: mengganti `MARIADB_PASSWORD` di CasaOS hanya berlaku saat database **pertama kali dibuat**. Jika database sudah berisi data, ubah password langsung lewat **phpMyAdmin** (menu *User accounts*) lalu samakan `DB_PASSWORD` di pengaturan layanan `php`.
