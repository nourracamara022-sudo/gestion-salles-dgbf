
<?php
session_start();

/* Destruction des informations de session */
$_SESSION = array();

/* Destruction de la session */
session_destroy();

/* Retour à la page de connexion */
header('Location: ../index.php');
exit;
?>
