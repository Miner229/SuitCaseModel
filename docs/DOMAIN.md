# Подключение домена sade-bag.kz (Railway)

Сайт уже готов к домену: после настройки все адреса — `www.sade-bag.kz` и служебный
`…up.railway.app` — автоматически перенаправляются (301) на `https://sade-bag.kz`, а canonical,
sitemap и robots.txt указывают на основной домен.

## 1. Домен в Railway

1. Сервис **SuitCaseModel → Settings → Networking → Public Networking → + Custom Domain**.
2. Введите `sade-bag.kz` → **Add**. Railway покажет DNS-запись: тип **CNAME** и значение
   вида `xxxxxx.up.railway.app` (скопируйте его).
3. Ещё раз **+ Custom Domain** → `www.sade-bag.kz` → тоже покажет CNAME.

## 2. DNS у регистратора домена (ps.kz, hoster.kz, nic.kz и т.п.)

В панели регистратора → «Управление DNS» (DNS-зона) добавьте:

| Тип | Имя (хост) | Значение |
|---|---|---|
| CNAME | `www` | значение из Railway для www |
| CNAME или ALIAS/ANAME | `@` (корень, sade-bag.kz) | значение из Railway для sade-bag.kz |

Если регистратор **не разрешает CNAME для корня** (`@`) и не поддерживает ALIAS/ANAME:
перенесите DNS домена на бесплатный **Cloudflare** (cloudflare.com → Add site → укажите у регистратора
NS-серверы Cloudflare) и там создайте обе CNAME-записи. В Cloudflare у записей выключите
оранжевое облако (**DNS only**, серое облако) — иначе Railway не выдаст сертификат.

Удалите старые A-записи для `@` и `www`, если они остались от прежнего хостинга.

DNS обновляется от 15 минут до 24 часов. Когда записи заработают, в Railway напротив домена
появится зелёная галочка, а SSL-сертификат (https) выпустится автоматически.

## 3. Переменные в Railway (сервис SuitCaseModel → Variables)

Измените/добавьте:

```
APP_URL=https://sade-bag.kz
APP_ENV=production
```

- `APP_ENV=production` открывает сайт для Яндекса и Google (robots.txt перестаёт запрещать индексацию)
  и включает переадресацию с www и служебного адреса на основной домен.
  **Ставьте его только после того, как sade-bag.kz открывается по https**, иначе служебный адрес
  начнёт перенаправлять на ещё не работающий домен.
- `APP_SECRET` уже задан — не меняйте его (иначе формы, открытые у посетителей, попросят обновить страницу).

## 4. Проверка

```bash
php tests/postdeploy.php https://sade-bag.kz
```

Скрипт проверит сертификат, переадресации, robots/sitemap, счётчики и все ссылки.

## 5. После запуска

- Админка → **Настройки**: телефон, WhatsApp, email, Instagram, Facebook, номер Яндекс Метрики,
  коды Вебмастера и Search Console (см. `docs/SEO.md`).
- Telegram-уведомления: `TELEGRAM_BOT_TOKEN` и `TELEGRAM_CHAT_ID` в Variables (см. README).
- **Постоянный диск для фото** (обязательно до загрузки своих фото): Settings → Volumes →
  Mount path `/var/www/html/public/uploads`.
- Почта на домене (info@sade-bag.kz) настраивается отдельно — у регистратора или в Яндекс 360 для бизнеса.
