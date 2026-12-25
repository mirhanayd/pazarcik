# Pazarcık

KKTC için al-sat, yemek siparişi ve market, tek uygulamada. Lefke Avrupa Üniversitesi'nden başlayıp KKTC'nin 6 ilçesine
yayılması hedefleniyor.
Bu repo, açık kaynak [OpenClassify](https://github.com/openclassify/openclassify) (MIT) projesinin bir fork'u.
Pazarcık'a özel her şey `Modules/Kktc` ve `Modules/Store` modüllerinde ve `mobile/` klasöründe; OpenClassify çekirdeğine
olabildiğince az dokunuluyor.

| Parça | Yer |
| --- | --- |
| KKTC konumları (ilçe → köy → mahalle), kategoriler, seeder'lar | `Modules/Kktc/Data`, `Modules/Kktc/Database` |
| Mobil REST API (`/api/v1`, Sanctum) | `Modules/Kktc/routes/api.php`, `Modules/Kktc/Http` |
| AI ilan asistanı (fotoğraftan taslak, fiyat aralığı, moderasyon) | `Modules/Kktc/Support/ListingAssistant.php` |
| Yemek ve market: işletmeler, menü, sepet, sipariş akışı, API | `Modules/Store` |
| Mobil uygulama (Expo, Android APK / iOS) | `mobile/` |
| Testler | `tests/Feature` |

## Marka

| Token | Açık tema | Koyu tema |
| --- | --- | --- |
| Vurgu (bakır) | `#B4531F`, üzerinde beyaz yazı (kontrast 5,0) | `#E8875A`, üzerinde koyu yazı (kontrast 7,2) |
| Vurgu, basılı | `#8F3D14` | `#F0A27A` |
| Vurgu, yumuşak zemin | `#FBEFE8` | `#2D1A10` |

Bakır, Lefke'nin maden geçmişine gönderme. Geri kalan her şey OpenClassify'ın Apple tarzı nötr gri skalası; vurgu rengi
yalnızca ana eylemlerde (Mesaj gönder, Yayınla, Kabul et), seçili sekmede ve okunmamış rozetlerinde kullanılıyor.
Web: `resources/css/base/tokens.css`. Mobil: `mobile/src/lib/theme.ts`. Simgeler geçici "p" monogramı.

## Yemek ve market

Restoran ve market aynı `Store` modelini kullanır, tür alanı (`restaurant`, `market`) ayırır.

1. İşletme sahibi panelden başvurur, bölüm ve ürünlerini ekler. Yönetici `/admin/stores` sayfasında yayına alır.
2. Müşteri teslimat yerini seçer, sepetini doldurur ve siparişi gönderir. Ödeme kapıda nakit ya da kartla yapılır.
3. Sipariş satıcının ekranına anında düşer: onay, yola çıktı, teslim edildi. Onay süresi 15 dakikadır
   (`STORE_ACCEPT_MINUTES`), süre dolarsa zamanlayıcı siparişi iptal eder.
4. Teslimden sonra müşteri puan ve yorum bırakır. Yönetici `/admin/store-orders` sayfasından siparişi iptal edebilir
   ya da yorumu kaldırabilir.

Fiyat, stok, en düşük tutar ve teslimat bölgesi her zaman sunucuda hesaplanır. Çalışma saatleri `Asia/Famagusta` saat
dilimine göredir. Kategoriler ve sınırlar `Modules/Store/config/store.php` dosyasındadır.

## Yerelde çalıştırma

```bash
cp .env.example .env
composer install && php artisan key:generate
php artisan migrate && php artisan migrate --path=database/settings
php artisan db:seed            # OpenClassify demo verisi, KKTC konumları ve kategoriler, örnek restoran ve market
composer dev                   # web, kuyruk, Reverb, Vite
vendor/bin/phpunit             # API testleri (openclassify_test veritabanı gerekir)
```

Konum verisi: Lefke köyleri TRNC İstatistik Kurumu 2011 sayımından (citypopulation.de), Gazimağusa/Güzelyurt/Lapta/Tatlısu
mahalleleri Vikipedi'deki "List of populated places in Northern Cyprus" sayfasından. Diğer ilçeler başlangıç listesidir;
lansmandan önce resmî listeyle karşılaştırılmalı. Eksikler admin panelinden eklenebilir, seeder var olan kayıtları silmez.

Yalnızca KKTC verisini yüklemek için: `php artisan db:seed --class="Modules\Kktc\Database\Seeders\KktcDatabaseSeeder"`

## Sunucu (Oracle Cloud Always Free)

Tek sunucu, Docker Compose: FrankenPHP (web + otomatik HTTPS), PostgreSQL 16, kuyruk, zamanlayıcı, Reverb ve günlük
veritabanı yedeği. Dosyalar `deploy/` klasöründe.

1. Ubuntu 24.04 (aarch64) bir VM aç, güvenlik listesinde TCP 80 ve 443'ü aç.
2. VM oluştururken `deploy/cloud-init.sh` içeriğini "cloud-init script" alanına yapıştır (token ve e-postayı doldur)
   ya da SSH ile bağlanıp aynı satırları çalıştır.
3. 10-15 dakika sonra site `https://<ip-tireli>.sslip.io` adresinde açılır, admin paneli `/admin`.

Alan adı: `deploy/site.conf` içine `DOMAIN=ornek.com` yaz ve push'la. Sunucu her 5 dakikada `main` dalını kontrol eder,
değişiklik varsa kendini günceller; alan adının A kaydı sunucu IP'sini gösterdiğinde sertifika otomatik alınır.

Sunucuda: `sudo pazarcik ps`, `sudo pazarcik logs web`, `sudo pazarcik update`, `sudo pazarcik admin e-posta`,
`sudo pazarcik env OPENAI_API_KEY sk-...`. Durum raporu `ops-status` dalına, CI sonuçları `ci-status` dalına yazılır.
Yedekler: `/var/backups/pazarcik` (14 gün).

---

# OpenClassify

OpenClassify is a modular classifieds marketplace built with Laravel 13 and Filament v5.

![OpenClassify Screenshot](public/screenshot.jpg)

## Core Stack

- PHP 8.4+
- Laravel 13
- PostgreSQL 16+
- FilamentPHP v5
- `nwidart/laravel-modules`
- Blade + hand-authored CSS design system + Vite
- TypeScript (strict) for all browser behaviour
- Spatie Permission
- Laravel Reverb + Echo (realtime chat)

## Architecture

Modular monolith. Every business capability lives in `Modules/*` with its own routes,
models, migrations, seeders, translations and views. Modules never JOIN across each
other's tables; cross-module reads go through the composition-root helpers in
`app/Support/*Directory.php`.

Conventions enforced across the codebase:

- `declare(strict_types=1);` in every PHP file
- No comments — names and types carry the meaning
- SoftDeletes on every domain table
- Fat models own all database access; controllers stay thin
- English identifiers, with per-module `lang/{locale}/messages.php` translations

### Modules

| Module | Responsibility |
|--------|----------------|
| `Site` | Layout, home, settings, locale switching |
| `Listing` | Listings, custom fields, browse and detail |
| `Category` | Category tree |
| `Location` | Countries, cities, districts |
| `User` | Auth, profiles, public seller storefronts |
| `Panel` | Subscriber dashboard and listing wizard |
| `Conversation` | Buyer/seller inbox with realtime messages |
| `Store` | Restaurants, markets, menus, carts and delivery orders |
| `Favorite` | Saved listings, sellers and searches |
| `Offer` | Price offers and negotiation |
| `Review` | Seller ratings and reviews |
| `Report` | Abuse reports and moderation queue |
| `Notification` | In-app notification feed |
| `Promotion` | Featured/urgent promotion plans and orders |
| `Page` | CMS pages, sitemap.xml, robots.txt |
| `Video` | Listing video upload and transcoding |
| `Admin` | Filament admin panel wiring |
| `Theme` | View theme resolution |
| `Demo` | Per-visitor demo schemas |

Create a new module:

```bash
php artisan module:make ModuleName
```

Enable it in `modules_statuses.json`.

## Frontend

The browser layer is strict TypeScript compiled by Vite. There is no runtime
framework and no animation.

```
resources/ts/core/       DOM, HTTP, storage and behaviour-registry primitives
resources/ts/modules/    One file per behaviour, mounted from data-* attributes
resources/ts/realtime/   Echo subscription for the inbox
resources/css/base/      Design tokens, reset, typography, layout
resources/css/components/ Component styles (button, card, header, panel, ...)
```

Behaviour is bound declaratively: a module declares a selector, the registry mounts
it once per element. No inline scripts in Blade.

```bash
npm run type-check   # tsc --noEmit, strict + noUncheckedIndexedAccess
npm run lint         # eslint, type-checked rules
npm run build        # type-check then vite build
```

Breakpoints: base (phone), 40rem, 48rem (tablet), 64rem (desktop), 80rem (wide).

## Quick Start

### Docker

```bash
cp .env.example .env
docker compose up -d
```

App URLs:

- Frontend: `http://localhost:8000`
- Admin: `http://localhost:8000/admin`
- Panel: `http://localhost:8000/panel`

### Local

Requirements: PHP 8.4+, Composer, Node 20+, PostgreSQL 16+.

Create the database first:

```bash
createdb openclassify
```

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
composer run dev
```

`db:seed` populates every module with realistic sample data: locations, a category
tree, 120 listings with images, videos, conversations, favourites, offers, reviews,
reports, notifications, promotion plans and orders, and CMS pages.

## Seeded Accounts

| Role | Email | Password |
|------|-------|----------|
| Admin | `a@a.com` | `236330` |
| Member | `b@b.com` | `36330` |

## Demo Mode

Demo mode provisions a temporary, per-visitor marketplace schema.

Requirements:

- `DB_CONNECTION=pgsql`
- `DEMO=1`

Minimal `.env`:

```env
DEMO=1
DEMO_TTL_MINUTES=360
DEMO_SCHEMA_PREFIX=demo_
DEMO_COOKIE_NAME=oc2_demo
DEMO_LOGIN_EMAIL=a@a.com
DEMO_PUBLIC_SCHEMA=public
```

Commands:

```bash
php artisan demo:prepare
php artisan demo:cleanup
```

Notes:

- First guest homepage shows only `Prepare Demo`.
- `Prepare Demo` creates/reuses a private schema and logs in seeded admin.
- Expired demos are cleaned up automatically (hourly schedule).

## Realtime Chat (Reverb)

Set `.env`:

```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=app_id
REVERB_APP_KEY=app_key
REVERB_APP_SECRET=app_secret
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

Start:

```bash
composer run dev
```

Channel strategy:

- private channel: `users.{id}.inbox`, events: `InboxMessageCreated`, `ConversationReadUpdated`
- private channel: `users.{id}.orders`, event: `order.updated`

## Code Checks and Build

```bash
npm run type-check
npm run lint
npm run build
vendor/bin/pint
```

## Production Checklist

```bash
php artisan migrate --force
php artisan db:seed --class="Modules\Kktc\Database\Seeders\KktcProductionSeeder" --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Never run a plain `db:seed` in production: it creates demo accounts with public passwords.

## Contributors

- Website: [openclassify.com](https://openclassify.com)
- Package: [openclassify/openclassify](https://packagist.org/packages/openclassify/openclassify)
- Contributors: [GitHub graph](https://github.com/openclassify/openclassify/graphs/contributors)
