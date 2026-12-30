
<?php

session_start();

$db_path = '/var/lib/galasun/Link_Tasks';

$message = "";

// Protection CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// Connexion à SQLite
function getDB() {
    global $db_path;

    $db = new PDO("sqlite:" . $db_path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec("PRAGMA busy_timeout = 5000");

    return $db;
}


// --------------------------------------------------
// ENREGISTREMENT DES MODIFICATIONS
// --------------------------------------------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        // Vérification du token de sécurité
        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            throw new Exception("Requête invalide.");
        }

        $db = getDB();

        $db->beginTransaction();

        // On récupère les identifiants existants
        $stmt = $db->query("SELECT id FROM joursLamp");
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Préparation de la requête de mise à jour
        $update = $db->prepare("
            UPDATE joursLamp
            SET morning = :morning,
                evening = :evening
            WHERE id = :id
        ");

        foreach ($ids as $id) {

            $morning = $_POST['morning'][$id] ?? '0';
            $evening = $_POST['evening'][$id] ?? '0';

            // Vérification des valeurs
            if (
                !in_array((string)$morning, ['0', '1'], true) ||
                !in_array((string)$evening, ['0', '1'], true)
            ) {
                throw new Exception("Valeur incorrecte.");
            }

            $update->execute([
                ':morning' => (int)$morning,
                ':evening' => (int)$evening,
                ':id' => $id
            ]);
        }

        $db->commit();

        $message = "Programmation enregistrée avec succès !";

    } catch (Exception $e) {

        if (isset($db) && $db->inTransaction()) {
            $db->rollBack();
        }

        $message = "Erreur : " . $e->getMessage();
    }
}


// --------------------------------------------------
// LECTURE DE LA PROGRAMMATION
// --------------------------------------------------

try {

    $db = getDB();

    $stmt = $db->query("
        SELECT id, day, morning, evening
        FROM joursLamp
        ORDER BY id
    ");

    $jours = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die("Erreur de lecture SQLite : " . htmlspecialchars($e->getMessage()));

}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Programmation automatique des lampes</title>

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
            padding: 20px;
            box-sizing: border-box;
        }

        .container {
            text-align: center;
            background: #30343f;

            padding: 30px;
            border-radius: 20px;

            box-shadow: 0 5px 20px rgba(0,0,0,0.3);

            width: 100%;
            max-width: 500px;
            box-sizing: border-box;
        }

        h1 {
            margin-bottom: 10px;
        }

        .subtitle {
            color: #aaa;
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }

        th {
            padding: 12px 5px;
            color: #aaa;
            font-size: 14px;
        }

        td {
            padding: 15px 5px;
            border-bottom: 1px solid #454a56;
        }

        td:first-child {
            text-align: left;
            font-weight: bold;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 52px;
            height: 28px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            inset: 0;

            background-color: #777;
            border-radius: 30px;

            transition: 0.3s;
        }

        .slider:before {
            position: absolute;
            content: "";

            height: 20px;
            width: 20px;

            left: 4px;
            bottom: 4px;

            background-color: white;
            border-radius: 50%;

            transition: 0.3s;
        }

        input:checked + .slider {
            background-color: #2ecc71;
        }

        input:checked + .slider:before {
            transform: translateX(24px);
        }

        input:focus-visible + .slider {
            outline: 2px solid white;
            outline-offset: 3px;
        }

        .btn-save {
            width: 100%;
            background: #16a34a;
            color: white;

            border: none;
            padding: 17px;

            font-size: 18px;
            font-weight: bold;

            border-radius: 12px;
            cursor: pointer;
        }

        .btn-save:hover {
            background: #15803d;
        }

        .message {
            margin: 20px 0;
            color: #2ecc71;
            font-weight: bold;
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

        .legend {
            color: #aaa;
            font-size: 13px;
            margin-top: 20px;
        }

    </style>

</head>


<body>

<div class="container">

    <h1>☀️ Programmation automatique</h1>

    <div class="subtitle">
        Gestion des jours d'allumage des lampes
    </div>


    <form method="POST">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">


        <table>

            <thead>

                <tr>
                    <th>Jour</th>
                    <th>Matin</th>
                    <th>Soir</th>
                </tr>

            </thead>


            <tbody>

                <?php foreach ($jours as $jour): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($jour['day']) ?>
                        </td>


                        <!-- MATIN -->

                        <td>

                            <label class="switch">

                                <input
                                    type="checkbox"
                                    class="toggle"
                                    data-target="morning_<?= (int)$jour['id'] ?>"
                                    <?= $jour['morning'] == 1 ? 'checked' : '' ?>
                                >

                                <span class="slider"></span>

                            </label>

                            <input
                                type="hidden"
                                id="morning_<?= (int)$jour['id'] ?>"
                                name="morning[<?= (int)$jour['id'] ?>]"
                                value="<?= (int)$jour['morning'] ?>"
                            >

                        </td>


                        <!-- SOIR -->

                        <td>

                            <label class="switch">

                                <input
                                    type="checkbox"
                                    class="toggle"
                                    data-target="evening_<?= (int)$jour['id'] ?>"
                                    <?= $jour['evening'] == 1 ? 'checked' : '' ?>
                                >

                                <span class="slider"></span>

                            </label>

                            <input
                                type="hidden"
                                id="evening_<?= (int)$jour['id'] ?>"
                                name="evening[<?= (int)$jour['id'] ?>]"
                                value="<?= (int)$jour['evening'] ?>"
                            >

                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>


        <button type="submit" class="btn-save">

            💾 Enregistrer les modifications

        </button>

    </form>


    <?php if ($message != ""): ?>

        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>


    <div class="legend">
        🟢 Vert : allumage activé (1)<br>
        ⚫ Gris : allumage désactivé (0)
    </div>


    <!-- LIEN VERS LA MARCHE FORCEE -->

    <a href="Tasks_lamp_panel.php" class="link-panel">

        💡 Accéder à la marche forcée

    </a>

</div>


<script>

// Synchronisation des interrupteurs avec les valeurs cachées

document.querySelectorAll('.toggle').forEach(toggle => {

    toggle.addEventListener('change', function() {

        const target = document.getElementById(
            this.dataset.target
        );

        target.value = this.checked ? 1 : 0;

    });

});

</script>

</body>
</html>

