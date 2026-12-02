<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'administrateur') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';

$requete = $connexion->query("SELECT COUNT(*) AS total FROM salle");
$resultat = $requete->fetch(PDO::FETCH_ASSOC);

$nombreSalles = $resultat['total'];
$requete = $connexion->query("SELECT COUNT(*) AS total FROM agent");
$resultat = $requete->fetch(PDO::FETCH_ASSOC);

$nombreUtilisateurs = $resultat['total'];
$requete = $connexion->query("SELECT COUNT(*) AS total FROM reservation");
$resultat = $requete->fetch(PDO::FETCH_ASSOC);

$nombreReservations = $resultat['total'];
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - DGBF</title>
    <link rel="stylesheet" href="../css/dashboard.css">
</head>

<body>

    <aside class="sidebar">

        <div class="logo">
            <h2>DGBF</h2>
            <p>GESTION DES SALLES DE RÉUNION</p>
        </div>

        <nav>
            <a href="index.php" class="active">Tableau de bord</a>
            <a href="salles.php">Gestion des salles</a>
            <a href="utilisateurs.php">Gestion des utilisateurs</a>
            <a href="directions.php">Gestion des directions</a>
            <a href="affectations.php">Affectation des salles</a>
            <a href="reservations.php">Gestion des réservations</a>
        </nav>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>Tableau de bord Administrateur</h1>
        </header>

        <section class="welcome">
            <h2>Bienvenue dans votre espace d'administration</h2>
            <p>Gérez les salles, les utilisateurs et les réservations de la DGBF.</p>
        </section>

        <section class="cards">

            <div class="card">
                <h3>Nombre de salles</h3>
                <p><?php echo $nombreSalles; ?></p>
            </div>

            <div class="card">
    <h3>Utilisateurs</h3>
    <p><?php echo $nombreUtilisateurs; ?></p>
</div>

            <div class="card">
    <h3>Réservations</h3>
    <p><?php echo $nombreReservations; ?></p>
</div>

        </section>

    </main>

</body>
</html>
