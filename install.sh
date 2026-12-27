#!/usr/bin/env bash
# MALOY VCommerce local deployment — Maloy Roy Orko / Web Security Insights
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")"
umask 077
action="${1:-install}"
[[ $# -le 1 ]] || { echo "Usage: bash install.sh [install|configure|start|stop|status|update]" >&2; exit 2; }
case "$action" in install|configure|start|stop|status|update) ;; *) echo "Unknown action." >&2; exit 2;; esac
configure() {
  if [[ -e .env || -L .env ]]; then
    [[ -f .env && ! -L .env ]] || { echo "Refusing non-regular .env." >&2; exit 1; }
    chmod 600 .env
    echo "Existing configuration preserved."
    return
  fi
  command -v openssl >/dev/null || { echo "Install OpenSSL first." >&2; exit 1; }
  local appkey dbpassword rootpassword worker
  appkey=$(openssl rand -hex 32)
  dbpassword=$(openssl rand -hex 32)
  rootpassword=$(openssl rand -hex 32)
  worker=$(openssl rand -hex 32)
  # Exclusive creation; never overwrite an existing configuration.
  (set -o noclobber; printf '%s\n' 'APP_NAME="MALOY VCommerce"' 'APP_ENV=local' 'APP_DEBUG=false' 'APP_URL=http://127.0.0.1:8080' "APP_KEY=$appkey" 'APP_TIMEZONE=UTC' 'LOG_LEVEL=info' 'DB_CONNECTION=mysql' 'DB_HOST=mysql' 'DB_PORT=3306' 'DB_DATABASE=maloy_vcommerce' 'DB_USERNAME=maloy_vcommerce' "DB_PASSWORD=$dbpassword" "MYSQL_ROOT_PASSWORD=$rootpassword" 'CHECKOUT_TEST_PAYMENTS=false' 'OIDC_ENABLED=false' 'OIDC_ISSUER=http://127.0.0.1:8080' 'DOCUMENT_RENDERER=local' "DOCUMENT_SERVICE_TOKEN=$worker" > .env)
  echo "Created private local configuration."
}
if [[ "$action" == configure ]]; then configure; exit 0; fi
command -v docker >/dev/null || { echo "Install Docker Engine and Compose v2 first." >&2; exit 1; }
docker compose version >/dev/null
docker info >/dev/null
if [[ "$action" == install ]]; then configure; fi
[[ -f .env && ! -L .env ]] || { echo "Run install first." >&2; exit 1; }
compose=(docker compose --env-file .env -f docker-compose.yml --project-directory "$PWD" -p maloy-vcommerce)
case "$action" in
  install|update|start)
    command -v curl >/dev/null || { echo "Install curl first." >&2; exit 1; }
    "${compose[@]}" config --quiet
    if [[ "$action" == start ]]; then "${compose[@]}" up -d --wait --wait-timeout 120 mysql app nginx
    else "${compose[@]}" up -d --build --wait --wait-timeout 120 mysql app nginx; fi
    "${compose[@]}" exec -T app php bin/migrate.php
    "${compose[@]}" exec -T app php bin/seed-roles.php
    if [[ "$action" == install ]]; then "${compose[@]}" exec -T app php bin/seed-catalogue.php; fi
    for attempt in $(seq 1 20); do
      if curl --noproxy '*' --fail --silent --max-time 3 http://127.0.0.1:8080/health/ready >/dev/null; then echo "Ready: http://127.0.0.1:8080/"; exit 0; fi
      sleep 1
    done
    echo "Readiness check failed; inspect docker compose logs locally." >&2; exit 1;;
  stop) "${compose[@]}" --profile checkout-worker --profile document-service stop;;
  status) "${compose[@]}" --profile checkout-worker --profile document-service ps;;
esac
