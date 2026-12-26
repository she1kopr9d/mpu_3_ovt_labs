FROM docker.io/library/php:8.3-fpm-alpine
RUN docker-php-ext-install mysqli && php -r 'exit(extension_loaded("mbstring") ? 0 : 1);'
RUN echo 'variables_order=EGPCS' > /usr/local/etc/php/conf.d/env.ini
