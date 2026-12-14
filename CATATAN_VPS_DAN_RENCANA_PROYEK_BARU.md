# Catatan Keadaan VPS, Pengalaman Deploy, dan Rencana Proyek Web Baru

Dokumen ini merangkum kondisi server VPS Azure saat ini, pelajaran penting dari seluruh proses pemasangan dan pengelolaan, serta rencana terstruktur untuk menambahkan proyek web baru beserta basis data MySQL baru di VPS yang sama tanpa mengganggu proyek Tugas Akhir.

Terakhir diperbarui: 8 Desember 2026.

---

## 1. Keadaan VPS Saat Ini

### 1.1 Identitas dan Akses Server
| Informasi | Nilai |
|---|---|
| Penyedia & Langganan | Microsoft Azure (Azure for Students, kuota gratis, region Timur Tengah) |
| Nama VM | `capstone` |
| Sistem Operasi | Ubuntu Server 24.04.5 LTS (`x86_64`) |
| IP Publik (Statis) | `20.2.81.214` |
| IP Internal | `10.0.0.4` |
| Username SSH | `azureuser` |
| Kunci Privat SSH (di laptop) | `d:\download browser - DD\capstone_key.pem` |
| Alamat Web Proyek TA | `http://20.2.81.214` |

### 1.2 Kapasitas dan Kondisi Resource
- **RAM:** 887 MB (terpakai sekitar 43% saat operasional normal).
- **Swap:** 2 GB (`/swapfile`, `vm.swappiness=10`, terpakai sekitar 37%).
- **Disk:** 28,02 GB (terpakai sekitar 20,4%, masih tersedia sekitar 22 GB).

### 1.3 Layanan yang Aktif Berjalan
Seluruh layanan di bawah ini berstatus `active` dan otomatis menyala kembali saat server restart:
1. **Nginx** (port `80`) — melayani web Laravel dari `/var/www/platform/capstone/public`, memblokir akses file sensitif (`/.env` mengembalikan `403`).
2. **PHP 8.3-FPM** + **Composer** — memproses aplikasi Laravel 13.
3. **MySQL 8** (hanya `127.0.0.1:3306`) — menyimpan basis data asli `capstone_pihps` dengan user khusus `platform_app@127.0.0.1`.
4. **Layanan Model Python FastAPI (`layanan-model.service`)** (hanya `127.0.0.1:8100`) — memakai Python `3.14.7` (dipasang via `uv`), `scikit-learn==1.9.1`, dan `xgboost==3.4.1`. Keempat model terlatih (`2026-10-23`) berstatus `siap: true`, dan integrasi Laravel ke FastAPI berjalan aktif (`sumber_prakiraan: layanan_model`).

### 1.4 Pengamanan dan Firewall (2 Lapis)
- **Lapis luar (Azure Network Security Group `capstone-nsg`):** hanya membuka port `22` (SSH) dan port `80` (HTTP, aturan `Main_gate`).
- **Lapis dalam (Ubuntu UFW):** aktif, hanya mengizinkan `22/tcp` dan `80/tcp`.
- Port `3306` (MySQL) dan `8100` (FastAPI) hanya mendengar di `127.0.0.1` dan tertutup dari internet.

### 1.5 Lokasi Berkas Penting di VPS
| Jalur di VPS | Keterangan |
|---|---|
| `/var/www/platform/capstone` | Aplikasi web Laravel (proyek TA) |
| `/var/www/platform/analitik` | Layanan FastAPI Python, `.venv`, dan model `data/model/2026-10-23/` |
| `/etc/nginx/sites-available/platform` | Konfigurasi Nginx proyek TA |
| `/etc/systemd/system/layanan-model.service` | Konfigurasi `systemd` untuk FastAPI |
| `/home/azureuser/pasang_vps.log` | Log lengkap hasil pemasangan awal |
| `/home/azureuser/paket_vps` | Folder sementara unggahan awal (~59 MB, boleh dihapus jika sudah tidak perlu) |

---

## 2. Pengalaman dan Pelajaran dari Proses Ini

Beberapa kendala nyata yang sempat ditemui dan solusi yang terbukti berhasil:

1. **Pembatasan Region dan Ukuran VM di Azure for Students**
   - Ukuran bawaan `Standard_D2s_v3` di `East US` gagal dengan `NotAvailableForSubscription`.
   - Solusi: ubah `Availability options` menjadi `No infrastructure redundancy required`, ubah `Security type` menjadi `Standard`, dan periksa daftar region resmi yang diizinkan akun di menu Portal Azure **Policy → Assignments → Allowed resource deployment regions**. Dengan cara ini, VM gratis akhirnya berhasil dibuat di region Timur Tengah.

2. **Galat Validasi Tab Networking Setelah Ganti Region**
   - Mengganti region beberapa kali di tab *Basics* membuat isian *Virtual network* dan *Public IP* di tab *Networking* menjadi kosong/tidak valid.
   - Solusi: buka tab *Networking*, klik **Create new** ulang pada *Virtual network* dan *Public IP*, lalu pastikan Inbound ports memilih SSH (22) dan HTTP (80).

3. **Koneksi `scp` / `ssh` Sempat Timeout Sesaat**
   - Karena jarak jaringan ke server Timur Tengah, koneksi pertama kadang mengalami *timeout* atau `Unknown error`.
   - Solusi: coba ulang dengan opsi `-o ConnectTimeout=30 -o ServerAliveInterval=15`.

4. **Halaman Web Timeout Walau Server Internal Sudah 200 OK (Aturan Port Azure NSG)**
   - Pengujian di dalam VPS (`http://10.0.0.4/`) sudah menjawab `HTTP 200 OK`, tetapi akses dari publik (`http://20.2.81.214/`) tetap *timeout*.
   - Penyebabnya ditemukan di aturan `Main_gate` pada Azure NSG: **Source port ranges** sempat terisi `80` (seharusnya `*` karena port asal peramban selalu acak) dan **Destination port ranges** terisi `8080` (seharusnya `80`).
   - Pelajaran: setiap kali membuka port baru di Azure NSG, **Source port ranges wajib `*`**, dan angka port tujuan hanya ditulis di **Destination port ranges**. Selain itu, port baru juga wajib dibuka di firewall dalam Ubuntu (`ufw`).

5. **Menjaga Stabilitas RAM 887 MB dengan Swap 2 GB**
   - Model machine learning Python memakan sekitar 470 MB RAM. Penambahan Swap 2 GB sejak awal membuat proses instalasi dan layanan berjalan lancar tanpa *Out of Memory*.
   - Pelajaran: saat menggunakan **VS Code Remote - SSH**, proses `vscode-server` ikut memakan 150–250 MB RAM di VPS. Biasakan menutup jendela VS Code Remote (`File → Close Remote Connection` atau tutup jendela) setelah selesai agar RAM server kembali lega.

6. **Kecocokan Versi Python untuk Model ML**
   - Ubuntu 24.04 membawa Python 3.12 secara bawaan, sedangkan berkas model `joblib` menuntut `scikit-learn==1.9.1`, `xgboost==3.4.1`, dan Python `3.14.7`.
   - Solusi: memasang Python `3.14.7` secara terisolasi lewat `uv` ke `/opt/uv-python` dan `/var/www/platform/analitik/.venv`. Hasilnya keempat model langsung terbaca sempurna.

7. **Navigasi Dasar Linux dan Hak Akses File (`www-data` vs `azureuser`)**
   - Perintah `cd` hanya untuk membuka folder; untuk membaca isi berkas gunakan `cat`, `less`, atau `tail`.
   - Folder `/var/www/platform` dimiliki user sistem `www-data` demi keamanan web server, sehingga akun `azureuser` awalnya hanya bisa membaca di VS Code Remote. Jika ingin langsung mengedit dan menyimpan (`Ctrl + S`) dari VS Code Remote, tambahkan `azureuser` ke grup `www-data` tanpa melonggarkan izin berkas `.env` (tetap `600`).

---

## 3. Rencana Menambahkan Proyek Web Baru (+ Database MySQL Baru)

### 3.1 Prinsip Utama Agar Proyek TA Tetap Aman
- **Isolasi folder:** Proyek baru ditaruh di folder terpisah, misalnya `/var/www/proyek_baru` (tidak menyentuh `/var/www/platform`).
- **Isolasi basis data:** Buat database baru dan user MySQL baru khusus proyek kedua, agar tidak pernah bisa membaca atau mengubah data `capstone_pihps`.
- **Isolasi konfigurasi Nginx:** Buat file baru di `/etc/nginx/sites-available/proyek_baru` tanpa mengubah `/etc/nginx/sites-available/platform`.
- **Jaga batas RAM:** Karena RAM asli 887 MB, proyek baru yang aman ditambahkan adalah web ringan berbasis **HTML/CSS/JS statis**, **PHP native**, atau **Laravel ringan** (menumpang pada Nginx, PHP 8.3-FPM, dan MySQL 8 yang sudah menyala). Hindari menyalakan layanan background berat kedua (seperti Docker atau server ML/Node.js berat) pada VM ini.
- **Alamat akses (tanpa domain):** Proyek TA tetap di `http://20.2.81.214` (port `80`), proyek baru dijalankan di port terpisah seperti `http://20.2.81.214:8080`. Jika suatu saat punya domain, keduanya bisa dipindah ke subdomain di port `80`/`443`.

---

### 3.2 Tahapan Implementasi Proyek Baru (Saat Sudah Siap)

Ganti `proyek_baru`, `db_proyek_baru`, `user_proyek_baru`, dan `PASSWORD_BARU` sesuai nama proyek Anda nanti.

#### Langkah 1 — Siapkan Folder Proyek di VPS
```bash
sudo mkdir -p /var/www/proyek_baru
sudo chown -R www-data:www-data /var/www/proyek_baru
sudo usermod -aG www-data azureuser
sudo chmod -R g+rwX /var/www/proyek_baru
```
*(Setelah menjalankan `usermod`, tutup dan sambungkan ulang SSH / VS Code Remote sekali agar hak grup `www-data` aktif.)*

#### Langkah 2 — Buat Database dan User MySQL Baru
```bash
sudo mysql -uroot <<'SQL'
CREATE DATABASE db_proyek_baru CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'user_proyek_baru'@'127.0.0.1' IDENTIFIED BY 'PASSWORD_BARU';
GRANT ALL PRIVILEGES ON db_proyek_baru.* TO 'user_proyek_baru'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
```
Jika proyek baru punya berkas dump `.sql`:
```bash
sudo mysql -uroot db_proyek_baru < ~/dump_proyek_baru.sql
```
Atau jika Laravel memakai migrasi:
```bash
cd /var/www/proyek_baru
php artisan migrate --force
```

#### Langkah 3 — Unggah Kode Proyek Baru
- Bisa langsung *drag-and-drop* ke `/var/www/proyek_baru` lewat **VS Code Remote - SSH**, atau unggah arsip `.tar.gz` lewat `scp` dari laptop.
- Jika proyek baru memakai **Laravel**:
  1. Salin dan isi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=http://20.2.81.214:8080`, `DB_DATABASE=db_proyek_baru`, `DB_USERNAME=user_proyek_baru`, `DB_PASSWORD=PASSWORD_BARU`).
  2. Jalankan `composer install --no-dev --optimize-autoloader` dan `php artisan key:generate --force`.
  3. Atur hak akses folder:
     ```bash
     sudo chown -R www-data:www-data /var/www/proyek_baru
     sudo chmod -R 775 /var/www/proyek_baru/storage /var/www/proyek_baru/bootstrap/cache
     sudo chmod 600 /var/www/proyek_baru/.env
     ```

#### Langkah 4 — Tambah Konfigurasi Nginx (Port `8080`)
Buat berkas `/etc/nginx/sites-available/proyek_baru`:
```bash
sudo nano /etc/nginx/sites-available/proyek_baru
```
Isi untuk **Laravel** (ubah `root` menjadi `/var/www/proyek_baru` jika PHP biasa/HTML tanpa folder `public`):
```nginx
server {
    listen 8080;
    listen [::]:8080;
    server_name _;

    root /var/www/proyek_baru/public;
    index index.php index.html;

    charset utf-8;
    server_tokens off;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Aktifkan konfigurasi dan uji sebelum reload:
```bash
sudo ln -sf /etc/nginx/sites-available/proyek_baru /etc/nginx/sites-enabled/proyek_baru
sudo nginx -t
sudo systemctl reload nginx
```

#### Langkah 5 — Buka Port `8080` di 2 Lapis Firewall
1. **Firewall Ubuntu (di terminal SSH):**
   ```bash
   sudo ufw allow 8080/tcp
   sudo ufw status
   ```
2. **Portal Azure (`capstone` → Networking → Network settings → + Create port rule → Inbound port rule):**
   - **Source:** `Any`
   - **Source port ranges:** `*` *(wajib bintang)*
   - **Destination:** `Any`
   - **Destination port ranges:** `8080`
   - **Protocol:** `TCP`
   - **Action:** `Allow`
   - **Priority:** `320`
   - **Name:** `Allow-Proyek-Baru-8080`

#### Langkah 6 — Verifikasi Keduanya
1. Buka proyek baru: `http://20.2.81.214:8080`
2. Pastikan proyek TA tetap lancar: `http://20.2.81.214`
3. Cek kesehatan layanan dan memori di VPS:
   ```bash
   free -h
   sudo systemctl status nginx php8.3-fpm mysql layanan-model --no-pager
   curl http://127.0.0.1:8100/kesehatan
   ```

---

## 4. Referensi Cepat Perintah Harian

- **Masuk SSH dari PowerShell:**
  ```powershell
  ssh -i "d:\download browser - DD\capstone_key.pem" azureuser@20.2.81.214
  ```
- **Konfigurasi VS Code Remote - SSH (`C:\Users\muham\.ssh\config`):**
  ```sshconfig
  Host capstone-vps
      HostName 20.2.81.214
      User azureuser
      IdentityFile "d:\download browser - DD\capstone_key.pem"
  ```
- **Cek status layanan & kesehatan FastAPI:**
  ```bash
  sudo systemctl status nginx php8.3-fpm mysql layanan-model --no-pager
  curl http://127.0.0.1:8100/kesehatan
  ```
- **Cek log jika ada kendala:**
  ```bash
  sudo journalctl -u layanan-model -n 50 --no-pager
  sudo tail -n 50 /var/www/platform/capstone/storage/logs/laravel-*.log
  sudo tail -n 30 /var/log/nginx/error.log
  ```
- **Cek RAM, Swap, dan Disk:**
  ```bash
  free -h
  df -h /
  ```
