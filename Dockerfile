FROM php:8.2-cli

RUN apt-get update -qq && apt-get install -y -qq libonig-dev \
    && docker-php-ext-install mbstring \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY composer.json ./
COPY src/ ./src/
COPY bin/ ./bin/
COPY entrypoint.sh ./

RUN php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
    && php composer-setup.php --install-dir=/usr/local/bin --filename=composer \
    && php -r "unlink('composer-setup.php');" \
    && composer dump-autoload --no-dev -q \
    && chmod +x entrypoint.sh

ENTRYPOINT ["/app/entrypoint.sh"]
