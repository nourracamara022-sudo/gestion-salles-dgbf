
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

$message = "";
$typeMessage = "success";
$ouvrirAjout = false;
$ouvrirModification = false;

// ==================================================
// AJOUTER UN UTILISATEUR
// ==================================================

if (isset($_POST['ajouter_utilisateur'])) {

    $ouvrirAjout = true;

    $idDir = (int) $_POST['id_dir'];
    $matricule = trim($_POST['mat']);
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['pre']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['tel']);
    $login = trim($_POST['login']);
    $motPasse = $_POST['motpass'];
    $habilitation = $_POST['habilitation'];

    try {

        // Vérifier les doublons
        $verification = $connexion->prepare(
            "SELECT COUNT(*) FROM agent
             WHERE MAT = :mat
             OR EMAIL = :email
             OR LOGIN_AG = :login"
        );

        $verification->execute([
            ':mat' => $matricule,
            ':email' => $email,
            ':login' => $login
        ]);

        if ($verification->fetchColumn() > 0) {

            $message = "Un utilisateur possède déjà ce matricule, cet email ou ce login.";
            $typeMessage = "error";

        } else {

            // Chiffrer le mot de passe
            $motPasseHash = password_hash($motPasse, PASSWORD_DEFAULT);

            // Enregistrer le nouvel utilisateur
            $requete = $connexion->prepare(
                "INSERT INTO agent
                (ID_DIR, MAT, NOM, PRE, EMAIL, TEL, LOGIN_AG, MOTPASS, HABILITATION)
                VALUES
                (:id_dir, :mat, :nom, :pre, :email, :tel, :login, :motpass, :habilitation)"
            );

            $requete->execute([
                ':id_dir' => $idDir,
                ':mat' => $matricule,
                ':nom' => $nom,
                ':pre' => $prenom,
                ':email' => $email,
                ':tel' => $telephone !== '' ? $telephone : null,
                ':login' => $login,
                ':motpass' => $motPasseHash,
                ':habilitation' => $habilitation
            ]);

            header('Location: utilisateurs.php?ajout=ok');
            exit;
        }

    } catch (PDOException $e) {

        $message = "Erreur lors de l'enregistrement : " . $e->getMessage();
        $typeMessage = "error";
    }
}

// ==================================================
// MODIFIER UN UTILISATEUR
// ==================================================

if (isset($_POST['modifier_utilisateur'])) {

    $id = isset($_GET['modifier']) ? (int) $_GET['modifier'] : 0;

    $idDir = (int) $_POST['id_dir'];
    $matricule = trim($_POST['mat']);
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['pre']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['tel']);
    $login = trim($_POST['login']);
    $motPasse = $_POST['motpass'];
    $habilitation = $_POST['habilitation'];

    // Vérifier les doublons chez les autres utilisateurs
    $verification = $connexion->prepare(
        "SELECT COUNT(*) FROM agent
         WHERE (MAT = :mat
         OR EMAIL = :email
         OR LOGIN_AG = :login)
         AND ID_AG <> :id"
    );

    $verification->execute([
        ':mat' => $matricule,
        ':email' => $email,
        ':login' => $login,
        ':id' => $id
    ]);

    if ($verification->fetchColumn() > 0) {

        $message = "Un autre utilisateur possède déjà ce matricule, cet email ou ce login.";
        $typeMessage = "error";
        $ouvrirModification = true;

    } else {

        // Modifier les informations de l'utilisateur
        $requete = $connexion->prepare(
            "UPDATE agent SET
                ID_DIR = :id_dir,
                MAT = :mat,
                NOM = :nom,
                PRE = :pre,
                EMAIL = :email,
                TEL = :tel,
                LOGIN_AG = :login,
                HABILITATION = :habilitation
             WHERE ID_AG = :id"
        );

        $requete->execute([
            ':id_dir' => $idDir,
            ':mat' => $matricule,
            ':nom' => $nom,
            ':pre' => $prenom,
            ':email' => $email,
            ':tel' => $telephone !== '' ? $telephone : null,
            ':login' => $login,
            ':habilitation' => $habilitation,
            ':id' => $id
        ]);

        // Modifier le mot de passe uniquement s'il est renseigné
        if (!empty($motPasse)) {

            $motPasseHash = password_hash($motPasse, PASSWORD_DEFAULT);

            $requete = $connexion->prepare(
                "UPDATE agent
                 SET MOTPASS = :motpass
                 WHERE ID_AG = :id"
            );

            $requete->execute([
                ':motpass' => $motPasseHash,
                ':id' => $id
            ]);
        }

        header('Location: utilisateurs.php?modification=ok');
        exit;
    }
}

// ==================================================
// MESSAGES DE CONFIRMATION
// ==================================================

if (isset($_GET['ajout'])) {
    $message = "Utilisateur enregistré avec succès !";
}

if (isset($_GET['modification'])) {
    $message = "Utilisateur modifié avec succès !";
}

// ==================================================
// RECUPERER LES DIRECTIONS
// ==================================================

$requete = $connexion->query(
    "SELECT * FROM direction ORDER BY LIBELLE ASC"
);

$directions = $requete->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// RECUPERER LES UTILISATEURS
// ==================================================

$requete = $connexion->query(
    "SELECT agent.*, direction.LIBELLE AS NOM_DIRECTION
     FROM agent
     LEFT JOIN direction ON agent.ID_DIR = direction.ID_DIR
     ORDER BY agent.ID_AG ASC"
);

$utilisateurs = $requete->fetchAll(PDO::FETCH_ASSOC);

// ==================================================
// RECUPERER L'UTILISATEUR A MODIFIER
// ==================================================

$utilisateurAModifier = null;

if (isset($_GET['modifier'])) {

    $id = (int) $_GET['modifier'];

    $requete = $connexion->prepare(
        "SELECT * FROM agent WHERE ID_AG = :id"
    );

    $requete->execute([':id' => $id]);

    $utilisateurAModifier = $requete->fetch(PDO::FETCH_ASSOC);

    if ($utilisateurAModifier) {
        $ouvrirModification = true;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Gestion des utilisateurs</title>

    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/salles.css">
</head>

<body>

    <aside class="sidebar">

        <div class="logo">
            <h2>DGBF</h2>
            <p>Administration</p>
        </div>

        <nav>
            <a href="index.php">Tableau de bord</a>
            <a href="salles.php">Gestion des salles</a>
            <a href="utilisateurs.php" class="active">Gestion des utilisateurs</a>
            <a href="directions.php">Gestion des directions</a>
            <a href="affectations.php">Affectation des salles</a>
            <a href="reservations.php">Gestion des réservations</a>
            <a href="statuts.php">Gestion des statuts</a>
        </nav>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <h1>Gestion des utilisateurs</h1>
        </header>

        <!-- MESSAGE DE SUCCES -->
        <?php if (!empty($message) && $typeMessage === "success") : ?>

            <p class="message-succes">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>

        <!-- BOUTON AJOUTER -->
        <div class="actions">
            <a href="#formulaire" class="btn-ajouter">
                + Ajouter un utilisateur
            </a>
        </div>

        <!-- POP-UP AJOUTER -->
        <div id="formulaire" class="modal <?php echo $ouvrirAjout ? 'ouvert' : ''; ?>">

            <div class="modal-contenu">

                <a href="utilisateurs.php" class="fermer">&times;</a>

                <h2>Ajouter un utilisateur</h2>
                <p>Renseignez les informations de l'utilisateur.</p>

                <!-- MESSAGE D'ERREUR -->
                <?php if ($typeMessage === "error" && $ouvrirAjout) : ?>

                    <p class="message-erreur">
                        <?php echo htmlspecialchars($message); ?>
                    </p>

                <?php endif; ?>

                <form method="POST">

                    <label for="id_dir">Direction</label>
                    <select id="id_dir" name="id_dir" required>
                        <option value="">Choisir une direction</option>

                        <?php foreach ($directions as $direction) : ?>

                            <option value="<?php echo $direction['ID_DIR']; ?>">
                                <?php echo htmlspecialchars($direction['LIBELLE']); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <label for="mat">Matricule</label>
                    <input type="text" id="mat" name="mat" required>

                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" required>

                    <label for="pre">Prénom</label>
                    <input type="text" id="pre" name="pre" required>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>

                    <label for="tel">Téléphone (facultatif)</label>
                    <input type="tel" id="tel" name="tel"
                           maxlength="10"
                           pattern="[0-9]{10}"
                           title="Veuillez saisir un numéro de 10 chiffres."
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                           placeholder="Ex : 0700000000">

                    <label for="login">Login</label>
                    <input type="text" id="login" name="login" required>

                    <label for="motpass">Mot de passe</label>
                    <input type="password" id="motpass" name="motpass" required>

                    <label class="afficher-motpass">
                        <input type="checkbox" onchange="afficherMotPasse('motpass', this)">
                        Afficher le mot de passe
                    </label>

                    <label for="habilitation">Rôle</label>
                    <select id="habilitation" name="habilitation" required>
                        <option value="utilisateur">Agent</option>
                        <option value="gestionnaire">Gestionnaire</option>
                        <option value="administrateur">Administrateur</option>
                    </select>

                    <button type="submit" name="ajouter_utilisateur">
                        Enregistrer
                    </button>

                </form>

            </div>
        </div>

        <!-- TABLEAU DES UTILISATEURS -->
        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Matricule</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Direction</th>
                        <th>Email</th>
                        <th>Login</th>
                        <th>Rôle</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($utilisateurs)) : ?>

                        <?php $numero = 1; ?>

                        <?php foreach ($utilisateurs as $utilisateur) : ?>

                            <tr>

                                <td><?php echo $numero++; ?></td>

                                <td><?php echo htmlspecialchars($utilisateur['MAT']); ?></td>

                                <td><?php echo htmlspecialchars($utilisateur['NOM']); ?></td>

                                <td><?php echo htmlspecialchars($utilisateur['PRE']); ?></td>

                                <td><?php echo htmlspecialchars($utilisateur['NOM_DIRECTION']); ?></td>

                                <td><?php echo htmlspecialchars($utilisateur['EMAIL']); ?></td>

                                <td><?php echo htmlspecialchars($utilisateur['LOGIN_AG']); ?></td>

                                <td><?php echo htmlspecialchars($utilisateur['HABILITATION']); ?></td>

                                <td>

                                    <a href="utilisateurs.php?modifier=<?php echo $utilisateur['ID_AG']; ?>#modifier">
                                        Modifier
                                    </a>

                                    <?php if ($utilisateur['ID_AG'] != $_SESSION['ID_AG']) : ?>

                                        |

                                        <form method="POST"
                                              action="supprimer_utilisateur.php"
                                              style="display:inline;"
                                              onsubmit="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?');">

                                            <input type="hidden" name="id"
                                                   value="<?php echo $utilisateur['ID_AG']; ?>">

                                            <button type="submit" class="btn-supprimer">
                                                Supprimer
                                            </button>

                                        </form>

                                    <?php else : ?>

                                        | Compte connecté

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>
                            <td colspan="9">Aucun utilisateur enregistré.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- POP-UP MODIFIER -->
        <?php if (!empty($utilisateurAModifier)) : ?>

            <div id="modifier" class="modal <?php echo $ouvrirModification ? 'ouvert' : ''; ?>">

                <div class="modal-contenu">

                    <a href="utilisateurs.php" class="fermer">&times;</a>

                    <h2>Modifier un utilisateur</h2>
                    <p>Modifiez les informations de l'utilisateur.</p>

                    <!-- MESSAGE D'ERREUR -->
                    <?php if ($typeMessage === "error" && $ouvrirModification) : ?>

                        <p class="message-erreur">
                            <?php echo htmlspecialchars($message); ?>
                        </p>

                    <?php endif; ?>

                    <form method="POST"
                          action="utilisateurs.php?modifier=<?php echo $utilisateurAModifier['ID_AG']; ?>">

                        <label for="id_dir_modif">Direction</label>
                        <select id="id_dir_modif" name="id_dir" required>

                            <?php foreach ($directions as $direction) : ?>

                                <option value="<?php echo $direction['ID_DIR']; ?>"
                                    <?php if ($direction['ID_DIR'] == $utilisateurAModifier['ID_DIR']) echo 'selected'; ?>>

                                    <?php echo htmlspecialchars($direction['LIBELLE']); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <label for="mat_modif">Matricule</label>
                        <input type="text" id="mat_modif" name="mat"
                               value="<?php echo htmlspecialchars($utilisateurAModifier['MAT']); ?>" required>

                        <label for="nom_modif">Nom</label>
                        <input type="text" id="nom_modif" name="nom"
                               value="<?php echo htmlspecialchars($utilisateurAModifier['NOM']); ?>" required>

                        <label for="pre_modif">Prénom</label>
                        <input type="text" id="pre_modif" name="pre"
                               value="<?php echo htmlspecialchars($utilisateurAModifier['PRE']); ?>" required>

                        <label for="email_modif">Email</label>
                        <input type="email" id="email_modif" name="email"
                               value="<?php echo htmlspecialchars($utilisateurAModifier['EMAIL']); ?>" required>

                        <label for="tel_modif">Téléphone (facultatif)</label>
                        <input type="text" id="tel_modif" name="tel"
                               value="<?php echo htmlspecialchars($utilisateurAModifier['TEL']); ?>">

                        <label for="login_modif">Login</label>
                        <input type="text" id="login_modif" name="login"
                               value="<?php echo htmlspecialchars($utilisateurAModifier['LOGIN_AG']); ?>" required>

                        <label for="motpass_modif">Nouveau mot de passe (facultatif)</label>
                        <input type="password" id="motpass_modif" name="motpass">

                        <label class="afficher-motpass">
                            <input type="checkbox" onchange="afficherMotPasse('motpass_modif', this)">
                            Afficher le nouveau mot de passe
                        </label>

                        <label for="habilitation_modif">Rôle</label>
                        <select id="habilitation_modif" name="habilitation" required>

                            <option value="utilisateur"
                                <?php if ($utilisateurAModifier['HABILITATION'] === 'utilisateur') echo 'selected'; ?>>
                                Agent
                            </option>

                            <option value="gestionnaire"
                                <?php if ($utilisateurAModifier['HABILITATION'] === 'gestionnaire') echo 'selected'; ?>>
                                Gestionnaire
                            </option>

                            <option value="administrateur"
                                <?php if ($utilisateurAModifier['HABILITATION'] === 'administrateur') echo 'selected'; ?>>
                                Administrateur
                            </option>

                        </select>

                        <button type="submit" name="modifier_utilisateur">
                            Enregistrer les modifications
                        </button>

                    </form>

                </div>

            </div>

        <?php endif; ?>

    </main>

    <script>
        function afficherMotPasse(idChamp, caseCochee) {

            var champ = document.getElementById(idChamp);

            if (caseCochee.checked) {
                champ.type = "text";
            } else {
                champ.type = "password";
            }
        }
    </script>

</body>
</html>
