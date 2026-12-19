#!/usr/bin/env bash
# Локальный стенд для разработки и тестов: MariaDB + тестовая БД + мок Telegram + сервер PHP.
#   bash bin/dev-stand.sh
# Повторный запуск безопасен. Только для разработки: пароли тестовые, .env не перезаписывается.
set -euo pipefail
cd "$(dirname "$0")/.."

command -v mariadbd >/dev/null || { echo "Нет MariaDB: sudo apt-get install -y mariadb-server (или docker compose up)"; exit 1; }

# 1. MariaDB
if ! mariadb -e 'select 1' >/dev/null 2>&1; then
  mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld 2>/dev/null || true
  (mariadbd-safe >/dev/null 2>&1 &)
  for _ in $(seq 1 30); do mariadb -e 'select 1' >/dev/null 2>&1 && break; sleep 1; done
fi

# 2. Тестовая база и пользователь
mariadb -e "CREATE DATABASE IF NOT EXISTS chemodan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'chemodan'@'127.0.0.1' IDENTIFIED BY 'localtest';
CREATE USER IF NOT EXISTS 'chemodan'@'localhost' IDENTIFIED BY 'localtest';
GRANT ALL ON chemodan.* TO 'chemodan'@'127.0.0.1';
GRANT ALL ON chemodan.* TO 'chemodan'@'localhost';
FLUSH PRIVILEGES;"

# 3. .env для стенда (если его ещё нет)
if [ ! -f .env ]; then
  cat > .env <<ENV
APP_ENV=development
APP_URL=http://localhost:8000
APP_FORCE_HTTPS=0
APP_DEBUG=1
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=chemodan
DB_USER=chemodan
DB_PASS=localtest
TELEGRAM_BOT_TOKEN=123456:TEST
TELEGRAM_CHAT_ID=-100123
TELEGRAM_API_BASE=http://127.0.0.1:8099
APP_SECRET=$(php -r 'echo bin2hex(random_bytes(32));')
TRUST_PROXY=0
ENV
fi

# 4. Таблицы и демо-данные
php bin/install.php --admin=admin --password=TestPass12345 >/dev/null

# 5. Мок Telegram и сервер сайта
curl -s -o /dev/null http://127.0.0.1:8099 2>/dev/null || (php -S 127.0.0.1:8099 tests/mock/telegram.php >/dev/null 2>&1 &)
curl -s -o /dev/null http://localhost:8000 2>/dev/null || (php -S localhost:8000 -t public public/router.php >storage/logs/dev-server.log 2>&1 &)
sleep 1

echo "Стенд готов: http://localhost:8000 (админка admin / TestPass12345)"
echo "Тесты: php tests/smoke.php http://localhost:8000 && node tests/e2e.js http://localhost:8000"
