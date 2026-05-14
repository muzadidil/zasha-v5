# Setup Zasha v5 di Hostinger Shared Hosting (Multi-Domain)

Panduan setup pertama kali. Sekali setup, selanjutnya cukup `git pull` + `bash deploy.sh`.

## Target struktur akhir

```
~/domains/zasha.online/
├── zasha-app/                              ← Laravel (git pull di sini)
│   ├── app/
│   ├── public/
│   ├── routes/
│   ├── .env                                ← production secrets
│   └── ... (file Laravel lain)
└── public_html/
    ├── index.php                           ← proxy 2 baris
    ├── .htaccess                           ← copy dari zasha-app/public/.htaccess
    ├── favicon.ico, images/...             ← static (symlink opsional)
    └── mitra/
        ├── index.php                       ← proxy 2 baris
        └── .htaccess
```

## Prasyarat

- [x] Subdomain `mitra.zasha.online` sudah dibuat di hPanel → DocumentRoot `public_html/mitra/`
- [x] Akses SSH ke Hostinger (cek di hPanel → SSH Access)
- [x] Database MySQL sudah dibuat + username/password siap

## Langkah-langkah

### 1. Backup data lama (kalau ada)

```bash
ssh u607709216@<host>
cd ~/domains/zasha.online/

# Backup database
mysqldump -u <db_user> -p <db_name> > ~/backup-db-$(date +%Y%m%d).sql

# Backup files lama
mv public_html public_html-OLD-$(date +%Y%m%d)
```

### 2. Clone Laravel ke folder `zasha-app/`

```bash
cd ~/domains/zasha.online/
git clone https://github.com/muzadidil/zasha-v5.git zasha-app
cd zasha-app

# Install dependencies
composer install --no-dev --optimize-autoloader

# Setup .env (copy dari .env.example, lalu edit)
cp .env.example .env
nano .env
```

Isi `.env` production minimal:

```env
APP_NAME="Zasha.online"
APP_ENV=production
APP_KEY=                             # WAJIB: jalankan `php artisan key:generate`
APP_DEBUG=false
APP_URL=https://zasha.online

# Multi-domain — WAJIB di production
APP_DOMAIN=zasha.online
MITRA_DOMAIN=mitra.zasha.online

# Database (sesuaikan dengan kredensial Hostinger)
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u607709216_zasha
DB_USERNAME=u607709216_zasha
DB_PASSWORD=<password>

# Session (cookie share antara root domain & subdomain)
SESSION_DOMAIN=.zasha.online         # leading dot = include subdomain
SESSION_SECURE_COOKIE=true           # production HTTPS

# Fonnte (WhatsApp OTP)
FONNTE_TOKEN=<token-fonnte>

# Tokopay (kalau sudah ready)
TOKOPAY_MERCHANT_ID=
TOKOPAY_SECRET=
TOKOPAY_MODE=production
```

Generate APP_KEY:
```bash
php artisan key:generate
```

### 3. Bikin proxy `public_html/index.php` (domain utama)

```bash
mkdir -p ~/domains/zasha.online/public_html
cd ~/domains/zasha.online/public_html
```

Buat file `index.php`:
```bash
cat > index.php <<'EOF'
<?php
require __DIR__ . '/../zasha-app/public/index.php';
EOF
```

Copy `.htaccess` dari Laravel:
```bash
cp ~/domains/zasha.online/zasha-app/public/.htaccess .
```

### 4. Bikin proxy `public_html/mitra/index.php` (subdomain)

```bash
mkdir -p ~/domains/zasha.online/public_html/mitra
cd ~/domains/zasha.online/public_html/mitra
```

Buat file `index.php`:
```bash
cat > index.php <<'EOF'
<?php
require __DIR__ . '/../../zasha-app/public/index.php';
EOF
```

Copy `.htaccess`:
```bash
cp ~/domains/zasha.online/zasha-app/public/.htaccess .
```

### 5. Symlink static files (favicon, images, robots.txt)

Supaya `zasha.online/favicon.ico` dan `mitra.zasha.online/favicon.ico` keduanya work:

```bash
cd ~/domains/zasha.online/public_html

# Symlink ke file static di zasha-app/public/
ln -s ../zasha-app/public/favicon.ico favicon.ico
ln -s ../zasha-app/public/robots.txt robots.txt
ln -s ../zasha-app/public/images images

# Sama untuk subdomain mitra
cd ~/domains/zasha.online/public_html/mitra
ln -s ../../zasha-app/public/favicon.ico favicon.ico
ln -s ../../zasha-app/public/robots.txt robots.txt
ln -s ../../zasha-app/public/images images
```

### 6. Storage symlink (untuk file upload)

```bash
cd ~/domains/zasha.online/zasha-app
php artisan storage:link
```

Ini bikin `zasha-app/public/storage` → `zasha-app/storage/app/public`. Karena `public_html/index.php` masuk ke `zasha-app/public/index.php`, URL `zasha.online/storage/...` akan work.

### 7. Run migration & seeder

```bash
cd ~/domains/zasha.online/zasha-app
bash deploy.sh
```

Script ini idempotent — aman dijalankan berkali-kali.

### 8. Bikin admin pertama (sekali saja)

```bash
php artisan db:seed --class=AdminSeeder
```

Default: `admin@zasha.online` / password `password`. **WAJIB ganti password setelah login pertama** lewat `/muzadidil/users`.

### 9. Verifikasi

Buka di browser:

| URL | Expected |
|---|---|
| `https://zasha.online` | Landing pelanggan |
| `https://zasha.online/login` | Form login pelanggan |
| `https://zasha.online/muzadidil/login` | Form login admin |
| `https://mitra.zasha.online` | Landing mitra |
| `https://mitra.zasha.online/login` | Form login mitra |
| `https://mitra.zasha.online/dashboard` | Redirect ke `/login` (belum auth) |

Kalau ada yang **404 atau 500**, cek:
```bash
tail -50 ~/domains/zasha.online/zasha-app/storage/logs/laravel.log
```

### 10. (Opsional) Setup deploy alias

Tambah ke `~/.bashrc` supaya gampang:

```bash
echo 'alias zasha-deploy="cd ~/domains/zasha.online/zasha-app && git pull && bash deploy.sh"' >> ~/.bashrc
source ~/.bashrc
```

Selanjutnya tinggal:
```bash
zasha-deploy
```

## Troubleshooting

### Subdomain `mitra.zasha.online` 404

Cek DocumentRoot di hPanel → Subdomains → mitra. Harus point ke `public_html/mitra/`. Setelah itu DNS propagate 5-30 menit.

### `public_html/.htaccess` rewrite tidak jalan

Hostinger default sudah enable mod_rewrite. Pastikan `.htaccess` punya `RewriteEngine On` di baris pertama. File `.htaccess` Laravel default sudah include itu.

### Session tidak persist antar domain

Pastikan `SESSION_DOMAIN=.zasha.online` (dengan **leading dot**). Tanpa dot, cookie cuma valid di host exact.

### Mitra login → redirect ke pelanggan login

Pastikan `APP_DOMAIN` dan `MITRA_DOMAIN` di `.env` sudah diisi DAN `php artisan config:cache` sudah dijalankan setelah edit `.env`.

```bash
php artisan config:clear
php artisan config:cache
```

### Permission denied di storage/

```bash
chmod -R 775 ~/domains/zasha.online/zasha-app/storage
chmod -R 775 ~/domains/zasha.online/zasha-app/bootstrap/cache
```

## Maintenance

- **Update kode**: `zasha-deploy` (alias dari step 10) atau manual `cd ~/domains/zasha.online/zasha-app && git pull && bash deploy.sh`
- **Cek log**: `tail -f ~/domains/zasha.online/zasha-app/storage/logs/laravel.log`
- **Backup DB harian**: setup cron job di hPanel → Advanced → Cron Jobs:
  ```
  0 2 * * * mysqldump -u <user> -p<pw> <db> | gzip > ~/backup-$(date +\%Y\%m\%d).sql.gz
  ```
