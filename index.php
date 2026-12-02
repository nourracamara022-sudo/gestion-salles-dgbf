

<?php
require_once __DIR__ . '/config/Connexion.php';
require_once __DIR__ . '/config/Authentification.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

   $login = trim($_POST['login']);
$motdepasse = $_POST['motdepasse'];

if (connecterUtilisateur($connexion, $login, $motdepasse)) {
        $role = $_SESSION['HABILITATION'];

        if ($role === 'administrateur') {
            header('Location: admin/index.php');
            exit;
        } elseif ($role === 'gestionnaire') {
            header('Location: gestionnaire/index.php');
            exit;
        } elseif ($role === 'utilisateur') {
            header('Location: agent/index.php');
            exit;
        } else {
            session_destroy();
            $message = "Rôle utilisateur non reconnu.";
        }

    } else {
        $message = "Login, matricule ou mot de passe incorrect.";
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion des salles DGBF</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <div class="connexion-container">

        <div class="connexion-box">

            <h1>DGBF</h1>
            <h2>Gestion des salles de réunion</h2>
            <p>Connectez-vous à votre espace</p>
            <?php if (!empty($message)) : ?>
    <p style="color: red;">
        <?php echo htmlspecialchars($message); ?>
    </p>
<?php endif; ?>

            <form method="POST" action="">

                <label for="login">Login</label>
                <input type="text" id="login" name="login"
                       placeholder="Entrez votre login" required>

                <label for="motdepasse">Mot de passe</label>
                <input type="password" id="motdepasse" name="motdepasse"
                       placeholder="Entrez votre mot de passe" required>

                <button type="submit">Se connecter</button>

            </form>
            <div class="retour-accueil">
            <a href="agent/demande_reservation.php">
            Retour à l'accueil
            </a>
</div>

        </div>

    </div>

</body>
</html>
