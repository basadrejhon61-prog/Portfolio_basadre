FROM wordpress:latest
COPY . /var/www/html/wp-content/themes/Portfolio_basadre/
RUN chown -R www-data:www-data /var/www/html/wp-content/themes/Portfolio_basadre
