#!/bin/sh
set -eu

SCRIPT_DIR=$(CDPATH= cd "$(dirname "$0")" && pwd)
VENV_DIR="$SCRIPT_DIR/.venv"
DB_DIR="/var/lib/galasun"
DB_FILE="$DB_DIR/Link_Tasks"

if [ "$(id -u)" -eq 0 ] && [ -n "${SUDO_USER:-}" ]; then
    echo "Lancez l'installation sans sudo : sh install.sh. Les commandes apt utiliseront sudo si nécessaire." >&2
    exit 1
fi

if ! command -v apt-get >/dev/null 2>&1; then
    echo "Erreur : cet installateur nécessite une distribution Debian/Raspberry Pi OS avec apt-get." >&2
    exit 1
fi

if [ "$(id -u)" -eq 0 ]; then
    SUDO=
    INSTALL_USER=$(id -un)
elif command -v sudo >/dev/null 2>&1; then
    SUDO=$(command -v sudo)
    INSTALL_USER=$(id -un)
else
    echo "Erreur : sudo est nécessaire pour installer python3-venv et python3-rpi.gpio." >&2
    exit 1
fi

run_as_root() {
    if [ -n "$SUDO" ]; then
        "$SUDO" "$@"
    else
        "$@"
    fi
}

run_as_root apt-get update
run_as_root apt-get install -y python3-venv python3-rpi.gpio cron

if ! getent group www-data >/dev/null 2>&1; then
    echo "Erreur : le groupe www-data est introuvable; vérifiez l'installation du serveur web." >&2
    exit 1
fi

run_as_root install -d -o "$INSTALL_USER" -g www-data -m 2770 "$DB_DIR"

if [ ! -e "$DB_FILE" ] && [ -f "$SCRIPT_DIR/Tasks.db" ]; then
    run_as_root install -o "$INSTALL_USER" -g www-data -m 660 "$SCRIPT_DIR/Tasks.db" "$DB_FILE"
fi

if [ -e "$DB_FILE" ]; then
    run_as_root chown "$INSTALL_USER:www-data" "$DB_FILE"
    run_as_root chmod 660 "$DB_FILE"
fi

if [ ! -x "$VENV_DIR/bin/python" ]; then
    python3 -m venv --system-site-packages "$VENV_DIR"
fi

"$VENV_DIR/bin/python" -m pip install suntime

"$VENV_DIR/bin/python" - "$DB_FILE" <<'PY'
import sqlite3
import sys

database_path = sys.argv[1]
days = ("Lundi", "Mardi", "Mercredi", "Jeudi", "Vendredi", "Samedi", "Dimanche")

with sqlite3.connect(database_path) as connection:
    connection.execute("""
        CREATE TABLE IF NOT EXISTS horairesLamp(
            id INTEGER PRIMARY KEY AUTOINCREMENT UNIQUE,
            day TEXT,
            start_h_morning INTEGER,
            start_m_morning INTEGER,
            stop_h_morning INTEGER,
            stop_m_morning INTEGER,
            start_h_evening INTEGER,
            start_m_evening INTEGER,
            stop_h_evening INTEGER,
            stop_m_evening INTEGER
        )
    """)
    connection.execute("""
        CREATE TABLE IF NOT EXISTS joursLamp(
            id INTEGER PRIMARY KEY AUTOINCREMENT UNIQUE,
            day TEXT,
            morning INTEGER,
            evening INTEGER
        )
    """)
    connection.execute("""
        CREATE TABLE IF NOT EXISTS mailLamp(
            id INTEGER PRIMARY KEY AUTOINCREMENT UNIQUE,
            STATUS INTEGER,
            TIMESTAMP_LIMIT INTEGER
        )
    """)

    for day in days:
        connection.execute(
            """INSERT INTO joursLamp (day, morning, evening)
               SELECT ?, 1, 1
               WHERE NOT EXISTS (SELECT 1 FROM joursLamp WHERE day = ?)""",
            (day, day),
        )
        connection.execute(
            """INSERT INTO horairesLamp (
                   day, start_h_morning, start_m_morning,
                   stop_h_morning, stop_m_morning,
                   start_h_evening, start_m_evening,
                   stop_h_evening, stop_m_evening
               )
               SELECT ?, 6, 0, 8, 0, 18, 0, 23, 0
               WHERE NOT EXISTS (SELECT 1 FROM horairesLamp WHERE day = ?)""",
            (day, day),
        )
PY

run_as_root chown "$INSTALL_USER:www-data" "$DB_FILE"
run_as_root chmod 660 "$DB_FILE"
chmod +x "$SCRIPT_DIR/install.sh" "$SCRIPT_DIR/run.sh" "$SCRIPT_DIR/test_run.sh"
chmod +x "$SCRIPT_DIR/run_setSolarTime.sh"

CRON_FILE="/etc/cron.d/galasun-auto-lamps"
{
    printf 'SHELL=/bin/sh\n'
    printf 'PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin\n'
    printf '* * * * * %s "%s"\n' "$INSTALL_USER" "$SCRIPT_DIR/run.sh"
    printf '0 * * * * %s "%s"\n' "$INSTALL_USER" "$SCRIPT_DIR/run_setSolarTime.sh"
} | run_as_root tee "$CRON_FILE" >/dev/null
run_as_root chmod 644 "$CRON_FILE"
run_as_root systemctl enable --now cron

echo "Installation terminée. Environnement Python : $VENV_DIR"
echo "Base de données initialisée (horaires par défaut : 06:00-08:00 et 18:00-23:00) : $DB_FILE"
echo "Cron configuré : run.sh chaque minute et run_setSolarTime.sh à chaque heure."
