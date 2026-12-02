<?php
require_once __DIR__ . '/config/Connexion.php';

$nouveau_mot_de_passe = "Admin1234";

$hash = password_hash($nouveau_mot_de_passe, PASSWORD_DEFAULT);

$requete = $connexion->prepare("
    UPDATE agent
    SET MOTPASS = :motpass
    WHERE HABILITATION = 'administrateur'
");

$requete->execute(array(
    ':motpass' => $hash
));

echo "Mot de passe administrateur réinitialisé avec succès.";
?>