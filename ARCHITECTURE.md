# Архитектура проекта Yandex Reviews Viewer

## Как устроен проект

### 1. Двухслойная архитектура (Backend + Frontend SPA)

**Бэкенд (Laravel 13):**
- Отвечает за аутентификацию (Sanctum), бизнес-логику, парсинг данных, хранение в БД
- REST API на `/api/*`
- Валидация входных данных через Form Request

**Фронтенд (Vue 3 + Composition API):**
- Одностаничное приложение (SPA)
- Маршрутизация: `/login`, `/settings`, `/organization`
- Аутентификация: Bearer-токен в localStorage + axios interceptor
- Состояния загрузки/ошибки/пусто в каждом компоненте

### 2. Поток данных

```
Пользователь → Vue Router → axios → Laravel API → Service (парсер) → БД → JSON → Vue
```

### 3. Ключевые файлы

#### Backend

| Файл | Назначение |
|------|-----------|
| `app/Services/YandexMapsParser.php` | **Сервис парсинга.** Вынесен из контроллера. Содержит всю логику взаимодействия с Яндекс.Картами: извлечение ID организации из URL, запрос метаданных, пагинированный сбор отзывов, нормализация данных. |
| `app/Http/Controllers/OrganizationController.php` | Контроллер для парсинга, статистики и отзывов. Тонкий — только вызывает сервис. |
| `app/Http/Controllers/AuthController.php` | Логин/логаут через Sanctum. Возвращает токен + user. |
| `app/Http/Controllers/SettingsController.php` | CRUD для ссылки на Яндекс.Карты. |
| `app/Http/Requests/StoreOrganizationRequest.php` | Form Request с кастомной валидацией URL (regex-проверка, что это Яндекс.Карты). |
| `routes/api.php` | Все API-маршруты. Публичные: login. Защищённые: всё остальное (middleware auth:sanctum). |

#### Frontend

| Файл | Назначение |
|------|-----------|
| `resources/js/api.js` | axios-клиент с base URL `/api`, withCredentials, interceptor для 401. |
| `resources/js/router.js` | Vue Router с навигационными гардами (проверка аутентификации через `me()`). |
| `resources/js/components/LoginPage.vue` | Форма входа. Composition API: ref, async/await, обработка ошибок. |
| `resources/js/components/SettingsPage.vue` | Ввод ссылки + кнопка "Загрузить отзывы". Раздельные состояния для сохранения и парсинга. |
| `resources/js/components/OrganizationPage.vue` | Вывод статистики + список отзывов + пагинация. |

### 4. Архитектурные решения

**Парсер вынесен в отдельный сервис** (`app/Services/YandexMapsParser.php`):
- Контроллеры остаются «тонкими»
- Сервис можно тестировать независимо
- Можно заменить реализацию (например, на headless-браузер) без изменения контроллеров

**Парсинг через внутренний API Яндекса** (не headless):
- См. README → "Подход к парсингу" для полного обоснования

**Пагинация на сервере:**
- Все отзывы сохраняются в БД после парсинга
- Клиент запрашивает страницы через `?page=N&per_page=50`
- Laravel `paginate()` возвращает готовый пагинированный ответ с метаданными

**Валидация:**
- URL Яндекс.Карт: regex-проверка формата `https://yandex.ru/maps/org/...`
- Ошибки парсинга: try/catch с осмысленными сообщениями
- HTTP-статусы: 401 (неавторизован), 403 (чужой ресурс), 502 (ошибка Яндекса), 422 (validation)

### 5. Безопасность

- Sanctum SPA-аутентификация (cookie)
- Все API-эндпоинты (кроме login) защищены middleware `auth:sanctum`
- Проверка принадлежности организации пользователю (user_id)
- SQL-injection защита через Eloquent
- CSRF-защита через Sanctum
