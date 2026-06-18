# Yandex Reviews Viewer

SPA на **Laravel 13 + Vue 3** для парсинга и просмотра отзывов с Яндекс.Карт.

## Требования

- PHP 8.3+, Node.js 18+, Chrome/Edge (установленный в систему), Composer
- Или Docker + Docker Compose

## Быстрый запуск (локально)

```bash
# 1. PHP-зависимости
composer install

# 2. .env
copy .env.example .env
php artisan key:generate

# 3. БД + миграции + тестовый пользователь
php artisan migrate
php artisan db:seed

# 4. JS-зависимости и сборка
npm install
npm run build

# 5. Запуск
php artisan serve
```

Открыть http://localhost:8000. Логин: `admin@example.com` / `admin123`

## Быстрый запуск (Docker)

```bash
# Генерация ключа
php -r "echo base64_encode(random_bytes(32));"  # скопировать вывод
# или используйте любой генератор APP_KEY

# Запуск
docker compose build
docker compose run --rm app php artisan key:generate --force
docker compose run --rm app php artisan migrate --force
docker compose run --rm app php artisan db:seed --force
docker compose up -d
```

Открыть http://localhost:8000.

> **Важно**: В Docker парсинг использует Chromium внутри контейнера.
> При локальном запуске скрипт ищет Chrome/Edge по стандартным путям Windows.

## Архитектура

### Стек

| Слой | Технология |
|------|-----------|
| Бэкенд | Laravel 13 (REST API) |
| База | SQLite |
| Фронтенд | Vue 3 (Composition API) + Vue Router |
| Сборка | Vite |
| Парсинг | Puppeteer (headless Chrome/Edge) |

### Структура проекта

```
app/
├── Http/Controllers/     # Auth, Settings, Organization
├── Models/               # User, Organization, Review
├── Services/
│   └── YandexMapsParser.php   # Сервис парсинга
database/migrations/      # Схема БД
resources/js/
├── components/           # LoginPage, SettingsPage, OrganizationPage
├── scripts/
│   └── parse_yandex.cjs  # Puppeteer-скрипт
├── api.js                # Axios-клиент
└── router.js             # Vue Router
routes/
├── api.php               # API-маршруты
├── web.php               # SPA fallback
└── console.php           # Artisan-команда парсинга
```

## API

| Метод | Путь | Описание |
|-------|------|----------|
| POST | `/api/login` | Вход (возвращает Bearer-токен) |
| POST | `/api/logout` | Выход |
| GET | `/api/me` | Текущий пользователь |
| GET | `/api/settings` | Список организаций |
| POST | `/api/settings` | Добавить организацию |
| DELETE | `/api/settings/{id}` | Удалить организацию |
| POST | `/api/organizations/parse` | Запустить парсинг |
| GET | `/api/organizations/{id}/stats` | Статистика |
| GET | `/api/organizations/{id}/reviews` | Отзывы (пагинация) |

## Подход к парсингу

Яндекс.Карты используют JavaScript-рендеринг и антибот-систему: данные отзывов
подгружаются асинхронно, HTML-страница содержит встроенный JSON-блоб
с конфигурацией (`{"config"...}`), в котором спрятан массив отзывов.
Обычный HTTP-запрос (file_get_contents / Guzzle) не сработает — сервер
возвращает JavaScript-вызов или пустой ответ.

**Решение**: headless-браузер (Puppeteer) с реальным Chrome/Edge.
Скрипт `parse_yandex.cjs`:

1. Загружает страницу организации в браузере — Яндекс видит настоящий
   User-Agent, куки, JS-окружение и отдаёт данные.
2. Извлекает мета-информацию (название, рейтинг, счётчики) из JSON-LD
   на главной странице.
3. Переходит на `/reviews/` и пагинированно выкачивает отзывы: через
   `page.evaluate()` выполняет fetch-запросы прямо в контексте браузера,
   разбирает HTML-ответы, извлекает отзывы из `{"config"...}` JSON.
4. Дубликаты отфильтровываются по `reviewId`.
5. Результат возвращается в JSON.

**Асинхронность**: HTTP-запрос на парсинг запускает Node.js-процесс в фоне
и сразу возвращает ответ. Фронтенд опрашивает `/stats` каждые 3 секунды.
По завершении результат импортируется в БД.

**Кэширование**: Все отзывы сохраняются в БД после парсинга.
Повторные запросы на просмотр отзывов идут уже из БД (пагинированно,
без повторного парсинга). Кнопка «Обновить» запускает перепарсинг.

## Что можно улучшить

1. **Очередь задач** — заменить фоновый `proc_open` на Laravel Queue
   (через Redis/базу), чтобы процессы не терялись при перезапуске.
2. **Логирование прогресса** — писать процент выполнения парсинга,
   чтобы фронтенд показывал прогресс-бар, а не просто «Парсинг...».
3. **Повторные попытки** — если парсинг упал с ошибкой сети,
   автоматически перезапускать 2-3 раза.
4. **Прокси и ротация User-Agent** — для надёжности при большом
   количестве запросов с одного IP.
5. **Тесты** — интеграционные тесты для парсера (замоканный HTML)
   и Feature-тесты для API.
6. **Docker** — multi-stage сборка, чтобы образ был легче.
