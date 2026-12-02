
<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'administrateur') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';

$message = "";

// AJOUTER UNE DIRECTION
if (isset($_POST['ajouter_direction'])) {

    $code = trim($_POST['code']);
    $libelle = trim($_POST['libelle']);

    $requete = "INSERT INTO direction (CODE, LIBELLE)
                VALUES (:code, :libelle)";

    $stmt = $connexion->prepare($requete);

    $stmt->execute([
        ':code' => $code,
        ':libelle' => $libelle
    ]);

    header('Location: directions.php?ajout=ok');
    exit;
}

// MODIFIER UNE DIRECTION
if (isset($_POST['modifier_direction'])) {

    $id = (int) $_GET['modifier'];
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

    header('Location: directions.php?modification=ok');
    exit;
}

// MESSAGES DE CONFIRMATION
if (isset($_GET['ajout'])) {
    $message = "Direction enregistrée avec succès !";
}

if (isset($_GET['modification'])) {
    $message = "Direction modifiée avec succès !";
}

// RECUPERER LES DIRECTIONS
$requete = $connexion->query(
    "SELECT * FROM direction ORDER BY ID_DIR ASC"
);

$directions = $requete->fetchAll(PDO::FETCH_ASSOC);

// RECUPERER LA DIRECTION A MODIFIER
$directionAModifier = null;

if (isset($_GET['modifier'])) {

    $id = (int) $_GET['modifier'];

    $requete = $connexion->prepare(
        "SELECT * FROM direction WHERE ID_DIR = :id"
    );

    $requete->execute([':id' => $id]);

    $directionAModifier = $requete->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Gestion des directions</title>

    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/salles.css">
</head>

<body>

    <aside class="sidebar">

        <div class="logo">
            <h2>DGBF</h2>
            <p>Administration</p>
        </div>

        <nav>
            <a href="index.php">Tableau de bord</a>
            <a href="salles.php">Gestion des salles</a>
            <a href="utilisateurs.php">Gestion des utilisateurs</a>
            <a href="directions.php" class="active">Gestion des directions</a>
            <a href="affectations.php">Affectation des salles</a>
            <a href="reservations.php">Gestion des réservations</a>
        </nav>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>Gestion des directions</h1>
        </header>

        <!-- MESSAGE DE CONFIRMATION -->
        <?php if (!empty($message)) : ?>

            <p style="background-color: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin-bottom: 20px; text-align: center; font-weight: bold;">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>

        <!-- BOUTON AJOUTER -->
        <div class="actions">
            <a href="#formulaire" class="btn-ajouter">
                + Ajouter une direction
            </a>
        </div>

        <!-- POP-UP AJOUTER -->
        <div id="formulaire" class="modal">

            <div class="modal-contenu">

                <a href="directions.php" class="fermer">&times;</a>

                <h2>Ajouter une direction</h2>

                <p>Renseignez les informations de la direction.</p>

                <form method="POST">

                    <label for="code">Code de la direction</label>

                    <input type="text" id="code" name="code"
                           placeholder="Exemple : DGBF" required>

                    <label for="libelle">Libellé de la direction</label>

                    <input type="text" id="libelle" name="libelle"
                           placeholder="Exemple : Direction générale du Budget et des Finances"
                           required>

                    <button type="submit" name="ajouter_direction">
                        Enregistrer
                    </button>

                </form>

            </div>
        </div>

        <!-- TABLEAU DES DIRECTIONS -->
        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Code</th>
                        <th>Libellé</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($directions)) : ?>

                        <?php $numero = 1; ?>

                        <?php foreach ($directions as $direction) : ?>

                            <tr>

                                <td><?php echo $numero++; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($direction['CODE']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($direction['LIBELLE']); ?>
                                </td>

                                <td>

                                    <a href="directions.php?modifier=<?php echo $direction['ID_DIR']; ?>#modifier">
                                        Modifier
                                    </a>

                                    |

                                    <a href="supprimer_direction.php?id=<?php echo $direction['ID_DIR']; ?>"
                                       onclick="return confirm('Voulez-vous vraiment supprimer cette direction ?');">
                                        Supprimer
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="4">Aucune direction enregistrée.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- POP-UP MODIFIER -->
        <?php if (!empty($directionAModifier)) : ?>

            <div id="modifier" class="modal ouvert">

                <div class="modal-contenu">

                    <a href="directions.php" class="fermer">&times;</a>

                    <h2>Modifier une direction</h2>

                    <p>Modifiez les informations de la direction.</p>

                    <form method="POST"
                          action="directions.php?modifier=<?php echo $directionAModifier['ID_DIR']; ?>">

                        <label for="code_modif">Code de la direction</label>

                        <input type="text" id="code_modif" name="code"
                               value="<?php echo htmlspecialchars($directionAModifier['CODE']); ?>"
                               required>

                        <label for="libelle_modif">Libellé de la direction</label>

                        <input type="text" id="libelle_modif" name="libelle"
                               value="<?php echo htmlspecialchars($directionAModifier['LIBELLE']); ?>"
                               required>

                        <button type="submit" name="modifier_direction">
                            Enregistrer les modifications
                        </button>

                    </form>

                </div>

            </div>

        <?php endif; ?>

    </main>

</body>
</html>
