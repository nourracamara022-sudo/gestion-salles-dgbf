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

// Vérifier que la demande vient bien du formulaire POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header('Location: utilisateurs.php');
    exit;
}

$id = (int) $_POST['id'];

// Empêcher la suppression du compte connecté
if ($id <= 0 || $id == $_SESSION['ID_AG']) {
    header('Location: utilisateurs.php');
    exit;
}

try {
    $requete = $connexion->prepare(
        "DELETE FROM agent WHERE ID_AG = :id"
    );

    $requete->execute(array(':id' => $id));

    header('Location: utilisateurs.php');
    exit;

} catch (PDOException $e) {
    die("Erreur lors de la suppression de l'utilisateur.");
}
?>