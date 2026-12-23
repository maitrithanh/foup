FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY vite.config.js ./
COPY resources resources
COPY public public
RUN npm run build

FROM dunglas/frankenphp:1-php8.4-alpine
RUN install-php-extensions pdo_mysql intl opcache pcntl zip @composer
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY . .
COPY --from=assets /app/public/build public/build
COPY docker/php.ini /usr/local/etc/php/conf.d/foup.ini
RUN composer dump-autoload --no-dev --optimize && ln -sfn ../storage/app/public public/storage
ENV SERVER_NAME=:80 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["serve"]
