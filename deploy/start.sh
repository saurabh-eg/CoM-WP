#!/bin/sh
# Railway start-up: wait for MySQL, import the site on first boot, then serve.
set -u
cd /var/www/html
wp() { php -d memory_limit=512M /usr/local/bin/wp --allow-root --path=/var/www/html "$@"; }

for i in $(seq 1 60); do
	php /opt/com/import.php; code=$?
	[ "$code" -ne 1 ] && break
	echo "Waiting for MySQL ($i)..."; sleep 3
done
[ "$code" -ne 0 ] && [ "$code" -ne 2 ] && exit 1

# site.sql carries the Railway host name over http; switch the scheme to https (plain and JSON-escaped)
# until it has stuck, so a boot that failed half-way is repaired by the next one.
if [ "$(wp option get siteurl)" = "http://${RAILWAY_PUBLIC_DOMAIN}" ]; then
	wp search-replace "http:\/\/${RAILWAY_PUBLIC_DOMAIN}" "https:\/\/${RAILWAY_PUBLIC_DOMAIN}" --all-tables-with-prefix --quiet || exit 1
	wp search-replace "http://${RAILWAY_PUBLIC_DOMAIN}" "https://${RAILWAY_PUBLIC_DOMAIN}" --all-tables-with-prefix --quiet || exit 1
	wp option update blog_public 0 --quiet   # a short-lived demo copy stays out of search results
fi

# The database is a copy of the local site, so the admin password comes from a Railway variable.
if [ -n "${COM_ADMIN_PASSWORD:-}" ] && ! wp user check-password 1 "$COM_ADMIN_PASSWORD" 2>/dev/null; then
	wp user update 1 --user_pass="$COM_ADMIN_PASSWORD" --skip-email --quiet
fi

# The page cache's config holds absolute paths, so it's rebuilt for this server on every boot.
wp eval 'wp_cache_verify_config_file(); wp_cache_create_advanced_cache();' || true
wp eval-file /opt/com/step8-performance.php || true
wp elementor flush-css || true
chown -R www-data:www-data wp-content .htaccess

exec docker-entrypoint.sh apache2-foreground
