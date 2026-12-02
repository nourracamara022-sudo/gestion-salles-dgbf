
<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'administrateur') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';
$message = "";

if (isset($_POST['ajouter_salle'])) {

    $code = trim($_POST['code']);
    $libelle = trim($_POST['libelle']);
    $description = trim($_POST['description']);
    $capacite = (int) $_POST['capacite'];

    $requete = "INSERT INTO salle
                (CODE, LIBELLE, DESCRIPTION, CAPACITE)
                VALUES
                (:code, :libelle, :description, :capacite)";

    $stmt = $connexion->prepare($requete);

    $stmt->execute([
        ':code' => $code,
        ':libelle' => $libelle,
        ':description' => $description !== '' ? $description : null,
        ':capacite' => $capacite
    ]);

    $message = "Salle enregistrée avec succès !";

}
$requete = $connexion->query(
    "SELECT * FROM salle ORDER BY ID_SAL ASC"
);

$salles = $requete->fetchAll(PDO::FETCH_ASSOC);
$salleAModifier = null;

if (isset($_GET['modifier'])) {
    $id = (int) $_GET['modifier'];

    $requete = $connexion->prepare(
        "SELECT * FROM salle WHERE ID_SAL = :id"
    );

    $requete->execute([':id' => $id]);

    $salleAModifier = $requete->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des salles - DGBF</title>

    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/salles.css">
</head>

<body>

    <aside class="sidebar">
        <div class="logo">
            <h2>DGBF</h2>
            <p>GESTION DES SALLES DE RÉUNION</p>
        </div>

        <nav>
            <a href="index.php">Tableau de bord</a>
            <a href="salles.php" class="active">Gestion des salles</a>
            <a href="utilisateurs.php">Gestion des utilisateurs</a>
            <a href="directions.php">Gestion des directions</a>
            <a href="affectations.php">Affectation des salles</a>
            <a href="reservations.php">Gestion des réservations</a>
        </nav>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>Gestion des salles de réunion</h1>
        </header>

        <section class="welcome">
            <h2>Liste des salles</h2>
            <p>Enregistrez et gérez les salles de réunion de la DGBF.</p>
        </section>
        <div class="actions">
    <a href="#formulaire" class="btn-ajouter">+ Ajouter une salle</a>
    <div class="table-container">

    <table>
        <thead>
            <tr>
                <th>N°</th>
                <th>Code</th>
                <th>Libellé</th>
                <th>Description</th>
                <th>Capacité</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (!empty($salles)) : ?>

                <?php $numero = 1; ?>

                <?php foreach ($salles as $salle) : ?>
                    <tr>
                        <td><?php echo $numero++; ?></td>
                        <td><?php echo htmlspecialchars($salle['CODE']); ?></td>
                        <td><?php echo htmlspecialchars($salle['LIBELLE']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($salle['DESCRIPTION'] ?? 'Non renseignée'); ?>
                        </td>
                        <td><?php echo htmlspecialchars($salle['CAPACITE']); ?> places</td>
                        <td>
    <a href="salles.php?modifier=<?php echo $salle['ID_SAL']; ?>#modifier">Modifier</a>

    <a href="supprimer_salle.php?id=<?php echo $salle['ID_SAL']; ?>">
        Supprimer
    </a>
</td>
                    </tr>
                <?php endforeach; ?>

            <?php else : ?>
                <tr>
                   <td colspan="6">Aucune salle enregistrée.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>
<?php if (!empty($salleAModifier)) : ?>

<div id="modifier" class="modal ouvert">
    <div class="modal-contenu">

        <a href="salles.php" class="fermer">&times;</a>

        <h2>Modifier une salle</h2>
        <p>Modifiez les informations de la salle.</p>

        <form method="POST" action="modifier_salle.php?id=<?php echo $salleAModifier['ID_SAL']; ?>">

            <label>Code de la salle</label>
            <input type="text" name="code"
                   value="<?php echo htmlspecialchars($salleAModifier['CODE']); ?>" required>

            <label>Libellé</label>
            <input type="text" name="libelle"
                   value="<?php echo htmlspecialchars($salleAModifier['LIBELLE']); ?>" required>

            <label>Description (facultatif)</label>
            <textarea name="description"><?php echo htmlspecialchars($salleAModifier['DESCRIPTION'] ?? ''); ?></textarea>

            <label>Capacité</label>
            <input type="number" name="capacite"
                   value="<?php echo htmlspecialchars($salleAModifier['CAPACITE']); ?>" min="1" required>

            <button type="submit" name="modifier_salle">Enregistrer les modifications</button>

        </form>
    </div>
</div>

<?php endif; ?>
</div> 
<div id="formulaire" class="modal <?php echo !empty($message) ? 'ouvert' : ''; ?>">
    <div class="modal-contenu">
        <?php if (!empty($message)) : ?>
    <p style="background-color: #d4edda; color: #155724; padding: 12px; border-radius: 5px; margin-bottom: 20px; text-align: center; font-weight: bold;">
    <?php echo htmlspecialchars($message); ?>
</p>
<?php endif; ?>

        <a href="#" class="fermer">&times;</a>

        <h2>Ajouter une salle</h2>
        <p>Veuillez renseigner les informations de la salle.</p>

        <form method="POST" action="">

            <label for="code">Code de la salle</label>
<input type="text" id="code" name="code"
       placeholder="Exemple : SAL001" required>

<label for="libelle">Libellé</label>
<input type="text" id="libelle" name="libelle"
       placeholder="Exemple : Salle 01 - Bâtiment annexe" required>

<label for="description">Description (facultatif)</label>
<textarea id="description" name="description"
          placeholder="Description de la salle"></textarea>

<label for="capacite">Capacité</label>
<input type="number" id="capacite" name="capacite"
       placeholder="Nombre de personnes" min="1" required>

            <button type="submit" name="ajouter_salle">
                Enregistrer
            </button>

        </form>

    </div>
</div>

    </main>

</body>
</html>
