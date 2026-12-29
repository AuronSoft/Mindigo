#!/usr/bin/env bash
set -euo pipefail
envfile=${1:?absolute release env file}
[[ $envfile == /* ]]
compose=(docker compose --env-file "$envfile" -f docker-compose.prod.yml)
"${compose[@]}" config --quiet
for image in APP_IMAGE WEB_IMAGE; do
    grep -Eq "^${image}=.+@sha256:[0-9a-f]{64}$" "$envfile"
done
unset APP_IMAGE WEB_IMAGE
"${compose[@]}" pull
"${compose[@]}" stop queue scheduler reverb nginx
"${compose[@]}" up -d --wait --wait-timeout 180 mysql redis app
"${compose[@]}" up -d --wait --wait-timeout 360
port=$("${compose[@]}" port nginx 80)
curl -fsS --retry 5 --retry-connrefused --max-time 10 "http://$port/up"
