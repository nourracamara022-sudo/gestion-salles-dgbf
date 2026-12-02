<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'administrateur') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../config/Connexion.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id > 0) {

    $requete = $connexion->prepare(
        "DELETE FROM salle WHERE ID_SAL = :id"
    );

    $requete->execute([':id' => $id]);
}

header('Location: salles.php');
exit;
?>