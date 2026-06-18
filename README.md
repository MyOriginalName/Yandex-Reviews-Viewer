# Yandex Reviews Viewer

SPA на **Laravel 13 + Vue 3** для парсинга и просмотра отзывов с Яндекс.Карт через Puppeteer.

## Быстрый запуск

```bash
# 1. Установка PHP-зависимостей
composer install

# 2. Настройка .env
copy .env.example .env
php artisan key:generate

# 3. Создать БД и накатить миграции
php artisan migrate

# 4. Заполнить тестового пользователя
php artisan db:seed

# 5. Установка JS-зависимостей и сборка
npm install
npm run build

# 6. Запуск
php artisan serve
# Открыть http://localhost:8000
# Логин: admin@example.com / admin123
```

## Требования

- PHP 8.3+
- Node.js 18+
- Chrome или Edge (установленный в систему)
- Composer

## Структура

| Файл | Назначение |
|------|-----------|
| `app/Models/` | Модели (User, Organization, Review) |
| `app/Http/Controllers/` | API-контроллеры (Auth, Settings, Organization) |
| `app/Services/YandexMapsParser.php` | Сервис парсинга (исп. в CLI) |
| `resources/js/components/` | Vue-компоненты (Login, Settings, Organization) |
| `resources/js/scripts/parse_yandex.cjs` | Puppeteer-скрипт парсинга |
| `routes/api.php` | REST API маршруты |
| `routes/web.php` | SPA fallback |

## API

- `POST /api/login` — вход
- `GET|POST /api/settings` — список/добавление организаций
- `POST /api/organizations/parse` — запуск парсинга
- `GET /api/organizations/{id}/stats` — статистика
- `GET /api/organizations/{id}/reviews` — отзывы (пагинация)
