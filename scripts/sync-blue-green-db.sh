#!/usr/bin/env bash

set -euo pipefail

BASE_DIR="${DEPLOY_BASE_DIR:-/opt/app}"
ACTIVE="${1:?active color is required}"
TARGET="${2:?target color is required}"
APP_SLUG="${3:?app slug is required}"
ENV_FILE="${4:?env file is required}"
BASE_COMPOSE_FILE="docker-compose.deploy.yml"
BACKUP_DIR="$BASE_DIR/backups"
RECOVERY_MARKER="$BASE_DIR/.movie-tier-list-recovered"

if [[ "$ACTIVE" != "blue" && "$ACTIVE" != "green" ]]; then
  echo "Database sync skipped: no active blue/green stack yet."
  exit 0
fi

if docker compose version >/dev/null 2>&1; then
  COMPOSE_BIN=(docker compose)
elif command -v docker-compose >/dev/null 2>&1; then
  COMPOSE_BIN=(docker-compose)
else
  echo "ERROR: Neither docker compose nor docker-compose is available." >&2
  exit 1
fi

ACTIVE_DIR="$BASE_DIR/$ACTIVE"
TARGET_DIR="$BASE_DIR/$TARGET"

if [[ ! -f "$ACTIVE_DIR/$BASE_COMPOSE_FILE" || ! -f "$TARGET_DIR/$BASE_COMPOSE_FILE" ]]; then
  echo "Database sync skipped: both color checkouts are not available yet."
  exit 0
fi

read_env() {
  local key="$1"
  grep -E "^${key}=" "$ENV_FILE" | tail -n1 | cut -d'=' -f2- || true
}

DB_NAME="$(read_env DB_DATABASE)"
DB_USER="$(read_env DB_USERNAME)"

if [[ -z "$DB_NAME" || -z "$DB_USER" || ! "$DB_NAME" =~ ^[a-zA-Z0-9_]+$ || ! "$DB_USER" =~ ^[a-zA-Z0-9_]+$ ]]; then
  echo "ERROR: DB_DATABASE and DB_USERNAME must be safe, non-empty identifiers." >&2
  exit 1
fi

active_compose() {
  COMPOSE_PROJECT_NAME="app_${APP_SLUG}_${ACTIVE}" "${COMPOSE_BIN[@]}" \
    -f "$ACTIVE_DIR/$BASE_COMPOSE_FILE" \
    -f "$ACTIVE_DIR/docker-compose.$ACTIVE.yml" "$@"
}

target_compose() {
  COMPOSE_PROJECT_NAME="app_${APP_SLUG}_${TARGET}" "${COMPOSE_BIN[@]}" \
    -f "$TARGET_DIR/$BASE_COMPOSE_FILE" \
    -f "$TARGET_DIR/docker-compose.$TARGET.yml" "$@"
}

if ! active_compose ps --status running db --quiet | grep -q .; then
  echo "ERROR: active database container is not running; refusing to deploy with an unsynchronised database." >&2
  exit 1
fi

echo "Starting target database for blue/green data synchronisation ..."
target_compose up -d db

for _ in $(seq 1 30); do
  if target_compose exec -T db pg_isready -U "$DB_USER" -d "$DB_NAME" >/dev/null 2>&1; then
    break
  fi
  sleep 1
done

if ! target_compose exec -T db pg_isready -U "$DB_USER" -d "$DB_NAME" >/dev/null 2>&1; then
  echo "ERROR: target database did not become ready." >&2
  exit 1
fi

LEGACY_MOVIE_HEX=""
LEGACY_MOVIE_COUNT=0
ACTIVE_MOVIE_COUNT=0

if [[ ! -f "$RECOVERY_MARKER" ]]; then
  LEGACY_MOVIE_HEX="$(target_compose exec -T db psql -U "$DB_USER" -d "$DB_NAME" -Atqc \
    "SELECT encode(convert_to(payload::text, 'UTF8'), 'hex') FROM movie_tier_lists WHERE slug = 'movies' LIMIT 1" 2>/dev/null || true)"
  LEGACY_MOVIE_COUNT="$(target_compose exec -T db psql -U "$DB_USER" -d "$DB_NAME" -Atqc \
    "SELECT COALESCE(json_array_length(payload->'movies'), 0) FROM movie_tier_lists WHERE slug = 'movies' LIMIT 1" 2>/dev/null || echo 0)"
  ACTIVE_MOVIE_COUNT="$(active_compose exec -T db psql -U "$DB_USER" -d "$DB_NAME" -Atqc \
    "SELECT COALESCE(json_array_length(payload->'movies'), 0) FROM movie_tier_lists WHERE slug = 'movies' LIMIT 1" 2>/dev/null || echo 0)"
fi

mkdir -p "$BACKUP_DIR"
BACKUP_FILE="$BACKUP_DIR/${DB_NAME}_predeploy_$(date +%F_%H%M%S).sql.gz"
TARGET_BACKUP_FILE="$BACKUP_DIR/${DB_NAME}_${TARGET}_legacy_$(date +%F_%H%M%S).sql.gz"
echo "Backing up active database to $BACKUP_FILE ..."
active_compose exec -T db pg_dump \
  --no-owner --no-privileges -U "$DB_USER" "$DB_NAME" | gzip > "$BACKUP_FILE"
echo "Backing up legacy target database to $TARGET_BACKUP_FILE ..."
target_compose exec -T db pg_dump \
  --no-owner --no-privileges -U "$DB_USER" "$DB_NAME" | gzip > "$TARGET_BACKUP_FILE"

echo "Replacing target database with the active database snapshot ..."
# Prevent inactive app workers and pgAdmin from reconnecting while the target
# database is dropped and restored. The active color continues serving traffic.
target_compose stop app queue pgadmin
target_compose exec -T db psql -U "$DB_USER" -d postgres -v ON_ERROR_STOP=1 \
  -c "SELECT pg_terminate_backend(pid) FROM pg_stat_activity WHERE datname = '$DB_NAME' AND pid <> pg_backend_pid();" \
  -c "DROP DATABASE IF EXISTS \"$DB_NAME\";" \
  -c "CREATE DATABASE \"$DB_NAME\" OWNER \"$DB_USER\";"

gunzip -c "$BACKUP_FILE" | target_compose exec -T db \
  psql -U "$DB_USER" -d "$DB_NAME" -v ON_ERROR_STOP=1

# One-time recovery for the Movie Tier List that lived only in the other color.
# Current rows win by id; only missing legacy tiers/movies are appended.
if [[ ! -f "$RECOVERY_MARKER" ]]; then
  if [[ "$LEGACY_MOVIE_COUNT" =~ ^[0-9]+$ && "$ACTIVE_MOVIE_COUNT" =~ ^[0-9]+$ ]] \
    && (( LEGACY_MOVIE_COUNT > ACTIVE_MOVIE_COUNT )) && [[ -n "$LEGACY_MOVIE_HEX" ]]; then
    echo "Recovering missing Movie Tier List entries from the previous color ($LEGACY_MOVIE_COUNT vs $ACTIVE_MOVIE_COUNT) ..."
    target_compose exec -T db psql -U "$DB_USER" -d "$DB_NAME" -v ON_ERROR_STOP=1 <<SQL
WITH legacy AS (
    SELECT convert_from(decode('$LEGACY_MOVIE_HEX', 'hex'), 'UTF8')::jsonb AS payload
), current_row AS (
    SELECT id, payload::jsonb AS payload FROM movie_tier_lists WHERE slug = 'movies'
), merged AS (
    SELECT
        current_row.id,
        jsonb_set(
            jsonb_set(
                current_row.payload,
                '{tiers}',
                COALESCE(current_row.payload->'tiers', '[]'::jsonb) || COALESCE((
                    SELECT jsonb_agg(item)
                    FROM jsonb_array_elements(legacy.payload->'tiers') item
                    WHERE NOT EXISTS (
                        SELECT 1 FROM jsonb_array_elements(current_row.payload->'tiers') current_item
                        WHERE current_item->>'id' = item->>'id'
                    )
                ), '[]'::jsonb)
            ),
            '{movies}',
            COALESCE(current_row.payload->'movies', '[]'::jsonb) || COALESCE((
                SELECT jsonb_agg(item)
                FROM jsonb_array_elements(legacy.payload->'movies') item
                WHERE NOT EXISTS (
                    SELECT 1 FROM jsonb_array_elements(current_row.payload->'movies') current_item
                    WHERE current_item->>'id' = item->>'id'
                )
            ), '[]'::jsonb)
        ) AS payload
    FROM current_row CROSS JOIN legacy
)
UPDATE movie_tier_lists
SET payload = merged.payload::json,
    revision = movie_tier_lists.revision + 1,
    updated_at = NOW()
FROM merged
WHERE movie_tier_lists.id = merged.id;
SQL
  else
    echo "One-time Movie Tier List recovery not needed."
  fi
  touch "$RECOVERY_MARKER"
fi

# The nginx container resolves the `app` hostname when it starts. Stopping and
# starting the app container may assign it a different address, so nginx must
# be restarted as well or it can keep proxying to the stale address and return
# 502 responses after the traffic switch.
target_compose start app queue pgadmin
target_compose restart nginx
echo "Blue/green database synchronisation complete."
