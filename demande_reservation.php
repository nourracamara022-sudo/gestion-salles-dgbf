

<?php
require_once __DIR__ . '/config/Connexion.php';

$message = "";
$typeMessage = "";

/* TRAITEMENT DE LA DEMANDE PUBLIQUE */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $objet = trim($_POST['objet'] ?? '');
    $type = trim($_POST['type'] ?? '');
    $idSalle = (int) ($_POST['salle'] ?? 0);
    $debut = $_POST['date_debut'] ?? '';
    $fin = $_POST['date_fin'] ?? '';
    $participants = (int) ($_POST['participants'] ?? 0);
    $equipements = trim($_POST['equipements'] ?? '');

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $type === '' ||
        $idSalle <= 0 ||
        $debut === '' ||
        $fin === '' ||
        $participants < 1
    ) {
        $message = "Veuillez renseigner correctement les champs obligatoires.";
        $typeMessage = "erreur";

    } else {

        $debutSQL = str_replace('T', ' ', $debut) . ':00';
        $finSQL = str_replace('T', ' ', $fin) . ':00';

        if (strtotime($finSQL) <= strtotime($debutSQL)) {

            $message = "La date et l'heure de fin doivent être postérieures au début.";
            $typeMessage = "erreur";

        } else {

            try {

                /* Vérification de la salle et de sa capacité */
                $reqSalle = $connexion->prepare("
                    SELECT ID_SAL, CODE, CAPACITE
                    FROM salle
                    WHERE ID_SAL = :salle
                    AND CAPACITE >= :participants
                ");

                $reqSalle->execute(array(
                    ':salle' => $idSalle,
                    ':participants' => $participants
                ));

                $salle = $reqSalle->fetch(PDO::FETCH_ASSOC);

                if (!$salle) {

                $message = "Capacité insuffisante.";
                $typeMessage = "erreur";

                } else {

                    /* Vérification de la disponibilité */
                    $reqDisponibilite = $connexion->prepare("
                     SELECT COUNT(*)
                    FROM reservation r
                    LEFT JOIN statut st
                    ON st.ID_STATUT = r.ID_STATUT
                    WHERE r.ID_SAL = :salle
                    AND (st.CODE IS    NULL OR st.CODE <> 'S2')
                    AND r.DATD < :fin
                    AND r.DATF > DATE_SUB(:debut, INTERVAL 2 MINUTE)
                    ");

                    $reqDisponibilite->execute(array(
                        ':salle' => $idSalle,
                        ':debut' => $debutSQL,
                        ':fin' => $finSQL
                    ));

                    $occupation = (int) $reqDisponibilite->fetchColumn();

                    if ($occupation > 0) {

                        $message = "La salle choisie n'est pas disponible pour ce créneau.";
                        $typeMessage = "erreur";

                    } else {

                        /* Récupération du statut S3 */
                        $reqStatut = $connexion->prepare("
                            SELECT ID_STATUT
                            FROM statut
                            WHERE CODE = 'S3'
                            LIMIT 1
                        ");

                        $reqStatut->execute();
                        $statut = $reqStatut->fetch(PDO::FETCH_ASSOC);

                        if (!$statut) {

                            $message = "Le statut EN ATTENTE DE CONFIRMATION est introuvable.";
                            $typeMessage = "erreur";

                        } else {

                            /* Enregistrement de la demande */
                            $insertion = $connexion->prepare("
                                INSERT INTO reservation (
                                    ID_STATUT,
                                    ID_AG,
                                    ID_SAL,
                                    DATD,
                                    DATF,
                                    NBR_PARTICIPANTS,
                                    TYPE_RES,
                                    OBJET,
                                    EMAIL_DEMANDEUR,
                                    EQUIPEMENTS
                                )
                                VALUES (
                                    :statut,
                                    NULL,
                                    :salle,
                                    :debut,
                                    :fin,
                                    :participants,
                                    :type,
                                    :objet,
                                    :email,
                                    :equipements
                                )
                            ");

                            $insertion->execute(array(
                                ':statut' => $statut['ID_STATUT'],
                                ':salle' => $idSalle,
                                ':debut' => $debutSQL,
                                ':fin' => $finSQL,
                                ':participants' => $participants,
                                ':type' => $type,
                                ':objet' => $objet,
                                ':email' => $email,
                                ':equipements' => $equipements
                            ));

                            $message = "Votre demande pour la salle "
                                . $salle['CODE']
                                . " a été enregistrée avec succès. Elle est en attente de traitement.";

                            $typeMessage = "succes";
                        }
                    }
                }

            } catch (PDOException $e) {

                $message = "Une erreur est survenue lors de l'enregistrement de votre demande.";
                $typeMessage = "erreur";
            }
        }
    }
}

/* RÉCUPÉRATION DES SALLES */
$requete = "SELECT ID_SAL, CODE, LIBELLE, CAPACITE
            FROM salle
            ORDER BY LIBELLE";

$stmt = $connexion->prepare($requete);
$stmt->execute();
$salles = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Demande de réservation - DGBF</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #eef3f8;
            color: #263445;
            padding: 30px 15px;
        }

        .conteneur {
            width: 100%;
            max-width: 750px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.10);
        }

        .entete {
            text-align: center;
            margin-bottom: 30px;
        }

        .entete h2 {
            color: #17365d;
            margin-bottom: 10px;
        }

        .entete p {
            color: #667788;
        }

        .ligne {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .champ {
            margin-bottom: 20px;
        }

        .champ label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .champ input,
        .champ select,
        .champ textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5df;
            border-radius: 5px;
            font-size: 14px;
            outline: none;
            font-family: Arial, sans-serif;
        }

        .champ input:focus,
        .champ select:focus,
        .champ textarea:focus {
            border-color: #315982;
        }

        .actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 25px;
        }

        .btn-demande {
            background: #17365d;
            color: white;
            padding: 13px 22px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-demande:hover {
            background: #315982;
        }

        .btn-connexion {
            color: #17365d;
            text-decoration: none;
            font-weight: bold;
        }

        .btn-connexion:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .ligne {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .actions {
                flex-direction: column;
                align-items: stretch;
            }

            .btn-demande {
                width: 100%;
            }

            .btn-connexion {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="conteneur">

    <div class="entete">
        <h2>Demande de réservation</h2>
        <p>Direction Générale du Budget et des Finances</p>
    </div>

<?php if ($message !== "") : ?>
    <div style="
        padding: 12px;
        margin-bottom: 20px;
        border-radius: 5px;
        background: <?= $typeMessage === 'succes' ? '#d4edda' : '#f8d7da' ?>;
        color: <?= $typeMessage === 'succes' ? '#155724' : '#721c24' ?>;
    ">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>


    <form method="POST" action="">

        <!-- Adresse e-mail -->
        <div class="champ">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email"
                   placeholder="Votre adresse e-mail" required>
        </div>

        <!-- Objet de la réunion facultatif -->
        <div class="champ">
            <label for="objet">Objet de la réunion (facultatif)</label>
            <textarea id="objet" name="objet" rows="3"
                      placeholder="Précisez l'objet de la réunion"></textarea>
        </div>

        <!-- Type de réservation -->
        <div class="champ">
    <label for="type">Type de réservation</label>

    <select id="type" name="type" required>
        <option value="">-- Sélectionner un type --</option>
        <option value="Réunion">Réunion</option>
        <option value="Formation">Formation</option>
        <option value="Conférence">Conférence</option>
        <option value="Atelier">Atelier</option>
        <option value="Autre">Autre</option>
    </select>
</div>
        <!-- Salle souhaitée -->
        <div class="champ">
            <label for="salle">Salle souhaitée</label>
            <select id="salle" name="salle" required>
                <option value="">-- Sélectionner une salle --</option>

                <?php foreach ($salles as $salle) { ?>
                    <option value="<?php echo htmlspecialchars($salle['ID_SAL']); ?>">
                        <?php echo htmlspecialchars($salle['LIBELLE']); ?>
                        - Capacité :
                        <?php echo htmlspecialchars($salle['CAPACITE']); ?>
                        personnes
                    </option>
                <?php } ?>

            </select>
        </div>

        <!-- Dates et heures -->
        <div class="ligne">

            <div class="champ">
                <label for="date_debut">Date et heure de début</label>
                <input type="datetime-local" id="date_debut"
                       name="date_debut" required>
            </div>

            <div class="champ">
                <label for="date_fin">Date et heure de fin</label>
                <input type="datetime-local" id="date_fin"
                       name="date_fin" required>
            </div>

        </div>

        <!-- Nombre de participants -->
        <div class="champ">
            <label for="participants">Nombre de participants</label>
            <input type="number" id="participants"
                   name="participants" min="1"
                   placeholder="Nombre de participants" required>
        </div>

        <!-- Équipements souhaités -->
       <div class="champ">
    <label for="equipements">Équipements souhaités (facultatif)</label>

    <textarea id="equipements"
              name="equipements"
              rows="4"
              placeholder="Exemple : Vidéoprojecteur, ordinateur, sonorisation, tableau..."></textarea>
</div>
        <!-- Boutons -->
        <div class="actions">

            <button type="submit" class="btn-demande">
                Envoyer la demande 
            </button>

            <a href="index.php" class="btn-connexion">
                Connexion
            </a>

        </div>

    </form>

</div>

</body>
</html>
