
<?php

$db_path = '/var/lib/galasun/Link_Tasks';

$message = "";

// Fonction de connexion à SQLite
function getDB() {
    global $db_path;

    $db = new PDO("sqlite:" . $db_path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("PRAGMA busy_timeout = 5000");

    return $db;
}


// --------------------------------------------------
// API : récupération de l'état des lampes
// --------------------------------------------------

if (isset($_GET['status'])) {

    header('Content-Type: application/json');
    header('Cache-Control: no-store');

    try {
        $db = getDB();

        $stmt = $db->query("
            SELECT MAX(TIMESTAMP_LIMIT)
            FROM mailLamp
            WHERE STATUS = 1
        ");

        $deadline = $stmt->fetchColumn();

        if ($deadline !== false && $deadline !== null
            && (int)$deadline > time()) {

            echo json_encode([
                'active' => true,
                'deadline' => (int)$deadline
            ]);

        } else {

            echo json_encode([
                'active' => false,
                'deadline' => null
            ]);
        }

    } catch (PDOException $e) {

        http_response_code(500);

        echo json_encode([
            'error' => 'Erreur de lecture de la base'
        ]);
    }

    exit;
}


// --------------------------------------------------
// ACTIONS : allumer ou annuler
// --------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        $db = getDB();

        if (isset($_POST['action'])) {

            // ALLUMER PENDANT 1 HEURE
            if ($_POST['action'] === 'activate') {

                // Nouvelle échéance : maintenant + 1 heure
                $stop_light_date = time() + 3600;

                // On supprime les anciennes demandes
                $db->exec("DELETE FROM mailLamp");

                // On insère la nouvelle demande
                $stmt = $db->prepare("
                    INSERT INTO mailLamp (STATUS, TIMESTAMP_LIMIT)
                    VALUES (1, ?)
                ");

                $stmt->execute([$stop_light_date]);

                $message = "Marche forcée activée pour 1 heure !";
            }


            // ANNULER LA MARCHE FORCEE
            elseif ($_POST['action'] === 'cancel') {

                // Suppression de toutes les demandes
                $db->exec("DELETE FROM mailLamp");

                $message = "Marche forcée annulée !";
            }
        }

    } catch (PDOException $e) {

        $message = "Erreur SQLite : " . $e->getMessage();
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Commande des lampes</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #20232a;
            color: white;

            display: flex;
            justify-content: center;
            align-items: center;

            min-height: 100vh;
            margin: 0;
        }

        .container {
            text-align: center;
            background: #30343f;

            padding: 40px;
            border-radius: 20px;

            box-shadow: 0 5px 20px rgba(0,0,0,0.3);

            width: 85%;
            max-width: 420px;
        }

        h1 {
            margin-bottom: 30px;
        }

        .status {
            font-size: 20px;
            margin: 25px 0 10px 0;
        }

        .timer {
            font-size: 42px;
            font-weight: bold;
            margin: 15px 0 30px 0;
            color: #f1c40f;
        }

        .off {
            color: #999;
        }

        .on {
            color: #2ecc71;
        }

        button {
            width: 100%;
            border: none;
            padding: 18px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 12px;
            cursor: pointer;
            margin: 10px 0;
        }

        .btn-on {
            background: #f1c40f;
            color: #222;
        }

        .btn-on:hover {
            background: #d4ac0d;
        }

        .btn-off {
            background: #e74c3c;
            color: white;
        }

        .btn-off:hover {
            background: #c0392b;
        }

        .message {
            margin-top: 20px;
            color: #2ecc71;
            font-weight: bold;
        }

        .info {
            color: #aaa;
            font-size: 13px;
            margin-top: 25px;
        }

        .link-panel {
            display: block;
            margin-top: 25px;

            padding: 15px;

            background: #454a56;
            color: #f1c40f;

            text-decoration: none;
            font-weight: bold;

            border-radius: 10px;
        }

        .link-panel:hover {
            background: #555b68;
        }

    </style>

</head>


<body>

    <div class="container">

        <h1>💡 Commande des lampes</h1>


        <!-- ETAT DES LAMPES -->

        <div id="status" class="status off">
            Chargement...
        </div>


        <!-- COMPTE A REBOURS -->

        <div id="timer" class="timer">
            --:--:--
        </div>


        <!-- BOUTON ALLUMER -->

        <form method="POST">

            <button
                type="submit"
                name="action"
                value="activate"
                class="btn-on">

                💡 Allumer pendant 1h

            </button>

        </form>


        <!-- BOUTON ANNULER -->

        <form method="POST"
              onsubmit="return confirm('Voulez-vous vraiment annuler la marche forcée ?');">

            <button
                type="submit"
                name="action"
                value="cancel"
                class="btn-off">

                ⛔ Annuler la marche forcée

            </button>

        </form>


        <?php if ($message != ""): ?>

            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <div class="info">
            Le compteur est synchronisé avec la base de données.
        </div>

        <!-- LIEN VERS LES REGLAGES MODE AUTO -->

        <a href="Tasks_lamp_manageDays.php" class="link-panel">

        💡 Accéder aux réglages du mode automatique

        </a>

    </div>


<script>

// Date limite d'extinction (timestamp en millisecondes)
let deadline = null;


// Mise à jour de l'affichage
function updateTimer() {

    const status = document.getElementById("status");
    const timer = document.getElementById("timer");

    if (deadline === null) {

        status.innerHTML = "⚫ Lampes en mode automatique";
        status.className = "status off";

        timer.innerHTML = "--:--:--";
        timer.className = "timer off";

        return;
    }

    let remaining = Math.floor((deadline - Date.now()) / 1000);

    if (remaining <= 0) {

        deadline = null;

        status.innerHTML = "⚫ Tempo terminée";
        status.className = "status off";

        timer.innerHTML = "00:00:00";
        timer.className = "timer off";

        return;
    }

    let hours = Math.floor(remaining / 3600);

    let minutes = Math.floor((remaining % 3600) / 60);

    let seconds = remaining % 60;

    let formatted =
        String(hours).padStart(2, '0') + ":" +
        String(minutes).padStart(2, '0') + ":" +
        String(seconds).padStart(2, '0');


    status.innerHTML = "🟢 Marche forcée active";

    status.className = "status on";

    timer.innerHTML = formatted;

    timer.className = "timer";

}


// Lecture de l'état réel dans SQLite
async function refreshStatus() {

    try {

        const response = await fetch(
            "?status=1&_=" + Date.now(),
            { cache: "no-store" }
        );

        if (!response.ok) {
            throw new Error("Erreur serveur");
        }

        const data = await response.json();

        if (data.active) {

            deadline = data.deadline * 1000;

        } else {

            deadline = null;

        }

        updateTimer();

    } catch (error) {

        console.log("Erreur de synchronisation :", error);

    }

}


// Actualisation du compteur chaque seconde
setInterval(updateTimer, 1000);


// Synchronisation avec SQLite toutes les 5 secondes
setInterval(refreshStatus, 5000);


// Première lecture au chargement
refreshStatus();

</script>

</body>
</html>

