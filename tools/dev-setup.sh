#!/usr/bin/env bash
# Local dev environment: PHP 7.3 + Apache and MariaDB in Docker (official images).
#
#   tools/dev-setup.sh          start containers, install game on first run
#   tools/dev-setup.sh reset    drop DB volume and config, then reinstall
#   tools/dev-setup.sh seed     give the admin planet building levels (planetview testing)
#   tools/dev-setup.sh stop     stop containers
#
# Unit tests: (cd tests && composer install) && tests/vendor/bin/phpunit
#   on target PHP: docker exec -w /var/www/html steemnova-dev-web php tests/vendor/bin/phpunit
#
# Game: http://127.0.0.1:8000   Login: admin / admin
set -euo pipefail

cd "$(dirname "$0")/.."

BASE="http://127.0.0.1:8000"
COMPOSE="docker compose -f docker-compose.dev.yml"

case "${1:-}" in
	stop)
		$COMPOSE stop
		exit 0
		;;
	seed)
		# Give the admin's home planet a spread of building levels across all tiers.
		$COMPOSE exec -T db mariadb -usteemnova -psteemnova steemnova -e "
			UPDATE uni1_planets SET metal_mine = 22, crystal_mine = 16, deuterium_sintetizer = 11,
				solar_plant = 20, fusion_plant = 6, robot_factory = 10, nano_factory = 2, hangar = 8,
				metal_store = 5, crystal_store = 4, deuterium_store = 1, laboratory = 12, silo = 3
			WHERE id = 1;"
		rm -f cache/cache.planetviewAssets.php
		echo "Seeded planet 1."
		exit 0
		;;
	reset)
		$COMPOSE down -v
		rm -f includes/config.php includes/ENABLE_INSTALL_TOOL cache/cache.*.php
		git checkout -- includes/FIRST_INSTALL 2>/dev/null || true
		;;
esac

mkdir -p cache/sessions
echo "Starting containers..."
$COMPOSE up -d --build --wait

if [[ ! -s includes/config.php ]]; then
	echo "Installing game..."
	JAR="$(mktemp)"
	trap 'rm -f "$JAR"' EXIT
	req() { curl -sf -c "$JAR" -b "$JAR" -o /dev/null "$@"; }
	# Visiting the installer turns FIRST_INSTALL into ENABLE_INSTALL_TOOL.
	req "$BASE/install/index.php"
	req "$BASE/install/index.php?mode=install&step=4" \
		--data-urlencode "host=db" --data-urlencode "port=3306" \
		--data-urlencode "user=steemnova" --data-urlencode "passwort=steemnova" \
		--data-urlencode "dbname=steemnova" --data-urlencode "prefix=uni1_"
	req "$BASE/install/index.php?mode=install&step=6"
	req "$BASE/install/index.php?mode=install&step=8" \
		--data-urlencode "username=admin" --data-urlencode "password=admin" \
		--data-urlencode "email=admin@localhost.test"
	rm -f includes/ENABLE_INSTALL_TOOL
	# The installer deletes this tracked file; restore it so the work tree stays clean.
	git checkout -- includes/FIRST_INSTALL 2>/dev/null || true

	if [[ ! -s includes/config.php ]]; then
		echo "Install failed, see: $COMPOSE logs web" >&2
		exit 1
	fi
fi

echo "Ready: $BASE  (login admin / admin)"
