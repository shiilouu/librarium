# Runs our PHP site on Vercel (based on Vercel's "Deploy PHP on Vercel with Docker" guide)
FROM dunglas/frankenphp:1-php8.4-alpine
RUN install-php-extensions pdo_pgsql
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY Caddyfile /etc/caddy/Caddyfile
COPY . /app/public
ENV PORT=80
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
