# Build image for release packages: PHP 8.3 (the minimum UNA supports), Composer, Node 24, yarn and Phing,
# the same tools the CI job "package" uses, and a compiler for Messenger's native npm dependencies.
# See scripts/release/build.sh.
#
# Images are pinned by digest and Phing by checksum, so a package built again from the same commit gets the
# same tools. To update one, take the tag's digest from the registry (`docker buildx imagetools inspect <tag>`,
# the "Digest" line) and note the version it has in the comment.
FROM node:24-slim@sha256:f3690d9da7fcdea20facb2f14f08cbd0f6e442164d8b4bae44f11e850597b48f AS node
# Composer 2.11.3
FROM composer:2@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 AS composer

# PHP 8.3.37; Node 24.23.0 above
FROM php:8.3-cli@sha256:a59cecda6bd7ba9b117d3f1047963fdd6e04f8a87012401831ef3caf44324f9a

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip zip patch curl ca-certificates libicu-dev libzip-dev \
        python3 make g++ \
    && docker-php-ext-install -j"$(nproc)" intl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
COPY --from=node /opt /opt
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && for bin in /opt/yarn-*/bin/yarn /opt/yarn-*/bin/yarnpkg; do ln -s "$bin" /usr/local/bin/; done

# The checksum is the one Phing publishes next to the release (phing-3.1.0.phar.sha256).
RUN curl -fsSL -o /usr/local/bin/phing https://github.com/phingofficial/phing/releases/download/3.1.0/phing-3.1.0.phar \
    && echo "cbc1bf07c2dd04067200d63ce9705a59a37e0c8720d9210e774cb30069f75900  /usr/local/bin/phing" | sha256sum -c - \
    && chmod 0755 /usr/local/bin/phing

ENV COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_CACHE_DIR=/cache/composer YARN_CACHE_FOLDER=/cache/yarn
WORKDIR /src
