#!/bin/sh
# Eenmalig: WordPress, WooCommerce en de plugin installeren.
wp() { php -d memory_limit=1G -d sendmail_path=/bin/true /usr/local/bin/wp --path=/var/www/html "$@"; }
until [ -f /var/www/html/wp-config.php ]; do sleep 1; done
wp core is-installed 2>/dev/null && { echo "Site is al ingericht."; exit 0; }
wp core install --url=http://localhost:8090 --title="Rijschool Test" --admin_user="$WP_ADMIN_USER" --admin_password="$WP_ADMIN_PASSWORD" --admin_email=beheer@example.test --skip-email
wp language core install nl_NL --activate
wp plugin install woocommerce --activate
wp language plugin install woocommerce nl_NL
# WooCommerce breekt de eerste plugin-opdracht na activatie af.
wp plugin activate theorie-examen-training >/dev/null 2>&1
wp plugin activate theorie-examen-training
wp rewrite structure '/%postname%/'
wp eval-file /inrichten.php
wp eval-file /klant.php
wp eval-file /paginas.php
wp rewrite flush
