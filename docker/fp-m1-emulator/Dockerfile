FROM php:8.2-cli

# Встановлюємо системні залежності для роботи з сокетами та zip
RUN apt-get update && apt-get install -y \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install sockets zip

# Копіюємо Composer з офіційного образу
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Копіюємо файл залежностей, якщо він є
COPY src/fp-m1-emulator/composer.json* ./

# Запускаємо встановлення (якщо файл існує)
RUN if [ -f composer.json ]; then composer install --no-interaction; fi

CMD ["php", "server.php"]
