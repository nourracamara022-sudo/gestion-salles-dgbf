<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'administrateur') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$requete = $connexion->prepare(
    "SELECT * FROM salle WHERE ID_SAL = :id"
);

$requete->execute([':id' => $id]);

$salle = $requete->fetch(PDO::FETCH_ASSOC);

if (!$salle) {
    die("Salle introuvable.");
}
if (isset($_POST['modifier_salle'])) {

    $code = trim($_POST['code']);
    $libelle = trim($_POST['libelle']);
    $description = trim($_POST['description']);
    $capacite = (int) $_POST['capacite'];

    $requete = $connexion->prepare(
        "UPDATE salle
         SET CODE = :code,
             LIBELLE = :libelle,
             DESCRIPTION = :description,
             CAPACITE = :capacite
         WHERE ID_SAL = :id"
    );

    $requete->execute([
        ':code' => $code,
        ':libelle' => $libelle,
        ':description' => $description !== '' ? $description : null,
        ':capacite' => $capacite,
        ':id' => $id
    ]);

    header('Location: salles.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier une salle - DGBF</title>
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/salles.css">
</head>

<body>

<main class="main-content">

    <header class="topbar">
        <h1>Modifier une salle</h1>
    </header>

    <div class="modal-contenu">

        <h2>Informations de la salle</h2>

        <form method="POST" action="">

            <label for="code">Code de la salle</label>
            <input type="text" id="code" name="code"
                   value="<?php echo htmlspecialchars($salle['CODE']); ?>" required>

            <label for="libelle">Libellé</label>
            <input type="text" id="libelle" name="libelle"
                   value="<?php echo htmlspecialchars($salle['LIBELLE']); ?>" required>

            <label for="description">Description (facultatif)</label>
            <textarea id="description" name="description"><?php echo htmlspecialchars($salle['DESCRIPTION'] ?? ''); ?></textarea>

            <label for="capacite">Capacité</label>
            <input type="number" id="capacite" name="capacite"
                   value="<?php echo htmlspecialchars($salle['CAPACITE']); ?>" min="1" required>

            <button type="submit" name="modifier_salle">
                Enregistrer les modifications
            </button>

            <a href="salles.php">Annuler</a>

        </form>

    </div>

</main>
    </div>
</div>
</body>
</html>