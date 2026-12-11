#!/usr/bin/env bash
set -euo pipefail

podman stop simpobe-personal-web simpobe-personal-db 2>/dev/null || true
echo "SimpOBE Personal containers dihentikan."
