#!/usr/bin/env sh
# Sets up the demo site at https://ohdear-typo3.test: TYPO3 with the Scheduler, this extension from the working
# copy, a site with TypoScript, and a "Partners" page whose text holds a broken link. Safe to run again.
#
#   TYPO3          major version, 13 or 14 (default 13); start the matching container first
#   OHDEAR_SECRET  health check secret (default: typo3-demo-secret)
set -e
cd "$(dirname "$0")/.."

version=${TYPO3:-13}
secret=${OHDEAR_SECRET:-typo3-demo-secret}
database=typo3_$version

echo "== TYPO3 $version at https://ohdear-typo3.test"

tries=0
until docker compose exec -T db mysqladmin ping -proot --silent >/dev/null 2>&1; do
  tries=$((tries + 1))
  if [ "$tries" -gt 60 ]; then
    echo "MySQL did not start; check: docker compose logs db" >&2
    exit 1
  fi
  sleep 1
done

docker compose exec -T db mysql -uroot -proot -e "CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci" 2>/dev/null

docker compose exec -T -e VERSION="$version" -e DATABASE="$database" typo3 sh -c '
  set -e
  cd /var/www/html
  if [ ! -f composer.json ]; then
    rm -rf /tmp/typo3
    php -d default_socket_timeout=3600 /usr/local/bin/composer create-project --no-interaction --no-progress --prefer-dist "typo3/cms-base-distribution:^$VERSION" /tmp/typo3
    cp -a /tmp/typo3/. . && rm -rf /tmp/typo3
  fi
  php -d default_socket_timeout=3600 /usr/local/bin/composer config --no-interaction repositories.ohdear "{\"type\": \"path\", \"url\": \"/ext/ohdear\", \"options\": {\"symlink\": true}}"
  php -d default_socket_timeout=3600 /usr/local/bin/composer config --no-interaction minimum-stability dev
  php -d default_socket_timeout=3600 /usr/local/bin/composer config --no-interaction prefer-stable true
  php -d default_socket_timeout=3600 /usr/local/bin/composer require --no-interaction --no-progress --prefer-dist "typo3/cms-scheduler:^$VERSION" "ohdearapp/typo3-ohdear:@dev"

  if ! grep -q "'dbname'" config/system/settings.php 2>/dev/null; then
    vendor/bin/typo3 setup --no-interaction --force \
      --driver=mysqli --host=db --port=3306 --dbname="$DATABASE" --username=root --password=root \
      --admin-username=admin --admin-user-password="Admin-password-123!" --admin-email=admin@example.com \
      --project-name="Oh Dear TYPO3 demo" --create-site="https://ohdear-typo3.test/" --server-type=apache
  fi

  cat > config/system/additional.php <<PHP
<?php
\$GLOBALS["TYPO3_CONF_VARS"]["SYS"]["trustedHostsPattern"] = "ohdear-typo3\\\\.test|localhost";
\$GLOBALS["TYPO3_CONF_VARS"]["SYS"]["reverseProxyIP"] = "*";
\$GLOBALS["TYPO3_CONF_VARS"]["SYS"]["reverseProxySSL"] = "*";
\$GLOBALS["TYPO3_CONF_VARS"]["SYS"]["reverseProxyHeaderMultiValue"] = "first";
PHP

  vendor/bin/typo3 extension:setup --no-interaction
  chown -R www-data:www-data var public/fileadmin public/typo3temp config 2>/dev/null || true
'

docker compose exec -T db mysql -uroot -proot "$database" <<SQL
INSERT INTO sys_template (pid, title, root, clear, tstamp, crdate, include_static_file, config)
SELECT 1, 'Demo', 1, 3, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 'EXT:fluid_styled_content/Configuration/TypoScript/',
  'page = PAGE\npage.10 < styles.content.get\npage.20 = TEXT\npage.20.value = <p><a href="/partners">Our partners</a></p>'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM sys_template WHERE pid = 1 AND deleted = 0);

INSERT INTO pages (pid, title, slug, doktype, tstamp, crdate, perms_userid, perms_groupid, perms_user, perms_group, perms_everybody)
SELECT 1, 'Partners', '/partners', 1, UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 1, 0, 31, 27, 0
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM pages WHERE slug = '/partners' AND deleted = 0);

INSERT INTO tt_content (pid, CType, colPos, header, bodytext, tstamp, crdate)
SELECT uid, 'text', 0, 'Our partners',
  '<p>Read about <a href="/this-page-does-not-exist">our old partner programme</a>, or visit <a href="https://example.com/">Example</a>.</p>',
  UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
FROM pages WHERE slug = '/partners' AND deleted = 0
  AND NOT EXISTS (SELECT 1 FROM tt_content WHERE header = 'Our partners' AND deleted = 0);

INSERT INTO tt_content (pid, CType, colPos, header, bodytext, tstamp, crdate)
SELECT 1, 'text', 0, 'Welcome',
  '<p>This TYPO3 site is monitored by Oh Dear. See <a href="/old-contact-page">how to reach us</a>.</p>',
  UNIX_TIMESTAMP(), UNIX_TIMESTAMP()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM tt_content WHERE header = 'Welcome' AND pid = 1 AND deleted = 0);

INSERT INTO tx_ohdear_option (name, value)
VALUES ('ohdear_health_check_secret', '"$secret"'), ('ohdear_legacy_secret_checked', 'true')
ON DUPLICATE KEY UPDATE name = name;
SQL

docker compose exec -T -w /var/www/html typo3 vendor/bin/typo3 cache:flush >/dev/null

echo "Done. Log in at https://ohdear-typo3.test/typo3 as admin / Admin-password-123!"
echo "The health endpoint is https://ohdear-typo3.test/oh-dear-health-check-results with the secret $secret."
