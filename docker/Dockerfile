FROM php:8.4-cli

WORKDIR /var/www

RUN useradd -u 1000 -m developer

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    zip \
    libzip-dev \
    curl \
    ca-certificates \
    && docker-php-ext-install zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

USER developer

CMD ["sleep", "infinity"]