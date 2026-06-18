FROM php:8.3-cli

# Системные зависимости
RUN apt-get update && apt-get install -y \
    curl unzip git \
    chromium \
    nodejs npm \
    && rm -rf /var/lib/apt/lists/*

# PHP расширения
RUN docker-php-ext-install pdo sqlite

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Рабочая директория
WORKDIR /app

# Зависимости (кэширование слоя)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader

COPY package.json package-lock.json ./
RUN npm install --ignore-scripts

# Код приложения
COPY . .

# Сборка фронта и автозагрузка
RUN composer dump-autoload && npm run build

# Chrome для Puppeteer
ENV PUPPETEER_SKIP_DOWNLOAD=true
ENV CHROME_PATH=/usr/bin/chromium

EXPOSE 8000

CMD php artisan serve --host=0.0.0.0 --port=8000
