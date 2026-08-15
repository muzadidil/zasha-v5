# Zasha v5 — "inDrive for Everything"

> Platform aggregator marketplace jasa lokal Jember — **pelanggan posting kebutuhan + budget, mitra ambil yang sanggup, harga ditentukan pelanggan, komisi 5% di depan**.

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php)](https://www.php.net/)
[![Filament](https://img.shields.io/badge/Filament-3.x-F59E0B)](https://filamentphp.com)

---

## 📑 Daftar Isi

1. [Quick Start](#-quick-start)
2. [Stack](#-stack)
3. [Konsep Bisnis](#-konsep-bisnis)
4. [Setup Development](#-setup-development)
5. [Konfigurasi External Service](#-konfigurasi-external-service)
6. [Struktur Direktori](#-struktur-direktori)
7. [Akun Awal](#-akun-awal)
8. [Testing](#-testing)
9. [Deployment](#-deployment)
10. [Spesifikasi Detail](#-spesifikasi-detail)

---

## 🚀 Quick Start

```bash
# 1. Clone & install
git clone https://github.com/muzadidil/zasha-v5.git
cd zasha-v5
composer install

# 2. Setup env
cp .env.example .env
php artisan key:generate

# 3. Setup database (MariaDB / MySQL)
# Edit .env: DB_DATABASE=zasha_v5 dst.
php artisan migrate

# 4. Seed admin user (untuk Filament)
php artisan db:seed --class=AdminSeeder

# 5. Jalankan dev server
php artisan serve
# Akses: http://localhost:8000
# Admin panel: http://localhost:8000/muzadidil
```

---

## 🛠 Stack

| Komponen | Versi | Tujuan |
|---|---|---|
| **PHP** | 8.2.12 | Runtime |
| **Laravel** | 12.x | Framework |
| **Filament** | 3.x | Admin panel (Zasha Tower) |
| **MariaDB** | 10.x | Database (production di Hostinger) |
| **Tailwind CSS** | 3.x (CDN) | Styling public web mobile |
| **Alpine.js** | 3.x | Interaktivitas client-side |
| **Plus Jakarta Sans** | — | Font UI |

### Library Composer Wajib

```bash
filament/filament              # Admin panel
laravel/sanctum                # API token (mobile + zasha app)
spatie/laravel-permission      # Role & permission admin
spatie/laravel-medialibrary    # Upload KTP, selfie, foto rumah
spatie/laravel-activitylog     # Audit trail status order, verifikasi
maatwebsite/excel              # Export laporan Excel
bavix/laravel-wallet           # Saldo komisi mitra (decimal_places=2)
```

---

## 💡 Konsep Bisnis

```
1. Pelanggan posting order
   - Kategori (dropdown 10+ kategori)
   - Deskripsi bebas
   - Budget (mereka tentukan sendiri)
   - Metode bayar (info untuk mitra)
   - Timeout (singkat 30dtk-1jam / panjang 1jam-1bln)
       ↓
2. Order masuk board Mitra (FCFS, filter haversine)
   - Saldo ≥ Rp 25.000: akses penuh
   - Saldo < Rp 25.000: top 10 termahal (trigger topup)
       ↓
3. Mitra klik "Ambil"
   - Komisi 5% potong saldo (di depan)
   - Detail kontak pelanggan muncul
   - Status order: pending → diambil
       ↓
4. Mereka koordinasi via WhatsApp (di luar app)
   - Mitra kerjakan order
   - Pelanggan bayar mitra langsung (cash/transfer/e-money)
       ↓
5. Mitra tandai "Selesai" → status: selesai
       ↓
6. Rating dua arah (WAJIB sebelum order baru)
   - Pelanggan rate mitra → rating_avg ke-update
   - Mitra rate pelanggan
   - Notif kedip merah kalau belum di-rating
```

**Aktor**:
- **Pelanggan** (`guard:pelanggan`): tabel `pelanggans`, auth via HP+password
- **Mitra/Zasha** (`guard:zasha`): tabel `zashas`, punya saldo komisi (Wallet), wajib KTP+selfie+liveness
- **Admin** (`guard:web`): tabel `users`, akses Filament `/muzadidil`

**Komisi 5%** = sumber income tunggal Zasha.online. Dipotong di depan, hangus jika cancel.

Lihat [DOKUMENTASI_ZASHA.md](DOKUMENTASI_ZASHA.md) untuk spec & aturan lengkap yang berlaku saat ini.

---

## 🔧 Setup Development

### Prasyarat

- PHP 8.2+ dengan ekstensi: `pdo_mysql`, `mbstring`, `xml`, `gd`, `zip`, `bcmath`, `fileinfo`
- Composer 2.x
- MariaDB 10.6+ atau MySQL 8.0+
- (Opsional) XAMPP untuk Windows dev

### Langkah Detail

```bash
# 1. Clone
git clone https://github.com/muzadidil/zasha-v5.git
cd zasha-v5

# 2. Install dependencies
composer install --optimize-autoloader

# 3. Setup environment
cp .env.example .env
php artisan key:generate

# 4. Buat database
# Via MariaDB CLI:
mysql -u root -p
> CREATE DATABASE zasha_v5 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
> EXIT;

# 5. Edit .env (cek section .env di bawah)

# 6. Migrate (16 tabel: 10 domain + 6 package)
php artisan migrate

# 7. Seed data awal (admin + kategori master)
php artisan db:seed

# 8. Storage symlink (untuk akses media library)
php artisan storage:link

# 9. Jalankan server
php artisan serve
```

### Tambahan untuk Production

```bash
# Compile theme Filament (Tailwind v3 CLI)
npx tailwindcss@3 \
  --input ./resources/css/filament/muzadidil/theme.css \
  --output ./public/css/filament/muzadidil/theme.css \
  --minify

# Optimize untuk production
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

---

## 🔌 Konfigurasi External Service

### 1. Database (MariaDB)

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zasha_v5
DB_USERNAME=root
DB_PASSWORD=
```

### 2. Fonnte (OTP WhatsApp)

Daftar di [fonnte.com](https://fonnte.com), beli token, lalu set:

```ini
FONNTE_TOKEN=your-fonnte-token-here
FONNTE_API_URL=https://api.fonnte.com/send
```

Dipakai untuk:
- OTP register & login Pelanggan (via `FonnteOtpService`)
- OTP register & login Mitra (via `MitraOtpService`)
- (Future) Notifikasi order baru ke mitra

**Tanpa token**, register akan gagal di step OTP dengan pesan "Konfigurasi OTP belum siap." (intentional, tidak ada bypass).

### 3. Tokopay (Topup QRIS) — Coming Soon

```ini
TOKOPAY_MERCHANT_ID=
TOKOPAY_SECRET=
TOKOPAY_MODE=sandbox  # atau production
```

Belum diintegrasi. Akan diaktifkan di iterasi Topup.

### 4. (Opsional) Mail Server

Untuk notifikasi email ke admin:

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=cs@zasha.online
MAIL_PASSWORD=your-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=cs@zasha.online
MAIL_FROM_NAME="Zasha.online"
```

---

## 📁 Struktur Direktori

```
zasha-v5/
├── app/
│   ├── Exceptions/         # Domain exceptions (OrderException, dst)
│   ├── Exports/            # Excel exports (OrderExport)
│   ├── Filament/           # Admin panel
│   │   ├── Pages/Dashboard.php
│   │   ├── Resources/      # CRUD admin (Pelanggan, Zasha, Order, dst)
│   │   └── Widgets/        # Stats, charts, leaderboard
│   ├── Http/Controllers/
│   │   ├── Auth/           # Pelanggan auth
│   │   ├── Auth/Mitra/     # Mitra auth (terpisah, guard zasha)
│   │   ├── Mitra/          # Board, profile, orders, dashboard mitra
│   │   ├── OrderController.php          # Pelanggan order
│   │   └── OrderRatingController.php    # Rating pelanggan → mitra
│   ├── Models/             # Domain models
│   ├── Providers/          # AppServiceProvider, FilamentPanelProvider
│   └── Services/           # Business logic (STRICT Service Pattern)
│       ├── OrderService.php
│       ├── RatingService.php
│       ├── ReportService.php
│       ├── TopupService.php
│       ├── ModerasiService.php
│       ├── FonnteOtpService.php
│       └── MitraOtpService.php
├── config/
│   ├── auth.php            # 3 guards: web, pelanggan, zasha
│   ├── moderasi.php        # Default blacklist keywords (fallback)
│   └── services.php        # Fonnte, Tokopay
├── database/migrations/    # 17+ migrations
├── resources/
│   ├── css/filament/muzadidil/   # Theme admin (Tailwind v3 source)
│   └── views/
│       ├── auth/           # Login/register pelanggan
│       ├── auth/mitra/     # Login/register mitra (3-step + KTP)
│       ├── errors/         # Custom 404/403/419/500/503
│       ├── layouts/public.blade.php
│       ├── mitra/          # Dashboard, board, orders, profile mitra
│       ├── order/          # Posting, success, riwayat pelanggan
│       └── public/         # Landing, mitra, about, faq, dll
└── routes/web.php          # Single source of truth routing
```

---

## 👤 Akun Awal

Setelah `php artisan db:seed`, akan tersedia:

**Admin (Filament)**:
- URL: `http://localhost:8000/muzadidil`
- Email: `admin@zasha.online`
- Password: `password` (ganti segera di production!)

Untuk test pelanggan/mitra, daftar manual via UI:
- Pelanggan: `http://localhost:8000/register`
- Mitra: `http://localhost:8000/mitra/register`

---

## 🧪 Testing

Smoke test via `tinker` selama development (no PHPUnit framework wajib untuk MVP):

```bash
# Buat file di tests-temp/
# Pakai pattern: Request::create() + app()->handle() + str_contains()
# Cleanup data dengan forceDelete() di akhir

php artisan tinker --execute="require 'tests-temp/test-X.php';"
```

Setiap feature commit punya smoke test 8-13 grup di tests-temp (auto-deleted setelah lulus).

Tipikal yang di-test:
- Route registered
- Render 200 + content check via `str_contains`
- Service business logic (create, transition status)
- Scope security (data X tidak bocor ke user Y)
- Cleanup ✓

---

## 🚢 Deployment

### Hostinger Business (Recommended)

```bash
# 1. Upload source via Git/FTP/SSH ke public_html parent dir
# 2. Run di SSH:
composer install --no-dev --optimize-autoloader
cp .env.example .env  # lalu edit
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=AdminSeeder --force
php artisan storage:link

# 3. Compile theme Filament
npx tailwindcss@3 \
  -i ./resources/css/filament/muzadidil/theme.css \
  -o ./public/css/filament/muzadidil/theme.css \
  --minify

# 4. Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Permissions
chmod -R 755 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache  # atau user Hostinger
```

### Document Root

Set Hostinger `Document Root` ke `public/` folder, **bukan** root project.

### Cron (untuk scheduled jobs nanti)

```cron
* * * * * cd /home/u_xxx/zasha-v5 && php artisan schedule:run >> /dev/null 2>&1
```

---

## 📚 Spesifikasi Detail

Master spec ada di [DOKUMENTASI_ZASHA.md](DOKUMENTASI_ZASHA.md) — dokumentasi
hidup yang diperbarui tiap ada perubahan penting (struktur DB, event Pusher,
aturan main). Lihat juga [BUGS.md](BUGS.md) untuk catatan bug ketiga repo.

Iteration log via Git commits — tiap commit punya:
- Subject 1 baris (conventional commits)
- Body penjelasan WHY + dampak
- Co-authored-by Claude untuk akuntabilitas AI

---

## 📞 Kontak

- **Owner**: Muzadidil Fuad
- **Domisili**: Bangsalsari, Jember
- **Email**: cs@zasha.online
- **WhatsApp**: +62 822-3245-8226

---

## 📄 License

Proprietary — © 2026 Zasha.online. All rights reserved.
