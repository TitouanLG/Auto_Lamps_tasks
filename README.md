# Auto_Lamps_tasks
Automated Lamps tasks ON/OFF in python with sqlite3_DB

## Installation (Raspberry Pi OS / Debian)

Depuis le dossier du projet, lancez `sh install.sh` avec votre compte utilisateur
(sans `sudo`). L'installateur installe les dépendances système nécessaires,
crée l'environnement virtuel `.venv`, y installe `suntime`, puis
initialise `/var/lib/galasun/Link_Tasks` sans écraser ses données existantes.
Le fichier est partagé avec le groupe `www-data` pour permettre son accès
depuis phpLiteAdmin; le dossier du projet n'est pas utilisé comme emplacement
de la base.

Une nouvelle base reçoit les sept jours, activés matin et soir, et les horaires
initiaux 06:00-08:00 et 18:00-23:00. L'horaire de fin du matin et celui de début
du soir sont ensuite actualisés par `set_solar_time_tasks.py`.

L'installateur configure cron pour lancer `run.sh` chaque minute et
`run_setSolarTime.sh` au début de chaque heure. Ce dernier conserve sa sortie
dans `solar_time.log`. Les deux utilisent automatiquement `.venv`.

Pour les lancer manuellement : `sh run.sh`, `sh run_setSolarTime.sh`, ou
`sh test_run.sh` pour actualiser immédiatement les horaires solaires.
