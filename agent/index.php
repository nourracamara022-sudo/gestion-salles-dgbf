
<?php
session_start();

if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'utilisateur') {
    header('Location: ../index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Espace Agent</title>
</head>
<body>

    <h1>Bienvenue dans l'espace Agent</h1>

</body>
</html>
