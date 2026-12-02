


<?php
session_start();
if (!isset($_SESSION['ID_AG']) || $_SESSION['HABILITATION'] !== 'gestionnaire') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../config/Connexion.php';

$message = "";
$typeMessage = "";

/* TRAITEMENT DU FORMULAIRE */
if (isset($_POST['soumettre'])) {

    $objet = trim($_POST['objet']);
    $type = $_POST['type_demande'];
    $debut = $_POST['debut'];
    $fin = $_POST['fin'];
    $participants = (int) $_POST['participants'];

    $idAgent = isset($_SESSION['ID_AG'])
        ? (int) $_SESSION['ID_AG']
        : 0;

    $typesAutorises = array(
        'reunion',
        'formation',
        'atelier',
        'autre'
    );

    if ($idAgent <= 0) {
        $message = "Votre session a expiré. Veuillez vous reconnecter.";
        $typeMessage = "erreur";

    } elseif (
        $objet === "" ||
        !in_array($type, $typesAutorises, true) ||
        $participants < 1 ||
        $debut === "" ||
        $fin === ""
    ) {
        $message = "Veuillez remplir correctement tous les champs obligatoires.";
        $typeMessage = "erreur";

    } else {

        $debutSQL = str_replace('T', ' ', $debut) . ':00';
        $finSQL = str_replace('T', ' ', $fin) . ':00';

        if (strtotime($finSQL) <= strtotime($debutSQL)) {

            $message = "La date et l'heure de fin doivent être postérieures au début.";
            $typeMessage = "erreur";

        } else {

            try {

                /* Récupération du statut EN ATTENTE DE CONFIRMATION */
                $reqStatut = $connexion->prepare("
                    SELECT ID_STATUT
                    FROM statut
                    WHERE CODE = 'S3'
                    LIMIT 1
                ");

                $reqStatut->execute();
                $statut = $reqStatut->fetch(PDO::FETCH_ASSOC);

                if (!$statut) {

                    $message = "Le statut de confirmation est introuvable.";
                    $typeMessage = "erreur";

                } else {

                    /* Recherche d'une salle disponible et adaptée */
                    $reqSalle = $connexion->prepare("
                        SELECT s.ID_SAL, s.CODE
                        FROM salle s
                        WHERE s.CAPACITE >= :participants

                        AND NOT EXISTS (
                            SELECT 1
                            FROM reservation r
                            LEFT JOIN statut st
                                ON r.ID_STATUT = st.ID_STATUT

                            WHERE r.ID_SAL = s.ID_SAL

                            AND (st.CODE IS NULL OR st.CODE <> 'S2')

                            AND r.DATD < :fin
                           AND r.DATF > DATE_SUB(:debut, INTERVAL 2 MINUTE)         
                        )

                        ORDER BY s.CAPACITE ASC
                        LIMIT 1
                    ");

                    $reqSalle->execute(array(
                        ':participants' => $participants,
                        ':debut' => $debutSQL,
                        ':fin' => $finSQL
                    ));

                    $salle = $reqSalle->fetch(PDO::FETCH_ASSOC);

                    if (!$salle) {

                        $message = "Aucune salle adaptée et disponible pour ce créneau.";
                        $typeMessage = "erreur";

                    } else {

                        /* Enregistrement de la demande */
                        $reqInsertion = $connexion->prepare("
                            INSERT INTO reservation (
                                ID_STATUT,
                                ID_AG,
                                ID_SAL,
                                DATD,
                                DATF,
                                NBR_PARTICIPANTS,
                                TYPE_RES,
                                OBJET
                            )
                            VALUES (
                                :statut,
                                :agent,
                                :salle,
                                :debut,
                                :fin,
                                :participants,
                                :type,
                                :objet
                            )
                        ");

                        $reqInsertion->execute(array(
                            ':statut' => $statut['ID_STATUT'],
                            ':agent' => $idAgent,
                            ':salle' => $salle['ID_SAL'],
                            ':debut' => $debutSQL,
                            ':fin' => $finSQL,
                            ':participants' => $participants,
                            ':type' => $type,
                            ':objet' => $objet
                        ));

                        $message = "Demande enregistrée. Salle proposée : "
                            . $salle['CODE']
                            . ". En attente de confirmation.";

                        $typeMessage = "succes";
                    }
                }

            } catch (PDOException $e) {

                $message = "Une erreur est survenue : " . $e->getMessage();
                $typeMessage = "erreur";
            }
        }
    }
}

/* GESTION DES CONFIRMATIONS ET DES REFUS */

/* Récupération des identifiants des statuts */
$reqStatuts = $connexion->query("
    SELECT CODE, ID_STATUT
    FROM statut
    WHERE CODE IN ('S2', 'S3', 'S4')
");

$listeStatuts = $reqStatuts->fetchAll(PDO::FETCH_KEY_PAIR);

/* Annulation automatique des demandes après 5 minutes */
if (
    isset($listeStatuts['S2']) &&
    isset($listeStatuts['S3'])
) {
    $expiration = $connexion->prepare("
        UPDATE reservation
        SET ID_STATUT = :annule
        WHERE ID_STATUT = :attente
        AND DATE_DEMANDE <= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
    ");

    $expiration->execute(array(
        ':annule' => $listeStatuts['S2'],
        ':attente' => $listeStatuts['S3']
    ));
}

/* Traitement des boutons Confirmer et Refuser */

/* TRAITEMENT DES BOUTONS CONFIRMER ET REFUSER */

if (
    isset($_POST['action_demande']) &&
    isset($_POST['id_reservation'])
) {

    $idReservation = (int) $_POST['id_reservation'];
    $idAgent = (int) $_SESSION['ID_AG'];
    $action = $_POST['action_demande'];

    if (
        isset($listeStatuts['S2']) &&
        isset($listeStatuts['S3']) &&
        isset($listeStatuts['S4'])
    ) {

        /* Vérifier que la salle est affectée au gestionnaire connecté */
        $verification = $connexion->prepare("
            SELECT r.ID_RES, r.ID_STATUT
            FROM reservation r
            INNER JOIN gerer g
                ON g.ID_SAL = r.ID_SAL
            WHERE r.ID_RES = :id
            AND g.ID_AG = :agent
        ");

        $verification->execute(array(
            ':id' => $idReservation,
            ':agent' => $idAgent
        ));

        $demande = $verification->fetch(PDO::FETCH_ASSOC);

        if (!$demande) {

            $message = "Demande introuvable ou accès non autorisé.";
            $typeMessage = "erreur";

        } elseif (
            (int) $demande['ID_STATUT'] !== (int) $listeStatuts['S3']
        ) {

            $message = "Cette demande n'est plus en attente de confirmation.";
            $typeMessage = "erreur";

        } elseif ($action === 'confirmer') {

            $confirmation = $connexion->prepare("
                UPDATE reservation
                SET ID_STATUT = :confirme
                WHERE ID_RES = :id
                AND ID_STATUT = :attente
                AND DATE_DEMANDE > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                AND EXISTS (
                    SELECT 1
                    FROM gerer g
                    WHERE g.ID_SAL = reservation.ID_SAL
                    AND g.ID_AG = :agent
                )
            ");

            $confirmation->execute(array(
                ':confirme' => $listeStatuts['S4'],
                ':id' => $idReservation,
                ':attente' => $listeStatuts['S3'],
                ':agent' => $idAgent
            ));

            if ($confirmation->rowCount() > 0) {
                $message = "La réservation a été confirmée avec succès.";
                $typeMessage = "succes";
            } else {
                $message = "Le délai de confirmation est dépassé ou la demande n'est plus disponible.";
                $typeMessage = "erreur";
            }

        } elseif ($action === 'refuser') {

            $refus = $connexion->prepare("
                UPDATE reservation
                SET ID_STATUT = :annule
                WHERE ID_RES = :id
                AND ID_STATUT = :attente
                AND EXISTS (
                    SELECT 1
                    FROM gerer g
                    WHERE g.ID_SAL = reservation.ID_SAL
                    AND g.ID_AG = :agent
                )
            ");

            $refus->execute(array(
                ':annule' => $listeStatuts['S2'],
                ':id' => $idReservation,
                ':attente' => $listeStatuts['S3'],
                ':agent' => $idAgent
            ));

            if ($refus->rowCount() > 0) {
                $message = "La demande a été refusée avec succès.";
                $typeMessage = "succes";
            } else {
                $message = "Impossible de refuser cette demande.";
                $typeMessage = "erreur";
            }
        }
    }
}

/* 
/* 
/* RÉCUPÉRATION DES RÉSERVATIONS DU GESTIONNAIRE */

$idGestionnaire = (int) $_SESSION['ID_AG'];

$requete = $connexion->prepare("
    SELECT
        r.ID_RES,
        r.ID_AG,
        r.OBJET,
        r.TYPE_RES,
        r.DATD,
        r.DATF,
        r.NBR_PARTICIPANTS,
        r.DATE_DEMANDE,
        r.ID_STATUT,
        r.EMAIL_DEMANDEUR,
        r.EQUIPEMENTS,
        st.LIBELLE AS STATUT,
        s.CODE AS CODE_SALLE,
        s.LIBELLE AS SALLE,
        req.MAT AS MATRICULE_REQUERANT,
        COALESCE(
            CONCAT(req.NOM, ' ', req.PRE),
            r.EMAIL_DEMANDEUR
        ) AS REQUERANT,
        gest.MAT AS MATRICULE_GESTIONNAIRE,
        CONCAT(gest.NOM, ' ', gest.PRE) AS GESTIONNAIRE

    FROM reservation r

    INNER JOIN salle s
        ON s.ID_SAL = r.ID_SAL

    INNER JOIN gerer g
        ON g.ID_SAL = r.ID_SAL

    INNER JOIN agent gest
        ON gest.ID_AG = g.ID_AG

    LEFT JOIN agent req
        ON req.ID_AG = r.ID_AG

    INNER JOIN statut st
        ON st.ID_STATUT = r.ID_STATUT

    WHERE g.ID_AG = :gestionnaire

    ORDER BY r.DATE_DEMANDE DESC
");

$requete->execute(array(
    ':gestionnaire' => $idGestionnaire
));

$reservations = $requete->fetchAll(PDO::FETCH_ASSOC);

?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestion des réservations</title>

    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/reservations.css">
</head>

<body>

<main class="page-reservation">

    <!-- ENTETE -->
    <div class="entete-reservation">

        <h1>Gestion des réservations</h1>

        <button type="button"
                class="btn-nouvelle-demande"
                onclick="ouvrirDemande()">
            + Nouvelle demande
        </button>

    </div>
    <?php if ($message !== "") : ?>
    <div style="padding:12px; margin:15px 0;
        background:<?= $typeMessage === 'succes' ? '#d4edda' : '#f8d7da' ?>;
        color:<?= $typeMessage === 'succes' ? '#155724' : '#721c24' ?>;
        border-radius:5px;">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- TABLEAU DES RESERVATIONS -->
<div class="conteneur-table-reservation">
    <table class="table-reservation">
        <thead>
            <tr>
             <thead>
    <tr>
        <th>N°</th>
        <th>Objet de la réunion</th>
        <th>Type</th>
        <th>Date début</th>
        <th>Heure début</th>
        <th>Date fin</th>
        <th>Heure fin</th>
        <th>Participants</th>
        <th>Requérant</th>
        <th>Statut</th>
        <th>Actions</th>
    </tr>
</thead>
            </tr>
        </thead>

       <tbody>
    <?php if (!empty($reservations)) : ?>
        <?php $numero = 1; ?>
        <?php foreach ($reservations as $reservation) : ?>
            <tr>
                <td><?= $numero++ ?></td>

               <td>
    <?= htmlspecialchars($reservation['OBJET'] ?? '') ?>
</td>

                <td>
                    <?= htmlspecialchars($reservation['TYPE_RES'] ?? '') ?>
                </td>

                <!-- Date de début -->
                <td>
                 <?= date('d/m/Y', strtotime($reservation['DATD'])) ?>
                </td>

<!-- Heure de début -->
                <td>
                <?= date('H:i', strtotime($reservation['DATD'])) ?>
                </td>

<!-- Date de fin -->
                <td>
                <?= date('d/m/Y', strtotime($reservation['DATF'])) ?>
                </td>

<!-- Heure de fin -->
                <td>
                <?= date('H:i', strtotime($reservation['DATF'])) ?>
                </td>

                <td>
                    <?= htmlspecialchars($reservation['NBR_PARTICIPANTS'] ?? '—') ?>
                </td>

                <td>
                <?= htmlspecialchars($reservation['REQUERANT'] ?? '—') ?>
                </td>

                <td>
                    <?= htmlspecialchars($reservation['STATUT'] ?? 'Inconnu') ?>
                </td>

                
<td>
    <<?php if (
    (int)$reservation['ID_STATUT'] === (int)($listeStatuts['S3'] ?? 0)
) : ?>
        <form method="POST" action="reservations.php">

            <input type="hidden"
                   name="id_reservation"
                   value="<?= (int)$reservation['ID_RES'] ?>">

            <button type="submit"
                    name="action_demande"
                    value="confirmer">
                Confirmer
            </button>

            <button type="submit"
                    name="action_demande"
                    value="refuser">
                Refuser
            </button>

        </form>

    <?php elseif (
        (int)$reservation['ID_STATUT'] === (int)($listeStatuts['S3'] ?? 0)
    ) : ?>

        En attente de confirmation

    <?php else : ?>

        —

    <?php endif; ?>
</td>

            </tr>
        <?php endforeach; ?>

    <?php else : ?>
        <tr>
          <td colspan="11" class="table-vide">
                Aucune réservation enregistrée pour le moment.
            </td>
        </tr>
    <?php endif; ?>
</tbody>
    </table>
</div>


    <!-- POP-UP NOUVELLE DEMANDE -->
    <div id="popupDemande" class="modal-reservation">

        <div class="contenu-modal-reservation">

            <!-- ENTETE DU POP-UP -->
            <div class="entete-modal">

                <div>
                    <h2>Nouvelle demande</h2>
                    <p>Veuillez renseigner les informations de la réunion.</p>
                </div>

                <button type="button"
                        class="btn-fermer"
                        onclick="fermerDemande()">
                    &times;
                </button>

            </div>

            <!-- FORMULAIRE -->
            <form method="POST" action="reservations.php">

                <div class="grille-formulaire">

                    <!-- OBJET -->
                    <div class="champ-reservation champ-plein">

                        <label for="objet">Objet de la réunion</label>

                        <input type="text"
                               id="objet"
                               name="objet"
                               placeholder="Ex : Réunion de travail"
                               required>

                    </div>

                    <!-- TYPE -->
                    <div class="champ-reservation champ-plein">

                        <label for="type_demande">Type de demande</label>

                        <select id="type_demande"
                                name="type_demande"
                                required>

                            <option value="">Sélectionner un type</option>
                            <option value="reunion">Réunion</option>
                            <option value="formation">Formation</option>
                            <option value="atelier">Atelier</option>
                            <option value="autre">Autre</option>

                        </select>

                    </div>

                    <!-- DATE DE DEBUT -->
                    <div class="champ-reservation">

                        <label for="debut">Date et heure de début</label>

                        <input type="datetime-local"
                               id="debut"
                               name="debut"
                               required>

                    </div>

                    <!-- DATE DE FIN -->
                    <div class="champ-reservation">

                        <label for="fin">Date et heure de fin</label>

                        <input type="datetime-local"
                               id="fin"
                               name="fin"
                               required>

                    </div>

                    <!-- PARTICIPANTS -->
                    <div class="champ-reservation">

                        <label for="participants">Nombre de participants</label>

                        <input type="number"
                               id="participants"
                               name="participants"
                               min="1"
                               placeholder="Ex : 20"
                               required>

                    </div>

                    <!-- EQUIPEMENTS -->
                    <div class="champ-reservation">

                        <label for="equipements">Équipements souhaités</label>

                        <input type="text"
                               id="equipements"
                               name="equipements"
                               placeholder="Ex : Vidéoprojecteur">

                    </div>

                </div>

                <!-- BOUTONS -->
                <div class="pied-modal">

                    <button type="button"
                            class="btn-annuler-reservation"
                            onclick="fermerDemande()">
                        Annuler
                    </button>

                    <button type="submit"
                            name="soumettre"
                            class="btn-soumettre-reservation">
                        Soumettre la demande
                    </button>

                </div>

            </form>

        </div>

    </div>

</main>

<!-- JAVASCRIPT -->
<script>

    function ouvrirDemande() {
        document.getElementById("popupDemande").style.display = "flex";
    }

    function fermerDemande() {
        document.getElementById("popupDemande").style.display = "none";
    }

    // Fermer en cliquant sur le fond
    document.getElementById("popupDemande").addEventListener("click", function(e) {

        if (e.target === this) {
            fermerDemande();
        }

    });

</script>

</body>
</html>
