
<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'administrateur') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';

$message = "";

// AJOUTER UN STATUT
if (isset($_POST['ajouter_statut'])) {

    $code = trim($_POST['code']);
    $libelle = trim($_POST['libelle']);

    $requete = "INSERT INTO statut (CODE, LIBELLE)
                VALUES (:code, :libelle)";

    $stmt = $connexion->prepare($requete);

    $stmt->execute([
        ':code' => $code,
        ':libelle' => $libelle
    ]);

    header('Location: statuts.php?ajout=ok');
    exit;
}

// MODIFIER UN STATUT
if (isset($_POST['modifier_statut'])) {

    $id = (int) $_GET['modifier'];
    $code = trim($_POST['code']);
    $libelle = trim($_POST['libelle']);

    $requete = $connexion->prepare(
        "UPDATE statut
         SET CODE = :code,
             LIBELLE = :libelle
         WHERE ID_STATUT = :id"
    );

    $requete->execute([
        ':code' => $code,
        ':libelle' => $libelle,
        ':id' => $id
    ]);

    header('Location: statuts.php?modification=ok');
    exit;
}

// MESSAGES DE CONFIRMATION
if (isset($_GET['ajout'])) {
    $message = "Statut enregistré avec succès !";
}

if (isset($_GET['modification'])) {
    $message = "Statut modifié avec succès !";
}

// RECUPERER LES STATUTS
$requete = $connexion->query(
    "SELECT * FROM statut ORDER BY ID_STATUT ASC"
);

$statuts = $requete->fetchAll(PDO::FETCH_ASSOC);

// RECUPERER LE STATUT A MODIFIER
$statutAModifier = null;

if (isset($_GET['modifier'])) {

    $id = (int) $_GET['modifier'];

    $requete = $connexion->prepare(
        "SELECT * FROM statut WHERE ID_STATUT = :id"
    );

    $requete->execute([':id' => $id]);

    $statutAModifier = $requete->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Gestion des statuts</title>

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
            <a href="directions.php">Gestion des directions</a>
            <a href="affectations.php">Affectation des salles</a>
            <a href="reservations.php">Gestion des réservations</a>
            <a href="statuts.php" class="active">Gestion des statuts</a>
        </nav>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>Gestion des statuts</h1>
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
                + Ajouter un statut
            </a>
        </div>

        <!-- POP-UP AJOUTER -->
        <div id="formulaire" class="modal">

            <div class="modal-contenu">

                <a href="statuts.php" class="fermer">&times;</a>

                <h2>Ajouter un statut</h2>

                <p>Renseignez les informations du statut.</p>

                <form method="POST">

                    <label for="code">Code du statut</label>

                    <input type="text" id="code" name="code"
                           placeholder="Exemple : CONFIRME" required>

                    <label for="libelle">Libellé du statut</label>

                    <input type="text" id="libelle" name="libelle"
                           placeholder="Exemple : Confirmée"
                           required>

                    <button type="submit" name="ajouter_statut">
                        Enregistrer
                    </button>

                </form>

            </div>
        </div>

        <!-- TABLEAU DES STATUTS -->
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

                    <?php if (!empty($statuts)) : ?>

                        <?php $numero = 1; ?>

                        <?php foreach ($statuts as $statut) : ?>

                            <tr>

                                <td><?php echo $numero++; ?></td>

                                <td>
                                    <?php echo htmlspecialchars($statut['CODE']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($statut['LIBELLE']); ?>
                                </td>

                                <td>

                                    <a href="statuts.php?modifier=<?php echo $statut['ID_STATUT']; ?>#modifier">
                                        Modifier
                                    </a>

                                    |

                                    <a href="supprimer_statut.php?id=<?php echo $statut['ID_STATUT']; ?>"
                                       onclick="return confirm('Voulez-vous vraiment supprimer ce statut ?');">
                                        Supprimer
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="4">Aucun statut enregistré.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- POP-UP MODIFIER -->
        <?php if (!empty($statutAModifier)) : ?>

            <div id="modifier" class="modal ouvert">

                <div class="modal-contenu">

                    <a href="statuts.php" class="fermer">&times;</a>

                    <h2>Modifier un statut</h2>

                    <p>Modifiez les informations du statut.</p>

                    <form method="POST"
                          action="statuts.php?modifier=<?php echo $statutAModifier['ID_STATUT']; ?>">

                    <label for="code_modif">Code du statut</label>

                    <input type="text" id="code_modif" name="code"
                           value="<?php echo htmlspecialchars($statutAModifier['CODE']); ?>"
                           required>

                    <label for="libelle_modif">Libellé du statut</label>

                    <input type="text" id="libelle_modif" name="libelle"
                           value="<?php echo htmlspecialchars($statutAModifier['LIBELLE']); ?>"
                           required>

                    <button type="submit" name="modifier_statut">
                        Enregistrer les modifications
                    </button>

                    </form>

                </div>

            </div>

        <?php endif; ?>

    </main>

</body>
</html>
