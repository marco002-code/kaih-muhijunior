#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Deploy Script — KAIH Muhijunior (https://kaih.muhijunior.id)
# ==============================================================================
# Pemakaian di server produksi:
#   chmod +x deploy.sh
#   ./deploy.sh              # default branch: main
#   BRANCH=master ./deploy.sh
# ==============================================================================

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BRANCH="${BRANCH:-main}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

cd "$APP_DIR"

echo "==> [1/7] Memeriksa file .env..."
if [ ! -f ".env" ]; then
    echo "ERROR: File .env belum ada di $APP_DIR"
    echo "Salin .env.example menjadi .env dan sesuaikan konfigurasi produksi terlebih dahulu."
    exit 1
fi

echo "==> [2/7] Mengaktifkan mode maintenance..."
"$PHP_BIN" artisan down --retry=60 || true
trap '"$PHP_BIN" artisan up || true' EXIT

echo "==> [3/7] Menarik kode terbaru dari branch '$BRANCH'..."
git pull --ff-only origin "$BRANCH"

echo "==> [4/7] Menginstal dependensi Composer (production)..."
"$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "==> [5/7] Menjalankan migrasi database..."
"$PHP_BIN" artisan migrate --force

echo "==> [6/7] Menyegarkan cache Laravel..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan event:cache

echo "==> [7/7] Memastikan izin direktori storage & bootstrap/cache..."
mkdir -p storage/app/private/kaih-photos storage/framework/{cache,sessions,views} storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

echo "==> Menjalankan restart queue (jika aktif)..."
"$PHP_BIN" artisan queue:restart || true

echo "==> Deploy KAIH Muhijunior selesai!"
