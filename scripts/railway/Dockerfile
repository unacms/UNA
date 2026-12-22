FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libzip-dev \
        ffmpeg \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd mysqli pdo_mysql zip exif opcache \
    && a2enmod rewrite deflate expires headers \
    && rm -rf /var/lib/apt/lists/*

# PHP's built-in default shows errors in the page: a warning before an API response's JSON
# breaks NEO's parsing of it, and messages show server paths. They go to the Apache error
# log instead, which is the container's stderr and so Railway's logs.
RUN printf '%s\n' \
        'display_errors=Off' \
        'display_startup_errors=Off' \
        'log_errors=On' \
        'short_open_tag=On' \
        'memory_limit=256M' \
        'upload_max_filesize=64M' \
        'post_max_size=64M' \
        'max_input_vars=5000' \
        'variables_order=EGPCS' \
        > /usr/local/etc/php/conf.d/una.ini

# The bundled static plugins/ffmpeg/ffmpeg.exe segfaults on URL inputs (it resolves
# hostnames with static glibc), which broke every video poster. Run Debian's ffmpeg instead.
# Error reports by email are for ci.una.io; a preview would mail on every request.
ENV UNA_FFMPEG_PATH=/usr/bin/ffmpeg \
    UNA_DEBUG_EMAIL_REPORT=0

COPY --chown=www-data:www-data . /var/www/html

# plugins/ffmpeg/ffmpeg.exe stays: the installer's permission check requires it to be
# executable, although UNA_FFMPEG_PATH means it never runs.
RUN mv /var/www/html/entrypoint.sh /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p /usr/local/lib/una-railway \
    && mv /var/www/html/configure.php /var/www/html/seed.php /var/www/html/languages.php /var/www/html/modules.php /var/www/html/reset.php /usr/local/lib/una-railway/ \
    && rm -f /var/www/html/Dockerfile /var/www/html/railway.toml \
    && mkdir -p /var/www/html/cache /var/www/html/cache_public /var/www/html/logs /var/www/html/tmp /var/www/html/storage \
    && chown -R www-data:www-data \
        /var/www/html/inc \
        /var/www/html/cache \
        /var/www/html/cache_public \
        /var/www/html/logs \
        /var/www/html/tmp \
        /var/www/html/storage \
    && if [ -f /var/www/html/plugins/ffmpeg/ffmpeg.exe ]; then chmod 0755 /var/www/html/plugins/ffmpeg/ffmpeg.exe; fi

WORKDIR /var/www/html
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
