# -*- coding:Utf8 -*-

#######################
#  Routine d'allumage #
#     des lampes      #
#     GALATRAVE       #
#######################

#######################
#      DEV NOTES
#  weekday()
#


#######################
## Import externe
from datetime import datetime
import os
<<<<<<< HEAD
=======
import time
>>>>>>> 747d6b5c0daceefa60d0ece1e881e16bf551ce3b
import sqlite3

#######################
## Liste des DEFINE
GALABASE_DB_PATH = "/var/lib/galasun/Galabase.db"
LAMP_OUTPUT_IO = 1
COMMAND_VALIDITY_SECONDS = 120
NC = 1
weekDays = ("Lundi","Mardi","Mercredi","Jeudi","Vendredi","Samedi","Dimanche")

#######################
## Fonctions locales
def day_to_sec(day_obj):
    sec = 0
    sec = day_obj.hour*3600 +day_obj.minute*60 +day_obj.second
    return sec

def write_lamp_command(value, comment):
    timestamp = int(datetime.now().timestamp())
    expires_at = timestamp + COMMAND_VALIDITY_SECONDS
    connection = sqlite3.connect(GALABASE_DB_PATH, timeout=5)
    try:
        with connection:
            connection.execute(
                "DELETE FROM cmd_io WHERE IO = ?",
                (LAMP_OUTPUT_IO,),
            )
            connection.execute(
                """
                INSERT INTO cmd_io
                    (VALUE, "TIMESTAMP", EXPIRES_AT, IO, NAME, COMMENT)
                VALUES (?, ?, ?, ?, ?, ?)
                """,
                (
                    value,
                    timestamp,
                    expires_at,
                    LAMP_OUTPUT_IO,
                    "Auto_Lamps_tasks",
                    comment,
                ),
            )
    finally:
        connection.close()

#######################
## Init

#######################
## MAIN SCRIPT
print("__--  LAMP_CADENCED_TASK  --__")
current_date = datetime.now()
current_day = current_date.weekday()
current_day_str = weekDays[current_day]
print("Current date is:" +str(current_date))
print("Today is a:" +current_day_str)

#Recuperation des horaires et init de la DB
os.umask(0o007)
conn_DB = sqlite3.connect('/var/lib/galasun/Link_Tasks')
cursor_DB = conn_DB.cursor()

try:
    cursor_DB.execute("""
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
    conn_DB.commit()

except sqlite3.OperationalError:
    print('Erreur la table existe deja')

except Exception as e:
    print("Erreur globale sur la Tasks.DB")

finally:
    print("..DB ouverte")


## Getting hours for sunrise
DB_request = """SELECT day , morning , evening FROM joursLamp WHERE day = """ +"'" +current_day_str +"'"
cursor_DB.execute(DB_request)
raw_light_needed = cursor_DB.fetchone()
morning_light_needed = int(raw_light_needed[1])
evening_light_needed = int(raw_light_needed[2])

DB_request = """SELECT day, start_h_morning , start_m_morning FROM horairesLamp WHERE day = """ +"'" +current_day_str +"'"
cursor_DB.execute(DB_request)
raw_date = cursor_DB.fetchone()
morning_start_date = datetime(NC,NC,NC,raw_date[1],raw_date[2],0)
print('Today Morning Start date is :' +str(morning_start_date))

DB_request = """SELECT day, stop_h_morning , stop_m_morning FROM horairesLamp WHERE day = """ +"'" +current_day_str +"'"
cursor_DB.execute(DB_request)
raw_date = cursor_DB.fetchone()
morning_stop_date = datetime(NC,NC,NC,raw_date[1],raw_date[2],0)
print('Today Morning Stop date is :' +str(morning_stop_date))

## Getting hours for sunset
DB_request = """SELECT day, start_h_evening , start_m_evening FROM horairesLamp WHERE day = """ +"'" +current_day_str +"'"
cursor_DB.execute(DB_request)
raw_date = cursor_DB.fetchone()
evening_start_date = datetime(NC,NC,NC,raw_date[1],raw_date[2],0)
print('Today Evening Start date is :' +str(evening_start_date))

DB_request = """SELECT day, stop_h_evening , stop_m_evening FROM horairesLamp WHERE day = """ +"'" +current_day_str +"'"
cursor_DB.execute(DB_request)
raw_date = cursor_DB.fetchone()
evening_stop_date = datetime(NC,NC,NC,raw_date[1],raw_date[2],0)
print('Today Evening Stop date is :' +str(evening_stop_date))

current_timestamp = int(current_date.timestamp())
forced_command = cursor_DB.execute(
    """
    SELECT MAX(TIMESTAMP_LIMIT)
    FROM mailLamp
    WHERE STATUS = 1 AND TIMESTAMP_LIMIT > ?
    """,
    (current_timestamp,),
).fetchone()[0]

conn_DB.close()

current_seconds = day_to_sec(current_date)
morning_active = (
    day_to_sec(morning_start_date)
    <= current_seconds
    <= day_to_sec(morning_stop_date)
)
evening_active = (
    day_to_sec(evening_start_date)
    <= current_seconds
    <= day_to_sec(evening_stop_date)
)

calendar_should_be_on = (
    (morning_active and bool(morning_light_needed))
    or (evening_active and bool(evening_light_needed))
)
forced_should_be_on = forced_command is not None
lamp_should_be_on = calendar_should_be_on or forced_should_be_on

lamp_reasons = []
if calendar_should_be_on:
    lamp_reasons.append("planning {}".format(current_day_str))
if forced_should_be_on:
    forced_until = datetime.fromtimestamp(forced_command).strftime(
        "%Y-%m-%d %H:%M:%S"
    )
    print("Marche forcée active jusqu'au {}".format(forced_until))
    lamp_reasons.append("marche forcee jusqu'au {}".format(forced_until))

lamp_comment = " + ".join(lamp_reasons) if lamp_reasons else "Aucune consigne: OFF"

lamp_value = int(lamp_should_be_on)
lamp_state = "ON" if lamp_should_be_on else "OFF"
print("Lamps {} needed".format(lamp_state))
write_lamp_command(
    lamp_value,
    lamp_comment,
)
print(
    "Commande enregistrée : IO={}, VALUE={}, expiration dans {} secondes".format(
        LAMP_OUTPUT_IO,
        lamp_value,
        COMMAND_VALIDITY_SECONDS,
    )
)

print("__                          __")
print("  --         END          --  ")


    

