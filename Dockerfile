FROM wordpress:latest
RUN printf "output_buffering=On\ndisplay_errors=Off\n" > /usr/local/etc/php/conf.d/zz-fix.ini
COPY . /var/www/html/wp-content/themes/Portfolio_basadre/
RUN chown -R www-data:www-data /var/www/html/wp-content/themes/Portfolio_basadre