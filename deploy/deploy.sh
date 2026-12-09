#!/usr/bin/env bash
set -euo pipefail
cd -- "$(dirname -- "$0")/.."
if [[ $# -ne 2 || ! "$1" =~ ^https?://[a-zA-Z0-9.-]+(:[0-9]+)?$ ]]; then
  printf 'Usage: %s http[s]://hostname[:port] owner@example.org\n' "$0" >&2
  exit 2
fi
site_url=$1
owner_email=$2
umask 077
mkdir -p private
chmod 700 private
# Compose file-backed secrets retain their host permissions. Only the
# containers mount these files. The private directory is root-only.
for secret in db-password db-root-password; do
  if [[ ! -s "private/$secret" ]]; then
    openssl rand -hex 32 > "private/$secret"
  fi
  chmod 444 "private/$secret"
done

if [[ ! -r bin/wp-cli.phar ]]; then
  mkdir -p bin
  curl -fsSL https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar -o bin/wp-cli.phar.tmp
  chmod 644 bin/wp-cli.phar.tmp
  mv bin/wp-cli.phar.tmp bin/wp-cli.phar
fi
# Application paths are mounted read-only into PHP's document root.
docker compose up -d --wait
wp() {
  docker compose exec -T --user www-data wordpress php /usr/local/bin/wp-cli.phar --path=/var/www/html "$@"
}
for attempt in {1..30}; do
  if docker compose exec -T wordpress sh -c 'test -f /var/www/html/wp-config.php'; then break; fi
  sleep 2
done
if ! wp core is-installed; then
  if [[ ! -s private/wp-owner-password ]]; then
    openssl rand -hex 20 > private/wp-owner-password
  fi
  wp core install --url="$site_url" --title='ATELIER NORTH' --admin_user=atelier-owner \
     --admin_email="$owner_email" --skip-email --admin_password="$(cat private/wp-owner-password)"
fi
wp theme activate atelier-north
wp plugin activate atelier-north-core
wp option update default_comment_status closed
wp option update default_ping_status closed
wp eval 'if (!get_option("an_seed_complete")) { require WP_PLUGIN_DIR . "/atelier-north-core/seed.php"; an_seed(); }'
wp rewrite flush
printf 'WordPress ready. Owner login: atelier-owner. Initial password: private/wp-owner-password.\n'
