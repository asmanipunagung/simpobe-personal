#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
NET_NAME="simpobe-personal-net"
DB_VOL="simpobe_personal_db_data"
DB_NAME_CTR="simpobe-personal-db"
WEB_NAME_CTR="simpobe-personal-web"
WEB_IMAGE="localhost/simpobe-personal-php:8.2"

if [ ! -f "${ROOT_DIR}/.env" ]; then
    echo "Error: .env tidak ditemukan di ${ROOT_DIR}/.env" >&2
    exit 1
fi

set -a
# shellcheck disable=SC1091
source "${ROOT_DIR}/.env"
set +a

DB_DATABASE="${DB_DATABASE:-simpobe_personal}"
DB_USERNAME="${DB_USERNAME:-simpobe_user}"

for required_var in DB_PASSWORD DB_ROOT_PASSWORD; do
    if [ -z "${!required_var:-}" ]; then
        echo "Error: ${required_var} kosong di .env. Isi dengan password kuat sebelum menjalankan." >&2
        exit 1
    fi
done

podman network exists "${NET_NAME}" || podman network create "${NET_NAME}"
podman volume exists "${DB_VOL}" || podman volume create "${DB_VOL}"

if ! podman image exists "${WEB_IMAGE}"; then
    podman build -t "${WEB_IMAGE}" -f "${ROOT_DIR}/docker/Containerfile" "${ROOT_DIR}"
fi

if ! podman container exists "${DB_NAME_CTR}"; then
    # MARIADB_PASSWORD hanya berlaku saat volume DB pertama kali dibuat. Untuk volume
    # lama, ganti password manual:
    #   podman exec -it "${DB_NAME_CTR}" mariadb -uroot -p -e "ALTER USER '${DB_USERNAME}'@'%' IDENTIFIED BY '<password-baru>'; FLUSH PRIVILEGES;"
    export MARIADB_PASSWORD="${DB_PASSWORD}" MARIADB_ROOT_PASSWORD="${DB_ROOT_PASSWORD}"
    podman run -d \
        --name "${DB_NAME_CTR}" \
        --network "${NET_NAME}" \
        -p 127.0.0.1:3309:3306 \
        -e MARIADB_DATABASE="${DB_DATABASE}" \
        -e MARIADB_USER="${DB_USERNAME}" \
        -e MARIADB_PASSWORD \
        -e MARIADB_ROOT_PASSWORD \
        -v "${DB_VOL}:/var/lib/mysql" \
        docker.io/library/mariadb:10.11
else
    podman start "${DB_NAME_CTR}" >/dev/null
fi

if ! podman container exists "${WEB_NAME_CTR}"; then
    chmod -R a+rwX "${ROOT_DIR}/storage" "${ROOT_DIR}/bootstrap/cache" 2>/dev/null || true
    podman run -d \
        --name "${WEB_NAME_CTR}" \
        --network "${NET_NAME}" \
        -p 127.0.0.1:8086:80 \
        -v "${ROOT_DIR}:/var/www/html:Z" \
        "${WEB_IMAGE}"
else
    podman start "${WEB_NAME_CTR}" >/dev/null
fi

echo "SimpOBE Personal aktif di http://127.0.0.1:8086 (MariaDB di 127.0.0.1:3309)"
