#!/usr/bin/env bash
# Offline snapshot of a dedicated docker-compose.prod.yml project.
set -euo pipefail
umask 077
action=${1:?backup or restore}
project=${2:?compose project}
dir=${3:?absolute archive directory}
[[ $project =~ ^[a-z0-9][a-z0-9_-]+$ && $dir == /* ]]
volumes=(mysql_data redis_data uploads_data private_storage_data)
helper() {
    docker run --rm --network none -v "$project"_"$1:/data:$2" redis:7.4-alpine "${@:3}"
}
case $action in
backup)
    for v in "${volumes[@]}"; do
        docker volume inspect "${project}_$v" >/dev/null
        [[ -z $(docker ps -q --filter "volume=${project}_$v") ]] || { echo "Stop writers first"; exit 1; }
    done
    mkdir "$dir"
    cd "$dir"
    for v in "${volumes[@]}"; do
        helper "$v" ro tar czf - -C /data . > "$v.tar.gz"
        tar tzf "$v.tar.gz" >/dev/null
    done
    sha256sum *.tar.gz > SHA256SUMS
    ;;
restore)
    cd "$dir"
    [[ $project == restore-* ]]
    for v in "${volumes[@]}"; do
        grep -F "  $v.tar.gz" SHA256SUMS | sha256sum -c -
        if docker volume inspect "${project}_$v" >/dev/null 2>&1; then exit 1; fi
    done
    for v in "${volumes[@]}"; do
        docker volume create --label "com.docker.compose.project=$project" --label "com.docker.compose.volume=$v" "${project}_$v"
        docker run --rm -i --network none -v "${project}_$v:/data" redis:7.4-alpine sh -ec 'test -z "$(ls -A /data)" && tar xzf - -C /data' < "$v.tar.gz"
    done
    ;;
*) exit 2 ;;
esac
