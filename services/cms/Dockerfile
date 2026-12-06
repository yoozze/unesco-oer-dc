FROM drupal:10.6.23-php8.3-apache-bookworm

ARG ROOT
ARG ENV
ARG DB_NAME
ARG DB_USER
ARG DB_PASSWORD
ARG DB_PORT
ARG DRUPAL_HASH_SALT
ARG PROJECT_BASE_URL

# Set env variables (runtime Compose env overrides these)
ENV DB_NAME=${DB_NAME}
ENV DB_USER=${DB_USER}
ENV DB_PASSWORD=${DB_PASSWORD}
ENV DB_PORT=${DB_PORT}
ENV DRUPAL_HASH_SALT=${DRUPAL_HASH_SALT}
ENV PROJECT_BASE_URL=${PROJECT_BASE_URL}

# Copy project files from host
COPY $ROOT/drupal.sh ./
COPY $ROOT/composer.json $ROOT/composer.lock ./
COPY $ROOT/package.json ./
COPY $ROOT/patches ./patches
COPY $ROOT/scripts ./scripts
COPY $ROOT/src/preprocess.php ./web/
COPY $ROOT/config/php.$ENV.ini /usr/local/etc/php/php.ini
COPY $ROOT/config/crontab /var/spool/cron/crontabs/root

# Install build dependencies
RUN apt-get update && apt-get install -y \
    nano \
    unzip \
    default-mysql-client \
    rsync \
    moreutils \
    jq \
    npm \
    cron \
    && rm -rf /var/lib/apt/lists/*

# Install PHP deps from committed lockfile (reproducible; rebuild when lock changes)
RUN touch /.dockerenv
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-interaction --prefer-dist

# Prepare scripts
RUN chmod +x ./scripts/docker-entrypoint.sh ./scripts/write_cron_env.sh ./scripts/cron_drupal.sh ./scripts/cron_env.sh

# Apply patches
RUN bash patches/patch.sh

# Install APCu
RUN pecl install apcu

# Build assets
RUN jq '.workspaces=["web/modules/custom/*","web/themes/custom/*"]' package.json | sponge package.json
# RUN npm install && npm run build

# Write cron env from runtime, start cron, then Apache
ENTRYPOINT ["./scripts/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
