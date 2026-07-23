#!/usr/bin/env bash
set -euo pipefail

repo_root="$(cd "$(dirname "$0")/.." && pwd)"
release_root="$repo_root/build/release"
artifact="$release_root/marlova"

cd "$repo_root"
npm ci
npm run typecheck
npm run lint
npm test
npm run build

cd "$repo_root/apps/api"
composer install --prefer-dist --no-interaction
php artisan test

mkdir -p "$artifact"
rsync -a --delete \
  --exclude='.env' \
  --exclude='vendor' \
  --exclude='database/database.sqlite' \
  --exclude='storage/logs/*' \
  --exclude='storage/framework/cache/*' \
  --exclude='storage/framework/sessions/*' \
  --exclude='storage/framework/views/*' \
  "$repo_root/apps/api/" "$artifact/"
rsync -a --delete "$repo_root/contracts/" "$artifact/contracts/"
rsync -a --delete "$repo_root/prompts/" "$artifact/prompts/"
rsync -a "$repo_root/apps/web/dist/" "$artifact/public/"

test -r "$artifact/contracts/meal-analysis.schema.json"
test -r "$artifact/prompts/meal-analysis-v1.md"
test -r "$artifact/prompts/meal-refinement-v1.md"

cd "$artifact"
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

printf '%s\n' "Release artifact ready: $artifact"
