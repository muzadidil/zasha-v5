#!/usr/bin/env bash
# =============================================================================
# Zasha v5 — Deploy script untuk Hostinger SSH (multi-domain).
# -----------------------------------------------------------------------------
# Jalankan setelah `git pull` di server production:
#   cd ~/domains/zasha.online/zasha-app
#   bash deploy.sh
#
# Setup pertama kali: lihat SETUP-HOSTINGER.md di root project.
#
# Steps (semua idempotent — aman dijalankan berkali-kali):
#   1. composer install (no-dev, optimized)
#   2. build asset frontend (Vite/Tailwind)
#   3. migrate --force
#   4. seed master data idempotent
#   5. cache clear + optimize
#   6. storage symlink
#
# =============================================================================
set -e   # exit on first error

cd "$(dirname "$0")"

echo "=========================================="
echo "Zasha v5 — Deploy"
echo "Branch: $(git rev-parse --abbrev-ref HEAD)"
echo "Commit: $(git rev-parse --short HEAD)"
echo "=========================================="
echo

# 1. Install / update composer dependencies
#
#    ext-sodium: composer.lock mensyaratkan ext-sodium (lewat lcobucci/jwt
#    <- kreait/firebase-php) tapi PHP di Hostinger belum tentu mengaktifkannya.
#    Sudah dicek: pemakaian JWT di kode (FirebaseRtdbService::createCustomToken)
#    pakai RS256/OpenSSL, BUKAN Ed25519 yang butuh sodium — jadi aman dilewati.
#
#    Dulu ini bikin deploy mati total: `set -e` + composer gagal = script berhenti
#    di langkah 1, sehingga `optimize:clear` di langkah 4 TIDAK PERNAH jalan.
#    Akibatnya kode PHP baru sudah ter-git pull tapi cache lama masih dipakai —
#    gejalanya "kode sudah diubah & di-push tapi perilaku di production tidak
#    berubah sama sekali". Sekarang: coba normal dulu, kalau gagal ulangi dengan
#    platform requirement itu dilewati, dan deploy TETAP lanjut ke clear cache.
echo "[1/6] Composer install (production)..."
if ! composer install --no-dev --optimize-autoloader --no-interaction; then
    echo
    echo "  !! composer install gagal — ulangi tanpa syarat ext-sodium..."
    composer install --no-dev --optimize-autoloader --no-interaction \
        --ignore-platform-req=ext-sodium
fi

# 2. Build asset frontend (Vite + Tailwind v4)
#
#    WAJIB dan sering terlupa: `public/build/` ada di .gitignore, jadi CSS/JS
#    hasil kompilasi TIDAK ikut `git pull`. Kalau langkah ini dilewati, kelas
#    Tailwind BARU (mis. utility `bg-accent-*` dari perombakan tema seller)
#    tidak pernah masuk ke CSS yang disajikan — gejalanya tombol tampil POLOS/
#    PUTIH tanpa warna, dan teks berwarna jadi hitam biasa.
#
#    Sengaja TIDAK memakai `set -e` di sini: kalau build gagal (mis. memori
#    kurang), deploy tetap diteruskan supaya langkah clear cache di bawah tidak
#    ikut batal — kesalahan yang dulu bikin composer gagal = deploy mati total.
echo
echo "[2/6] Build asset frontend (Vite)..."
if command -v npm >/dev/null 2>&1; then
    if npm ci --no-audit --no-fund && npm run build; then
        echo "  Asset berhasil di-build."
    else
        echo "  !! BUILD ASSET GAGAL — deploy tetap dilanjutkan."
        echo "     Tampilan bisa rusak (tombol polos/putih) sampai build berhasil."
    fi
else
    echo "  !! npm TIDAK ditemukan di server — asset TIDAK di-build."
    echo "     Kelas Tailwind baru tidak akan ada di public/build, sehingga"
    echo "     tombol bisa tampil polos/putih dan teks berwarna jadi hitam."
    echo "     Aktifkan Node.js di hPanel Hostinger, lalu jalankan ulang deploy.sh."
fi

# 3. Run pending migrations
echo
echo "[3/6] Migrate database..."
php artisan migrate --force

# 4. Seed master data — HANYA seeder yang aman di-reseed berulang.
#    AdminSeeder sengaja TIDAK dipanggil di deploy karena akan reset
#    password admin ke default setiap kali jalan. Untuk admin baru,
#    jalankan manual: `php artisan db:seed --class=AdminSeeder`
echo
echo "[4/6] Seed master data (idempotent)..."
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=KategoriSeeder --force
php artisan db:seed --class=ModerationKeywordSeeder --force
php artisan db:seed --class=SettingSeeder --force

# 5. Clear & cache config
echo
echo "[5/6] Clear & rebuild cache..."
php artisan optimize:clear
# Filament menyimpan cache komponen/panel TERPISAH dari optimize:clear.
# Kalau ini pernah di-cache dan tidak dibersihkan, perubahan di
# app/Filament/Resources/*.php TIDAK berpengaruh walau file sudah ter-pull.
php artisan filament:optimize-clear || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Storage symlink (idempotent — skip kalau sudah ada)
echo
echo "[6/6] Ensure storage symlink..."
php artisan storage:link 2>/dev/null || echo "  (symlink sudah ada, skip)"

echo
echo "=========================================="
echo "Deploy selesai."
echo "Akses panel admin: /muzadidil"
echo "=========================================="
