#!/bin/sh
set -eu

SCRIPT_DIR=$(CDPATH= cd "$(dirname "$0")" && pwd)
PYTHON="$SCRIPT_DIR/.venv/bin/python"
umask 0007

if [ ! -x "$PYTHON" ]; then
    echo "Environnement Python absent. Lancez d'abord ./install.sh." >&2
    exit 1
fi

cd "$SCRIPT_DIR"
"$PYTHON" lamp_cadenced_task.py > log.txt
