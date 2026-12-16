# Yalnızca yerel geliştirme (docker-compose.yml). Canlı ortam cPanel'dir; bu imaj oraya taşınmaz.
FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers expires deflate \
 && apt-get update && apt-get install -y --no-install-recommends default-mysql-client && rm -rf /var/lib/apt/lists/* \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && echo "PassEnv APP_ENV APP_SALT SITE_URL DEV_ORIGIN DB_HOST DB_NAME DB_USER DB_PASS PUBLIC_DIR TBH_APP_DIR LEAD_NOTIFY_TO MAIL_TRANSPORT EXPORT_TOKEN SETUP_KEY INDEXNOW_KEY APP_KEY GOOGLE_OAUTH_CLIENT_ID GOOGLE_OAUTH_CLIENT_SECRET ARI_MAX_AGE_HOURS" > /etc/apache2/conf-enabled/tbh-env.conf
