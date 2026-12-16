# Panduan Setup VPS Ubuntu + Docker RustFS (S3) untuk Corporate Secretariat Repository

Panduan ini disusun untuk pemindahan aplikasi dari server hosted ke **VPS Ubuntu 24.04 LTS** dengan penyimpanan berkas terpisah menggunakan **RustFS (S3-compatible)** via Docker.

> **Arsitektur:**
> - **Aplikasi Laravel + Nginx + PHP 8.3 + MySQL + Redis** berada di `/var/www/repository`.
> - **Server S3 (RustFS)** berjalan terpisah dalam container Docker di `127.0.0.1:9000` (tertutup dari internet publik) dan menyimpan data di Docker volume terpisah `rustfs-data` (di luar folder proyek aplikasi).
> - Semua dokumen tetap diakses aman melalui sistem otorisasi Laravel (`/download-document`).

---

## 1. Persiapan Server Dasar di VPS (Ubuntu 24.04 LTS)

Login ke VPS via SSH (`ssh root@IP_VPS`), lalu perbarui sistem dan pasang paket dasar:

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y git curl unzip software-properties-common supervisor ufw
```

### Pasang PHP 8.3, Nginx, MySQL, Redis, dan Composer
```bash
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y nginx mysql-server redis-server \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
  php8.3-curl php8.3-zip php8.3-bcmath php8.3-gd php8.3-intl php8.3-redis

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node.js 20 LTS (untuk build Vite frontend)
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs
```

### Pasang Docker & Docker Compose
```bash
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
```
*(Logout lalu login ulang SSH agar grup `docker` aktif jika tidak memakai `root`.)*

---

## 2. Pasang & Jalankan RustFS (Server S3 Mandiri)

1. Setelah kode proyek di-clone ke `/var/www/repository`, masuk ke folder RustFS dan buat file `.env`:
   ```bash
   cd /var/www/repository/deployment/rustfs
   cp .env.example .env
   nano .env
   ```
   Ganti `RUSTFS_ACCESS_KEY` dan `RUSTFS_SECRET_KEY` dengan nilai acak yang kuat (jangan gunakan default `rustfsadmin`).

   *(Catatan: Secara default `docker-compose.yml` memakai Docker named volume `rustfs-data` yang otomatis menggunakan filesystem `ext4` di `/var/lib/docker/volumes/...` di luar folder proyek. Jika Anda memakai disk tambahan khusus di VPS Linux seperti `/mnt/storage/rustfs-data`, ubah `volumes:` di `docker-compose.yml` ke path host tersebut dan jalankan `sudo chown -R 10001:10001 /mnt/storage/rustfs-data`.)*

2. Jalankan RustFS:
   ```bash
   docker compose up -d
   docker compose ps
   ```

3. **Buat Bucket `sekretariat-repository` (Private!)** lewat Web Console RustFS dari laptop Anda menggunakan **SSH Tunnel**:
   Jalankan perintah ini di terminal laptop Anda:
   ```bash
   ssh -L 9001:127.0.0.1:9001 root@IP_VPS
   ```
   Lalu buka di browser laptop: `http://localhost:9001`
   - Login dengan `RUSTFS_ACCESS_KEY` dan `RUSTFS_SECRET_KEY` tadi.
   - Buat bucket baru bernama **`sekretariat-repository`** dengan status **Private** (jangan Public!).

---

## 3. Deploy Aplikasi Laravel & Database

1. Clone proyek ke `/var/www/repository`:
   ```bash
   sudo mkdir -p /var/www/repository
   cd /var/www/repository
   # git clone <URL_REPO_ANDA> .
   ```

2. Buat database MySQL baru dan import backup `.sql` dari server hosted lama:
   ```bash
   sudo mysql -e "CREATE DATABASE repositori_rektorat CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   sudo mysql -e "CREATE USER 'repo_user'@'localhost' IDENTIFIED BY 'PASSWORD_DB_KUAT';"
   sudo mysql -e "GRANT ALL PRIVILEGES ON repositori_rektorat.* TO 'repo_user'@'localhost';"
   sudo mysql -e "FLUSH PRIVILEGES;"

   # Import database dari hosting lama:
   mysql -u repo_user -p repositori_rektorat < backup_hosting_lama.sql
   ```

3. Salin folder berkas lama (`storage/app/private` dan `storage/app/public`) dari hosting lama ke `/var/www/repository/storage/app/` terlebih dahulu.

4. Install dependency dan build aset:
   ```bash
   cd /var/www/repository
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```

5. Siapkan `.env` produksi (`/var/www/repository/.env`):
   ```env
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://arsip.domainanda.com

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=repositori_rektorat
   DB_USERNAME=repo_user
   DB_PASSWORD=PASSWORD_DB_KUAT

   QUEUE_CONNECTION=redis
   CACHE_STORE=redis
   SESSION_DRIVER=database

   # Tahap awal sebelum migrasi berkas, boleh isi local dulu;
   # setelah migrasi berkas selesai, ubah ke s3:
   DOCUMENTS_DISK=local
   BROADCAST_DISK=public

   AWS_ACCESS_KEY_ID=samakan-dengan-RUSTFS_ACCESS_KEY
   AWS_SECRET_ACCESS_KEY=samakan-dengan-RUSTFS_SECRET_KEY
   AWS_DEFAULT_REGION=us-east-1
   AWS_BUCKET=sekretariat-repository
   AWS_ENDPOINT=http://127.0.0.1:9000
   AWS_USE_PATH_STYLE_ENDPOINT=true
   ```

6. Atur permission folder Laravel:
   ```bash
   sudo chown -R www-data:www-data /var/www/repository/storage /var/www/repository/bootstrap/cache
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## 4. Pindahkan Semua Berkas Lama ke RustFS (S3)

1. Uji terlebih dahulu (tanpa memindahkan file):
   ```bash
   php artisan storage:migrate-s3 --dry-run
   ```

2. Jalankan migrasi ke RustFS (menyalin seluruh PDF, foto surat, tanda tangan, dan lampiran broadcast ke bucket RustFS):
   ```bash
   php artisan storage:migrate-s3
   ```

3. Ubah `.env` aplikasi agar seluruh upload & pembacaan baru langsung masuk ke S3:
   ```env
   DOCUMENTS_DISK=s3
   BROADCAST_DISK=s3
   ```
   Lalu refresh config cache:
   ```bash
   php artisan config:cache
   ```

4. Tes membuka beberapa surat masuk, surat keluar, preview PDF/foto, dan tanda tangan di browser. Jika semua berjalan lancar dan sudah terverifikasi di Web Console RustFS (`http://localhost:9001`), Anda boleh membersihkan berkas lokal lama bila ingin menghemat ruang:
   ```bash
   php artisan storage:migrate-s3 --delete-local
   ```

---

## 5. Aktifkan Nginx, SSL (HTTPS), & Queue Worker

1. Pasang konfigurasi Nginx dari `deployment/nginx/repository.conf`:
   ```bash
   sudo cp /var/www/repository/deployment/nginx/repository.conf /etc/nginx/sites-available/repository
   # Edit server_name sesuai domain Anda:
   sudo nano /etc/nginx/sites-available/repository
   sudo ln -s /etc/nginx/sites-available/repository /etc/nginx/sites-enabled/
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo nginx -t && sudo systemctl reload nginx
   ```

2. Pasang SSL gratis (Let's Encrypt) setelah DNS domain diarahkan ke IP VPS:
   ```bash
   sudo apt install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d arsip.domainanda.com
   ```

3. Aktifkan Supervisor Queue Worker dari `deployment/laravel-worker.conf`:
   ```bash
   sudo cp /var/www/repository/deployment/laravel-worker.conf /etc/supervisor/conf.d/laravel-worker.conf
   # Pastikan path di dalam file mengarah ke /var/www/repository/artisan
   sudo nano /etc/supervisor/conf.d/laravel-worker.conf
   sudo supervisorctl reread
   sudo supervisorctl update
   sudo supervisorctl start laravel-worker:*
   ```

4. Aktifkan Scheduler Laravel di crontab (`sudo crontab -e`):
   ```cron
   * * * * * cd /var/www/repository && php artisan schedule:run >> /dev/null 2>&1
   ```

5. Firewall dasar (hanya buka SSH, HTTP, HTTPS):
   ```bash
   sudo ufw allow OpenSSH
   sudo ufw allow 'Nginx Full'
   sudo ufw enable
   ```

---

## 6. Saran Backup Rutin di VPS

Pastikan 2 komponen berikut rutin di-backup (misal lewat cron harian ke storage eksternal/Google Drive/rclone):
1. **Database MySQL:** `mysqldump -u repo_user -pPASSWORD repositori_rektorat > db_backup.sql`
2. **Data S3 RustFS:** Backup berkala bucket `sekretariat-repository` (misal dengan `rclone sync` dari S3 lokal) atau isi volume Docker **`rustfs-data`**.
