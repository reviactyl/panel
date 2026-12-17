#!/usr/bin/env bash
set -euo pipefail

if [[ $DB_CONNECTION == pgsql ]]; then
    options=(-e POSTGRES_DB=testing -e POSTGRES_USER=postgres -e "POSTGRES_PASSWORD=$DB_PASSWORD"
        -e PGDATA=/pgdata/data --tmpfs "/pgdata:rw,size=2g")
else
    options=(-e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=testing --tmpfs "/var/lib/mysql:rw,size=2g")
fi

# The Linux runner can reach the container directly without a published port.
id=$(docker run --name panel-test-db -d "${options[@]}" "$1")
host=$(docker inspect -f '{{.NetworkSettings.Networks.bridge.IPAddress}}' "$id")
[[ $host =~ ^[0-9]+(\.[0-9]+){3}$ ]]
echo "$host"
