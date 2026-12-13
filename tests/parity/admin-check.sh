#!/bin/bash
# Logs in and fetches OpenBuilder admin pages. Usage: admin-check.sh <outdir>
out=$1; mkdir -p $out; jar=/tmp/ob-cookies.txt; rm -f $jar
curl -s -c $jar -b "wordpress_test_cookie=WP+Cookie+check" -o /dev/null --data-urlencode "log=${OB_ADMIN_USER:-admin}" --data-urlencode "pwd=${OB_ADMIN_PASS:-admin}" -d "testcookie=1&redirect_to=/wp-admin/" ${OB_SITE_URL:-http://localhost:${WPPORT:-8080}}/wp-login.php
for p in openbuilder openbuilder-theme-builder openbuilder-migration openbuilder-modules; do
  curl -s -b $jar -o $out/$p.html -w "$p %{http_code} %{size_download}\n" "${OB_SITE_URL:-http://localhost:${WPPORT:-8080}}/wp-admin/admin.php?page=$p"
done
curl -s -b $jar -o $out/plugins.html -w "plugins %{http_code}\n" "${OB_SITE_URL:-http://localhost:${WPPORT:-8080}}/wp-admin/plugins.php"
