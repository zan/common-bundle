ARG PHP_VERSION=8.2
FROM php:${PHP_VERSION}-cli-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libsqlite3-dev libonig-dev libxml2-dev \
    && docker-php-ext-install intl pdo_sqlite mbstring dom xml xmlwriter \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# A global Flex plugin restricts transitive Symfony components as well as direct ones.
# It is tooling only and is never added to the bundle's dependencies.
ENV COMPOSER_HOME=/opt/composer
RUN composer global config allow-plugins.symfony/flex true \
    && composer global require symfony/flex:^2.6 --no-interaction --no-progress --no-scripts

WORKDIR /tmp
ENTRYPOINT ["bash", "/source/docker/tests/run.sh"]
