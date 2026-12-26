# Web Hosting Docker ARM64 (Raspberry Pi / CasaOS)

Stack web hosting ringan berbasis Docker yang kompatibel dengan arsitektur **ARM64** (Raspberry Pi OS 64-bit / Ubuntu ARM64) dan siap di-deploy di **CasaOS** melalui GitHub.

## Komponen & Pemetaan Port

| Service | Image / Build | Port Host -> Container | Fungsi |
| :--- | :--- | :--- | :--- |
| `nginx` | `nginx:alpine` | `8787:80` | Web server utama |
| `php` | `./php` (`php:8.3-fpm-alpine` + `pdo_mysql`, `mysqli`) | Internal `9000` | Eksekutor PHP-FPM |
| `db` | `mariadb:10.11` | Internal `3306` | Database MariaDB |
| `phpmyadmin` | `phpmyadmin:latest` | `8081:80` | Antarmuka manajemen database |

## Deployment di CasaOS (`/DATA/AppData`)

1. Masuk ke direktori AppData CasaOS lalu clone repositori GitHub:

   ```bash
   cd /DATA/AppData
   git clone https://github.com/Lukman08/hosting-dockerbase.git hosting
   cd hosting
   ```

2. Buat file `.env` dari `.env.example`:

   ```bash
   cp .env.example .env
   ```

3. Ubah nilai password di file `.env` sesuai kebutuhan:

   ```bash
   nano .env
   ```

4. Build dan jalankan seluruh container di background:

   ```bash
   docker compose up -d --build
   ```

## Akses Layanan

Ganti `<IP-RASPBERRY-PI>` dengan alamat IP lokal Raspberry Pi Anda:

- **Web / PHP Test Page:** `http://<IP-RASPBERRY-PI>:8787`
- **phpMyAdmin:** `http://<IP-RASPBERRY-PI>:8081`

## Perintah Pemeliharaan Dasar

```bash
# Cek status semua service
docker compose ps

# Lihat log secara realtime
docker compose logs -f

# Hentikan semua service (data di db_data/ tetap tersimpan)
docker compose down
```
