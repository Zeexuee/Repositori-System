# Panduan Deploy Docker Full-Stack di VPS Ubuntu + Caddy (`Opsi 2`)

Panduan ini menjalankan seluruh komponen **Repositori Surat & SK Kampus** (`Nginx Web`, `PHP 8.3-FPM`, `Queue Worker`, `MariaDB 11.4`, dan `RustFS S3`) dalam satu stack Docker terisolasi (`repository-sk`) sehingga aman berdampingan dengan proyek lain (`hallo-kafein`) dan reverse proxy **Caddy** di port `80`/`443`.

---

## Ringkasan Port & Isolasi Container

- **Container names:** `repo-sk-web`, `repo-sk-app`, `repo-sk-queue`, `repo-sk-db`, `repo-sk-rustfs`
- **Network & Volumes:** `repository-sk-net`, `repo-sk-db-data`, `repo-sk-rustfs-data`, `repo-sk-storage`
- **Port Host Default (terikat ke `127.0.0.1`):**
  - `127.0.0.1:8080` → Nginx Web App (diteruskan lewat Caddy atau SSH tunnel)
  - `127.0.0.1:9000` → RustFS S3 API
  - `127.0.0.1:9001` → RustFS Web Console
- **MariaDB (`db`):** hanya terbuka internal di network Docker (`repo-net`), tanpa bentrok port host.

> **Penting:** Saat memakai `docker-compose.yml` di folder root proyek, **jangan** menjalankan `deployment/rustfs/docker-compose.yml` secara terpisah karena service `rustfs` sudah tergabung di dalam `docker-compose.yml` utama.

---

## 1. Siapkan Folder Terpisah & Clone Kode di VPS

Masuk ke VPS lewat SSH, lalu buat folder khusus proyek agar tidak bercampur dengan file lain di `/home`:

```bash
mkdir -p ~/repositori-sk
cd ~/repositori-sk
git clone -b pengembangan_tahap_2 https://github.com/Zeexuee/Repositori-System.git .
```

---

## 2. Buat `.env` & Generate `APP_KEY`

```bash
cp deployment/docker/.env.docker.example .env
```

Generate key Laravel acak langsung dengan `openssl`:

```bash
APP_KEY_VALUE="base64:$(openssl rand -base64 32)"
sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY_VALUE}|" .env
```

Buka `.env` dan sesuaikan minimal nilai-nilai rahasia berikut:

```bash
nano .env
```

Yang wajib diubah:
- `APP_URL`: isi URL domain HTTPS Anda (misal `https://sk.domainanda.com`), atau `http://localhost:8080` jika uji coba lewat SSH tunnel.
- `DB_PASSWORD` & `DB_ROOT_PASSWORD`: ganti dengan password kuat.
- `RUSTFS_ACCESS_KEY` & `AWS_ACCESS_KEY_ID` (samakan nilainya, ganti dari contoh default).
- `RUSTFS_SECRET_KEY` & `AWS_SECRET_ACCESS_KEY` (samakan nilainya, minimal 16 karakter).

*(Jika ingin testing cepat langsung lewat IP VPS tanpa domain & tanpa Caddy dulu, ubah `APP_BIND_IP=0.0.0.0` dan `APP_URL=http://139.190.100.236:8080` serta pastikan port `8080` diizinkan di firewall UFW.)*

---

## 3. Build & Jalankan Semua Container

```bash
cd ~/repositori-sk
docker compose up -d --build
docker compose ps
```

Tunggu hingga status `db`, `rustfs`, `app`, `web`, dan `queue` berjalan sehat (`Up` / `healthy`).
Container `app` akan otomatis menjalankan `php artisan migrate --force` dan `php artisan optimize` saat pertama kali hidup.

---

## 4. Buat Bucket RustFS (`sekretariat-repository`)

Buka **SSH Tunnel** dari PowerShell laptop Windows Anda:

```powershell
ssh -L 9001:127.0.0.1:9001 -i "$env:USERPROFILE\.ssh\hallokafein.pem" hallokafein@139.190.100.236
```

Lalu buka di browser laptop: `http://localhost:9001`
1. Login memakai `RUSTFS_ACCESS_KEY` dan `RUSTFS_SECRET_KEY` dari `.env`.
2. Klik **Create Bucket**, isi nama **`sekretariat-repository`** dengan akses **Private**.

---

## 5. Isi Data Awal Database (Pilih Salah Satu)

### Opsi A: Database Baru (Fresh Install)
Jalankan seeder untuk membuat role dan akun awal:

```bash
docker compose exec app php artisan db:seed --force
```
*(Segera ganti password akun default setelah login pertama.)*

### Opsi B: Migrasi Data dari Laragon / Server Lama
1. Ekspor database dari Laragon lokal Anda (misalnya ke `backup_repo.sql`), lalu unggah ke VPS memakai `scp`.
2. Import ke container MariaDB:
   ```bash
   docker compose exec -T db mariadb -u repo_user -p repositori_sk < ~/backup_repo.sql
   docker compose exec app php artisan migrate --force
   ```
3. Jika ada file PDF/foto lama dari `storage/app`, salin ke volume `repo-storage` dan jalankan migrasi ke RustFS:
   ```bash
   docker compose exec app php artisan storage:migrate-s3 --dry-run
   docker compose exec app php artisan storage:migrate-s3
   ```

---

## 6. Sambungkan ke Caddy (Jika Memakai Domain / Subdomain HTTPS)

Tambahkan blok berikut ke `/etc/caddy/Caddyfile` (tanpa menghapus blok milik `hallo-kafein`):

```caddy
sk.domainanda.com {
    reverse_proxy 127.0.0.1:8080
}
```

Lalu validasi dan reload Caddy:

```bash
sudo caddy validate --config /etc/caddy/Caddyfile
sudo systemctl reload caddy
```

*(Jika belum memakai domain dan ingin mengetes tampilan dari laptop sambil `APP_BIND_IP=127.0.0.1`, cukup jalankan SSH tunnel: `ssh -L 8080:127.0.0.1:8080 -i "$env:USERPROFILE\.ssh\hallokafein.pem" hallokafein@139.190.100.236` lalu buka `http://localhost:8080`.)*

---

## 7. Perintah Operasional Sehari-hari

```bash
# Lihat log aplikasi / queue
docker compose logs -f app queue

# Update kode setelah push baru ke GitHub
cd ~/repositori-sk
git pull origin pengembangan_tahap_2
docker compose up -d --build

# Backup database MariaDB
docker compose exec db mariadb-dump -u repo_user -p repositori_sk | gzip > ~/backup-repositori-$(date +%F).sql.gz
```
