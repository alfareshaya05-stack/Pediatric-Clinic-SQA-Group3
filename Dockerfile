# Keep the PHP 8.4 + Apache contract. Install signed runtime packages only.
FROM alpine:3.25
RUN apk --no-cache upgrade \
 && apk add --no-cache apache2 ca-certificates tzdata \
      php84 php84-apache2 php84-curl php84-fileinfo php84-mbstring \
      php84-openssl php84-pdo_mysql php84-session php84-ctype php84-iconv \
 && (command -v php || ln -s /usr/bin/php84 /usr/local/bin/php) \
 && adduser -D -H -u 33 -G apache clinic \
 && mkdir -p /run/clinic /var/www/html/pediatric-clinic/assets/uploads \
 && chown clinic:apache /run/clinic /var/www/html/pediatric-clinic/assets/uploads \
 && printf '%s\n' 'expose_php=Off' 'display_errors=Off' 'log_errors=On' \
      'session.cookie_httponly=1' 'session.cookie_samesite=Lax' \
      'session.use_strict_mode=1' 'session.save_path=/run/clinic' \
      'upload_max_filesize=10M' 'post_max_size=12M' \
      > /etc/php84/conf.d/99-clinic.ini
COPY docker/clinic.conf /etc/apache2/clinic.conf
WORKDIR /var/www/html/pediatric-clinic
COPY .htaccess index.php 404.php ./
COPY admin/ admin/
COPY api/ api/
COPY assets/ assets/
COPY auth/ auth/
COPY doctor/ doctor/
COPY includes/ includes/
COPY parent/ parent/
USER clinic
RUN /usr/sbin/httpd -t -f /etc/apache2/clinic.conf \
 && php -r 'foreach (["pdo_mysql","mbstring","curl","openssl","session","fileinfo"] as $ext) if (!extension_loaded($ext)) exit(1);'
EXPOSE 8080
CMD ["/usr/sbin/httpd", "-f", "/etc/apache2/clinic.conf", "-D", "FOREGROUND"]
