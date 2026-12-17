#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
STAMP="$(date +%Y%m%d_%H%M%S)"

if [ ! -f "${ROOT_DIR}/.env" ]; then
    echo "Error: .env tidak ditemukan di ${ROOT_DIR}/.env" >&2
    exit 1
fi

set -a
# shellcheck disable=SC1091
source "${ROOT_DIR}/.env"
set +a

if [ -n "${1:-}" ]; then
    BACKUP_DIR="$1"
elif [ -n "${SIMPOBE_BACKUP_DIR:-}" ]; then
    BACKUP_DIR="${SIMPOBE_BACKUP_DIR}"
elif [ -d "/run/media/${USER}/Data" ]; then
    BACKUP_DIR="/run/media/${USER}/Data/Backups/SimpOBE_Personal"
else
    BACKUP_DIR="${ROOT_DIR}/storage/backups"
fi

DB_DATABASE="${DB_DATABASE:-simpobe_personal}"
DB_USERNAME="${DB_USERNAME:-simpobe_user}"
DB_PASSWORD="${DB_PASSWORD:-simpobe_local_pass}"

mkdir -p "${BACKUP_DIR}"
OUT_FILE="${BACKUP_DIR}/simpobe_personal_${STAMP}.sql.gz"

podman exec simpobe-personal-db mariadb-dump \
    -u"${DB_USERNAME}" -p"${DB_PASSWORD}" \
    --single-transaction --routines --triggers "${DB_DATABASE}" | gzip -9 > "${OUT_FILE}"

echo "Backup tersimpan di: ${OUT_FILE}"
