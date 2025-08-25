FROM php:8.3-fpm

# Cài extension cần thiết
RUN apt-get update && apt-get install -y \
    git unzip libzip-dev ffmpeg libpng-dev libjpeg-dev libfreetype6-dev \
    libonig-dev libxml2-dev \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install pdo pdo_mysql zip gd mbstring xml


# Cài Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Copy file composer trước để cache dependency
COPY composer.json composer.lock ./

# Copy code tối thiểu để composer có thể autoload
COPY src ./src

# Chạy composer install
RUN composer install --no-dev --optimize-autoloader

# Copy toàn bộ project (trừ vendor do đã có .dockerignore)
COPY . .

# Copy php.ini custom nếu có
COPY docker/php.ini /usr/local/etc/php/php.ini

EXPOSE 8080
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]

