#!/usr/bin/env bash
set -euo pipefail

echo "=================================================="
echo "  HaramainOS — Persiapan Server aaPanel (Apache)"
echo "=================================================="

if [ ! -f "artisan" ]; then
  echo "[ERROR] Jalankan script ini dari folder root aplikasi HaramainOS."
  exit 1
fi

echo "[1/5] Menginstall dependensi PHP (Composer)..."
composer install --no-dev --optimize-autoloader --no-interaction

echo "[2/5] Menyiapkan file konfigurasi .env..."
if [ ! -f ".env" ]; then
  cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64:" .env; then
  php artisan key:generate --force
fi

echo "[3/5] Membuat tautan penyimpanan publik (storage:link)..."
php artisan storage:link || true

echo "[4/5] Mengatur izin folder untuk user web server (www)..."
mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache
if id "www" >/dev/null 2>&1; then
  chown -R www:www storage bootstrap/cache .env
fi
chmod -R 775 storage bootstrap/cache
chmod 664 .env

echo "[5/5] Membersihkan cache awal..."
php artisan optimize:clear || true

echo ""
echo "=================================================="
echo "  SELESAI! Langkah terakhir:"
echo "  Buka https://domainanda.com/install di browser"
echo "  untuk menyelesaikan Setup Wizard HaramainOS."
echo "=================================================="

