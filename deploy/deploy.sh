#!/usr/bin/env bash
# Deploys one image tag on the server. Run as root from the stack folder:
#   cd /srv/setelcourt/staging && bash deploy.sh <TAG>
# CI runs it through SSM after pushing <TAG> and <TAG>-web to ECR.
#
# Order matters:
#   1. pull the new images        (nothing running changes yet)
#   2. run migrations             (a failure here leaves the old version running)
#   3. swap containers
#   4. health check /up           (a failure here rolls back to the previous tag)
set -euo pipefail

NEW_TAG="${1:?usage: deploy.sh <image-tag>}"
cd "$(dirname "$0")"
export PATH="$PATH:/snap/bin"   # the AWS CLI is a snap; SSM's PATH may not include it

[ -f .env ] || { echo "ERROR: no .env in $(pwd)" >&2; exit 1; }
env_get() { grep -m1 "^$1=" .env | cut -d= -f2- || true; }
set_tag() { sed -i.bak "s/^IMAGE_TAG=.*/IMAGE_TAG=$1/" .env && rm -f .env.bak; }

OLD_TAG="$(env_get IMAGE_TAG)"
APP_IMAGE="$(env_get APP_IMAGE)"
REGISTRY="${APP_IMAGE%%/*}"
REGION="$(env_get AWS_DEFAULT_REGION)"
SECRET="$(env_get ORIGIN_VERIFY_SECRET)"
PORT="$(env_get HTTP_PORT)"

echo "==> Deploying $NEW_TAG (currently $OLD_TAG)"

echo "==> Logging in to ECR"
aws ecr get-login-password --region "${REGION:-ap-southeast-2}" \
  | docker login --username AWS --password-stdin "$REGISTRY"

set_tag "$NEW_TAG"

echo "==> Pulling images"
if ! docker compose pull app web; then
  set_tag "$OLD_TAG"; echo "ERROR: pull failed; nothing changed" >&2; exit 1
fi

echo "==> Running migrations"
if ! docker compose run --rm app php artisan migrate --force; then
  set_tag "$OLD_TAG"; echo "ERROR: migrations failed; old version still running" >&2; exit 1
fi

echo "==> Starting new containers"
docker compose up -d --remove-orphans

echo "==> Health check"
healthy=false
for _ in $(seq 1 20); do
  if curl -fsS -o /dev/null -H "X-Origin-Verify: $SECRET" "http://127.0.0.1:${PORT:-80}/up"; then
    healthy=true; break
  fi
  sleep 3
done

if [ "$healthy" != true ]; then
  echo "ERROR: /up did not return 200 within 60s" >&2
  docker compose logs --tail=40 app web >&2 || true
  if [ -n "$OLD_TAG" ] && [ "$OLD_TAG" != "$NEW_TAG" ]; then
    echo "==> Rolling back to $OLD_TAG (migrations are NOT rolled back)" >&2
    set_tag "$OLD_TAG"
    docker compose up -d --remove-orphans
  fi
  exit 1
fi

docker compose exec -T app php artisan queue:restart || true
# -a: also drop old tagged releases. A manual rollback just pulls the old tag from ECR again.
docker image prune -af >/dev/null || true
echo "==> Deployed $NEW_TAG"
