# Local development only. Based on the official PHP image (target version per README).
FROM php:7.3-apache
# Debian bullseye has moved to the archive.
RUN printf 'deb http://archive.debian.org/debian bullseye main\ndeb http://archive.debian.org/debian-security bullseye-security main\n' > /etc/apt/sources.list \
	&& apt-get update \
	&& apt-get install -y --no-install-recommends libpng-dev libjpeg-dev libfreetype6-dev libwebp-dev \
	&& docker-php-ext-configure gd --with-jpeg-dir=/usr --with-png-dir=/usr --with-freetype-dir=/usr --with-webp-dir=/usr \
	&& docker-php-ext-install gd pdo_mysql mysqli \
	&& rm -rf /var/lib/apt/lists/*
