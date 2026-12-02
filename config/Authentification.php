
<?php

session_start();

function connecterUtilisateur($connexion, $login, $motdepasse)
{
    $requete = "SELECT * FROM agent
                WHERE LOGIN_AG = :login";

    $stmt = $connexion->prepare($requete);

    $stmt->execute([
        ':login' => $login
    ]);

    $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($utilisateur && password_verify($motdepasse, $utilisateur['MOTPASS'])) {

        $_SESSION['ID_AG'] = $utilisateur['ID_AG'];
        $_SESSION['NOM'] = $utilisateur['NOM'];
        $_SESSION['PRE'] = $utilisateur['PRE'];
        $_SESSION['HABILITATION'] = $utilisateur['HABILITATION'];

        return true;
    }

    return false;
}

?>
