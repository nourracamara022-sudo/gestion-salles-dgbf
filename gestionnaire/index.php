
<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'gestionnaire') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';

$idGestionnaire = (int) $_SESSION['ID_AG'];

/* RÉCUPÉRATION DES SALLES AFFECTÉES AU GESTIONNAIRE */
$reqSalles = $connexion->prepare("
    SELECT DISTINCT s.CODE
    FROM gerer g
    INNER JOIN salle s ON s.ID_SAL = g.ID_SAL
    WHERE g.ID_AG = :gestionnaire
    ORDER BY s.CODE
");

$reqSalles->execute(array(
    ':gestionnaire' => $idGestionnaire
));

$sallesAffectees = $reqSalles->fetchAll(PDO::FETCH_ASSOC);

$nomsSalles = array();

foreach ($sallesAffectees as $salle) {
    $nomsSalles[] = $salle['CODE'];
}

$titreSalles = !empty($nomsSalles)
    ? implode(', ', $nomsSalles)
    : 'Aucune salle affectée';

/* CALCUL DES STATISTIQUES DU GESTIONNAIRE */
$reqStats = $connexion->prepare("
    SELECT
        COUNT(r.ID_RES) AS total,

        COALESCE(SUM(
            CASE WHEN st.CODE = 'S3' THEN 1 ELSE 0 END
        ), 0) AS nouvelles,

        COALESCE(SUM(
            CASE WHEN st.CODE = 'S4' THEN 1 ELSE 0 END
        ), 0) AS confirmees,

        COALESCE(SUM(
            CASE WHEN st.CODE = 'S2' THEN 1 ELSE 0 END
        ), 0) AS annulees

    FROM reservation r

    LEFT JOIN statut st
        ON st.ID_STATUT = r.ID_STATUT

    WHERE r.ID_SAL IN (
        SELECT ID_SAL
        FROM gerer
        WHERE ID_AG = :gestionnaire
    )
");

$reqStats->execute(array(
    ':gestionnaire' => $idGestionnaire
));

$stats = $reqStats->fetch(PDO::FETCH_ASSOC);

$nombreTotal = $stats['total'];
$nombreNouvelles = $stats['nouvelles'];
$nombreConfirmees = $stats['confirmees'];
$nombreAnnulees = $stats['annulees'];

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tableau de bord Gestionnaire</title>

    <link rel="stylesheet" href="../css/dashboard.css">
</head>

<body>

    <aside class="sidebar">

        <div class="logo">
            <h2>DGBF</h2>
            <p>GESTION DES SALLES DE RÉUNION</p>
        </div>

      <nav>
    <a href="index.php" class="active">
        Tableau de bord
    </a>

    <a href="reservations.php">
        Gestion des réservations
    </a>

    <a href="deconnexion.php">
        Déconnexion
    </a>
</nav>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>
                Tableau de bord – Gestionnaire
                <?= htmlspecialchars($titreSalles) ?>
            </h1>
        </header>

        <section class="welcome">
            <h2>Bienvenue dans votre espace</h2>
            <p>Gérez les réservations de vos salles de réunion.</p>
        </section>

        <section class="cards">

            <div class="card">
                <h3>Réservations totales</h3>
                <p><?= (int) $nombreTotal ?></p>
            </div>

            <div class="card">
                <h3>Nouvelles réservations</h3>
                <p><?= (int) $nombreNouvelles ?></p>
            </div>

            <div class="card">
                <h3>Réservations confirmées</h3>
                <p><?= (int) $nombreConfirmees ?></p>
            </div>

            <div class="card">
                <h3>Réservations annulées</h3>
                <p><?= (int) $nombreAnnulees ?></p>
            </div>

        </section>

    </main>

</body>
</html>
