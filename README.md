
---

## Функциональность

1. **Авторизация** — SPA-логин через Sanctum (cookies + токены). Один сид-пользователь: `admin@example.com` / `admin123`
2. **Настройки** — ввод ссылки на карточку организации Яндекс.Картах с валидацией
3. **Парсинг** — извлечение ~600 отзывов, среднего рейтинга, количества оценок и отзывов
4. **Просмотр** — пагинация по 50 отзывов на страницу, рейтинг, счётчики

---

## Архитектура проекта

### Структура

```
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php          # Логин/логаут/me
│   │   │   ├── SettingsController.php      # CRUD ссылки на Яндекс
│   │   │   └── OrganizationController.php  # Парсинг + отзывы
│   │   └── Requests/
│   │       └── StoreOrganizationRequest.php # Валидация URL
│   ├── Models/
│   │   ├── Organization.php                # Модель организации
│   │   ├── Review.php                      # Модель отзыва
│   │   └── User.php                        # Пользователь (с HasApiTokens)
│   └── Services/
│       └── YandexMapsParser.php            # Парсер Яндекс.Карт
├── database/
│   ├── migrations/                         # Миграции БД
│   └── seeders/
│       └── DatabaseSeeder.php              # Сид-пользователь
├── resources/
│   ├── js/
│   │   ├── main.js                         # Точка входа Vue
│   │   ├── router.js                       # Маршрутизация
│   │   ├── api.js                          # HTTP-клиент (axios)
│   │   ├── App.vue                         # Корневой компонент
│   │   └── components/
│   │       ├── LoginPage.vue               # Страница входа
│   │       ├── SettingsPage.vue            # Настройки ссылки
│   │       └── OrganizationPage.vue        # Отзывы + пагинация
├── routes/
│   ├── api.php                             # API-маршруты (Sanctum)
│   └── web.php                             # SPA-роут (vue-router)
├── docker-compose.yml
├── Dockerfile
└── README.md
```

### База данных

**Таблицы:**
- `users` — пользователи (сид: admin)
- `organizations` — организации (ссылка, sid, рейтинг, счётчики)
- `reviews` — отзывы (автор, дата, текст, оценка, organization_id)
- `personal_access_tokens` — токены Sanctum

**Связи:** Organization hasMany Review, User hasOne Organization

### Аутентификация

Используется **Laravel Sanctum в SPA-режиме**. При запросе с того же домена Sanctum использует cookie-сессии. Для API-клиентов доступна Bearer-аутентификация по токену.

**Почему Sanctum, а не JWT:**
- Sanctum — first-party решение Laravel
- Не требует отдельного хранения токенов на фронтенде (cookies)
- Проще в настройке для SPA
- Поддержка как сессий, так и токенов одновременно

---

## Парсинг

Яндекс.Карты используют антибот-систему, которая возвращает CSRF-вызов
на любой небраузерный запрос к API. Только headless-браузер может
обойти эту защиту, поскольку он выполняет настоящий JavaScript,
имеет корректные заголовки и cookies реального браузера, поэтому используем Puppeteer

---

## API Endpoints

| Метод | Путь | Описание | Аутентификация |
|-------|------|----------|----------------|
| POST | `/api/login` | Вход в систему | Нет |
| POST | `/api/logout` | Выход | Sanctum |
| GET | `/api/me` | Текущий пользователь | Sanctum |
| GET | `/api/settings` | Получить настройки (ссылку) | Sanctum |
| POST | `/api/settings` | Сохранить ссылку | Sanctum |
| POST | `/api/organizations/parse` | Запустить парсинг | Sanctum |
| GET | `/api/organizations/{id}/stats` | Статистика организации | Sanctum |
| GET | `/api/organizations/{id}/reviews` | Отзывы (page, per_page) | Sanctum |
