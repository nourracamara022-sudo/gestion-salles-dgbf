<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'administrateur') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$requete = $connexion->prepare(
    "SELECT * FROM direction WHERE ID_DIR = :id"
);

$requete->execute([':id' => $id]);

$direction = $requete->fetch(PDO::FETCH_ASSOC);
$directionAModifier = null;

if (isset($_GET['modifier'])) {

    $id = (int) $_GET['modifier'];

    $requete = $connexion->prepare(
        "SELECT * FROM direction WHERE ID_DIR = :id"
    );

    $requete->execute([':id' => $id]);

    $directionAModifier = $requete->fetch(PDO::FETCH_ASSOC);
}

if (!$direction) {
    die("Direction introuvable.");
}
if (isset($_POST['modifier_direction'])) {

    $code = trim($_POST['code']);
    $libelle = trim($_POST['libelle']);

    $requete = $connexion->prepare(
        "UPDATE direction
         SET CODE = :code,
             LIBELLE = :libelle
         WHERE ID_DIR = :id"
    );

    $requete->execute([
        ':code' => $code,
        ':libelle' => $libelle,
        ':id' => $id
    ]);

    header('Location: directions.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier une direction</title>

    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/salles.css">
</head>

<body>

<main class="main-content">

    <header class="topbar">
        <h1>Modifier une direction</h1>
    </header>

    <div class="modal-contenu">

        <h2>Informations de la direction</h2>

        <form method="POST">

            <label for="code">Code de la direction</label>
            <input type="text" id="code" name="code"
                   value="<?php echo htmlspecialchars($direction['CODE']); ?>"
                   required>

            <label for="libelle">Libellé de la direction</label>
            <input type="text" id="libelle" name="libelle"
                   value="<?php echo htmlspecialchars($direction['LIBELLE']); ?>"
                   required>

            <button type="submit" name="modifier_direction">
                Enregistrer les modifications
            </button>

        </form>

        <p style="text-align:center; margin-top:20px;">
            <a href="directions.php?modifier=<?php echo $direction['ID_DIR']; ?>#modifier">
    Modifier
</a>
        </p>

    </div>

</main>

</body>
</html>
?>
