#!/bin/sh
set -eu

project="craftchronicles_family_e2e"
compose="docker compose -p ${project} -f docker-compose.yml -f docker-compose.ci.yml -f docker-compose.e2e.yml"

cleanup() {
    ${compose} down -v --remove-orphans >/dev/null 2>&1 || true
}
trap cleanup EXIT INT TERM

${compose} up -d --build app db redis

attempt=0
until ${compose} exec -T db pg_isready -U app -d app >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "${attempt}" -ge 30 ]; then
        echo "Family Chronicles test database did not become ready" >&2
        exit 1
    fi
    sleep 1
done

${compose} exec -T app php artisan migrate:fresh --force
${compose} exec -T app php artisan test
${compose} exec -T -d app php artisan serve --host=0.0.0.0 --port=8000

container_id="$(${compose} ps -q app)"
app_ip="$(docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' "${container_id}")"
base_url="http://${app_ip}:8000"

attempt=0
until curl --fail --silent --show-error "${base_url}/register" >/dev/null; do
    attempt=$((attempt + 1))
    if [ "${attempt}" -ge 30 ]; then
        echo "Family Chronicles test server did not become ready" >&2
        exit 1
    fi
    sleep 1
done

docker run --rm \
    --network "${project}_default" \
    -e FAMILY_CHRONICLES_BASE_URL="${base_url}" \
    -v "$(pwd):/work" \
    -w /work \
    mcr.microsoft.com/playwright:v1.65.1-noble \
    npm run test:e2e:family
