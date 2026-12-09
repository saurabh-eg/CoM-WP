# Concept of Mathematics on Railway: WordPress from the official image, third-party plugins at the
# exact versions used locally, and our own theme, plugin, uploads and database from stage.sh.
FROM wordpress:7.2-php8.4-apache

# Compression and browser caching (.htaccess rules from step 8) need these Apache modules; WP-CLI
# runs the first-boot import; unzip installs the plugins below. PHP gets 256 MB (Elementor +
# WooCommerce outgrow the default 128 MB) and Apache at most 20 workers, to fit a small container.
RUN a2enmod expires headers deflate \
 && echo 'memory_limit = 256M' > /usr/local/etc/php/conf.d/com.ini \
 && printf '<IfModule mpm_prefork_module>\n\tMaxRequestWorkers 20\n</IfModule>\n' > /etc/apache2/conf-available/com.conf \
 && a2enconf com \
 && apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/* \
 && curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
 && chmod +x /usr/local/bin/wp

# Install the files at build time (instead of the entrypoint copying them at start-up) and use the
# image's env-driven wp-config: database, salts and extra config come from Railway variables.
RUN cp -a /usr/src/wordpress/. /var/www/html/ \
 && cp /usr/src/wordpress/wp-config-docker.php /var/www/html/wp-config.php \
 && cd /var/www/html/wp-content \
 && for p in elementor.4.4.3 woocommerce.11.3.1 seo-by-rank-math.1.0.284 wp-super-cache.3.1.6; do \
      curl -fsSL -o /tmp/p.zip "https://downloads.wordpress.org/plugin/$p.zip" && unzip -q /tmp/p.zip -d plugins; done \
 && curl -fsSL -o /tmp/t.zip https://downloads.wordpress.org/theme/hello-elementor.3.5.2.zip && unzip -q /tmp/t.zip -d themes \
 && rm /tmp/*.zip

COPY wp-content/ /var/www/html/wp-content/
COPY .htaccess /var/www/html/.htaccess
COPY site.sql import.php start.sh setup/ /opt/com/
RUN chown -R www-data:www-data /var/www/html && chmod +x /opt/com/start.sh

ENTRYPOINT ["/opt/com/start.sh"]
