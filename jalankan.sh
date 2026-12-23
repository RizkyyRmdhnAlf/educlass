#!/bin/sh
# Menjalankan EduClass di komputer sendiri. Pakai: ./jalankan.sh [alamat] [port]
# Contoh agar bisa dibuka ponsel di Wi-Fi yang sama: ./jalankan.sh 0.0.0.0
cd "$(dirname "$0")" || exit 1
php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' 2>/dev/null || { echo "EduClass butuh PHP 8.3 atau lebih baru."; exit 1; }
# Folder vendor tidak ikut di GitHub, jadi dipasang di sini saat pertama kali.
if [ ! -f vendor/autoload.php ]; then
  command -v composer >/dev/null || { echo "Pasang Composer dulu dari getcomposer.org, lalu jalankan lagi."; exit 1; }
  composer install || exit 1
fi
[ -f database/database.sqlite ] || [ -f .env ] || php artisan educlass:install --demo || exit 1
HOST="${1:-127.0.0.1}"; PORT="${2:-8000}"
echo "Buka http://$( [ "$HOST" = 0.0.0.0 ] && echo alamat-ip-komputer-ini || echo "$HOST" ):$PORT  (Ctrl+C untuk berhenti)"
cd public && PHP_CLI_SERVER_WORKERS=4 exec php -d upload_max_filesize=12M -d post_max_size=64M -S "$HOST:$PORT" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
