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
#   2. migrate --force
#   3. seed master data idempotent
#   4. cache clear + optimize
#   5. storage symlink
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
echo "[1/5] Composer install (production)..."
if ! composer install --no-dev --optimize-autoloader --no-interaction; then
    echo
    echo "  !! composer install gagal — ulangi tanpa syarat ext-sodium..."
    composer install --no-dev --optimize-autoloader --no-interaction \
        --ignore-platform-req=ext-sodium
fi

# 2. Run pending migrations
echo
echo "[2/5] Migrate database..."
php artisan migrate --force

# 3. Seed master data — HANYA seeder yang aman di-reseed berulang.
#    AdminSeeder sengaja TIDAK dipanggil di deploy karena akan reset
#    password admin ke default setiap kali jalan. Untuk admin baru,
#    jalankan manual: `php artisan db:seed --class=AdminSeeder`
echo
echo "[3/5] Seed master data (idempotent)..."
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=KategoriSeeder --force
php artisan db:seed --class=ModerationKeywordSeeder --force
php artisan db:seed --class=SettingSeeder --force

# 4. Clear & cache config
echo
echo "[4/5] Clear & rebuild cache..."
php artisan optimize:clear
# Filament menyimpan cache komponen/panel TERPISAH dari optimize:clear.
# Kalau ini pernah di-cache dan tidak dibersihkan, perubahan di
# app/Filament/Resources/*.php TIDAK berpengaruh walau file sudah ter-pull.
php artisan filament:optimize-clear || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Storage symlink (idempotent — skip kalau sudah ada)
echo
echo "[5/5] Ensure storage symlink..."
php artisan storage:link 2>/dev/null || echo "  (symlink sudah ada, skip)"

echo
echo "=========================================="
echo "Deploy selesai."
echo "Akses panel admin: /muzadidil"
echo "=========================================="
