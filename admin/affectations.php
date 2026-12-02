<?php
session_start();

if (
    !isset($_SESSION['ID_AG']) ||
    !isset($_SESSION['HABILITATION']) ||
    $_SESSION['HABILITATION'] !== 'administrateur'
) {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';
// Enregistrer une affectation
if (isset($_POST['affecter'])) {

    $id_ag = (int) $_POST['id_ag'];
    $id_sal = (int) $_POST['id_sal'];

    try {
        $requete = $connexion->prepare("
            INSERT INTO gerer (ID_AG, ID_SAL)
            VALUES (:id_ag, :id_sal)
        ");

        $requete->execute(array(
            ':id_ag' => $id_ag,
            ':id_sal' => $id_sal
        ));

       $message = "Salle affectée avec succès !";
    } catch (PDOException $e) {
        $message = "Erreur lors de l'affectation de la salle.";
    }
}
// Récupérer les gestionnaires
$requeteGestionnaires = $connexion->prepare("
    SELECT ID_AG, NOM, PRE
    FROM agent
    WHERE HABILITATION = 'gestionnaire'
    ORDER BY NOM ASC
");
$requeteGestionnaires->execute();
$gestionnaires = $requeteGestionnaires->fetchAll(PDO::FETCH_ASSOC);


// Récupérer les salles qui ne sont pas encore affectées
$requeteSalles = $connexion->prepare("
    SELECT ID_SAL, CODE, LIBELLE, CAPACITE
    FROM salle
    WHERE ID_SAL NOT IN (
        SELECT ID_SAL FROM gerer
    )
    ORDER BY CODE ASC
");
$requeteSalles->execute();
$sallesDisponibles = $requeteSalles->fetchAll(PDO::FETCH_ASSOC);
// Récupérer les salles affectées et leurs gestionnaires
$requeteAffectations = $connexion->prepare("
    SELECT 
        s.ID_SAL,
        s.CODE,
        s.LIBELLE,
        s.CAPACITE,
        a.NOM,
        a.PRE
    FROM gerer g
    INNER JOIN salle s ON g.ID_SAL = s.ID_SAL
    INNER JOIN agent a ON g.ID_AG = a.ID_AG
    ORDER BY s.CODE ASC
");

$requeteAffectations->execute();
$affectations = $requeteAffectations->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Affectation des salles</title>
    <link rel="stylesheet" href="../css/salles.css">
</head>

<body>

<main class="contenu">

    <h1>Affectation des salles</h1>
    <?php if (!empty($message)) : ?>
    <p class="message-succes">
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>
    <p>Attribuer une salle à un gestionnaire.</p>
    <h2>Salles affectées</h2>
    <table>
    <thead>
        <tr>
            <th>N°</th>
            <th>Code salle</th>
            <th>Libellé</th>
            <th>Capacité</th>
            <th>Gestionnaire responsable</th>
        </tr>
    </thead>

    <tbody>
        <?php if (!empty($affectations)) : ?>

            <?php $numero = 1; ?>

            <?php foreach ($affectations as $affectation) : ?>
                <tr>
                    <td><?php echo $numero++; ?></td>
                    <td><?php echo htmlspecialchars($affectation['CODE']); ?></td>
                    <td><?php echo htmlspecialchars($affectation['LIBELLE']); ?></td>
                    <td><?php echo htmlspecialchars($affectation['CAPACITE']); ?> places</td>
                    <td>
                        <?php echo htmlspecialchars($affectation['NOM'] . ' ' . $affectation['PRE']); ?>
                    </td>
                </tr>
            <?php endforeach; ?>

        <?php else : ?>

            <tr>
                <td colspan="5">Aucune salle affectée pour le moment.</td>
            </tr>

        <?php endif; ?>
    </tbody>
</table>
    <button type="button" class="btn-ajouter" onclick="ouvrirPopup()">
    Affecter une salle
</button>
   <div id="popupAffectation" class="modal">
    <div class="modal-contenu">
        <form method="POST" action="affectations.php">

        <label for="gestionnaire">Gestionnaire</label>

        <select name="id_ag" id="gestionnaire" required>
            <option value="">Choisir un gestionnaire</option>

            <?php foreach ($gestionnaires as $gestionnaire) : ?>
                <option value="<?php echo $gestionnaire['ID_AG']; ?>">
                    <?php echo htmlspecialchars($gestionnaire['NOM'] . ' ' . $gestionnaire['PRE']); ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label for="salle">Salle disponible</label>

        <select name="id_sal" id="salle" required>
            <option value="">Choisir une salle</option>

            <?php foreach ($sallesDisponibles as $salle) : ?>
                <option value="<?php echo $salle['ID_SAL']; ?>">
                    <?php echo htmlspecialchars($salle['CODE'] . ' - ' . $salle['LIBELLE'] . ' (' . $salle['CAPACITE'] . ' places)'); ?>
                </option>
            <?php endforeach; ?>

        </select>

        <button type="submit" name="affecter">
            Affecter la salle
        </button>

 <button type="button" onclick="fermerPopup()">Annuler</button>
</form>

</div>
</div>

</main>
<script>
function ouvrirPopup() {
    document.getElementById("popupAffectation").style.display = "flex";
}

function fermerPopup() {
    document.getElementById("popupAffectation").style.display = "none";
}
</script>
</body>
</html>
