<?php
// Récupération des informations transmises en champs cachés par ajouter_eleve.php
$nom = isset($_POST['nom']) ? $_POST['nom'] : '';
$prenom = isset($_POST['prenom']) ? $_POST['prenom'] : '';
$date_naissance = isset($_POST['date_naissance']) ? $_POST['date_naissance'] : '';
$choix = isset($_POST['choix']) ? $_POST['choix'] : '';

date_default_timezone_set('Europe/Paris');
$date = date('Y-m-d');

$abandon = false;
$erreur = false;
$insertion_reussie = false;
$age = null;

// Si l'utilisateur clique sur "Non", on n'enregistre rien en base
if ($choix == "non") {
    $abandon = true;
} elseif ($choix == "oui") {
    // On revérifie les données côté serveur avant d'insérer l'homonyme
    if (empty($nom) || empty($prenom) || empty($date_naissance) || strlen($date_naissance) !== 10 || date_create($date_naissance) === false || $date_naissance > $date) {
        $erreur = true;
    } else {
        $age = date_diff(date_create($date_naissance), date_create($date));
        if ($age->y < 15) {
            $erreur = true;
        }
    }

    // Insertion définitive de l'homonyme dans la table eleves
    if (!$erreur) {
        require 'connexion.php';

        $nom_sec = mysqli_real_escape_string($connect, $nom);
        $prenom_sec = mysqli_real_escape_string($connect, $prenom);
        $date_de_naissance_sec = mysqli_real_escape_string($connect, $date_naissance);

        $query = "INSERT INTO eleves (ideleve, nom, prenom, dateNaiss, dateInscription) VALUES (NULL, '$nom_sec', '$prenom_sec', '$date_de_naissance_sec', '$date')";
        if (mysqli_query($connect, $query)) {
            $insertion_reussie = true;
        }
        mysqli_close($connect);
    }
} else {
    $erreur = true;
}
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Validation d'un élève</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php if ($abandon): ?>
            <h1>Enregistrement annulé</h1>
            <div class="resultat-carte" style="border-left-color: var(--texte-secondaire);">
                <p>L'ajout de l'élève <strong><?php echo htmlspecialchars($prenom . " " . $nom); ?></strong> a bien été abandonné.</p>
                <p>Aucune modification n'a été effectuée dans la base de données.</p>
                <div class="back-home">
                    <a href="ajout_eleve.html" target="contenu" class="valider">Saisir un autre élève</a>
                    <a href="accueil.html" target="contenu" class="continuer">Retour à l'accueil</a>
                </div>
            </div>

        <?php elseif ($insertion_reussie): ?>
            <h1>Opération réussie</h1>
            <div class="resultat-carte">
                <p><strong>Nom :</strong> <?php echo htmlspecialchars($nom); ?></p>
                <p><strong>Prénom :</strong> <?php echo htmlspecialchars($prenom); ?></p>
                <p><strong>Né le :</strong> <?php echo htmlspecialchars($date_naissance); ?></p>
                <p><strong>Âge :</strong> <?php echo $age->y; ?> ans</p>
                <p><strong>Inscrit le :</strong> <?php echo $date; ?></p>
                <hr style="border: 0; border-top: 1px solid #e1e4e8; margin: 15px 0;">
                <p style="color: #457B9D; font-weight: bold;">L'homonyme a été confirmé et ajouté avec succès à la base de données.</p>
                <div class="back-home">
                    <a href="ajout_eleve.html" target="contenu" class="valider">Ajouter un autre élève</a>
                    <a href="accueil.html" target="contenu" class="continuer">Retour à l'accueil</a>
                </div>
            </div>

        <?php else: ?>
            <h1>Erreur technique</h1>
            <div class="resultat-carte" style="border-left-color: #E63946;">
                <p>Données invalides ou impossibilité d'enregistrer l'élève dans la base de données.</p>
                <div class="back-home">
                    <a href="ajout_eleve.html" target="contenu" class="valider">Retour au formulaire</a>
                    <a href="accueil.html" target="contenu" class="continuer">Retour à l'accueil</a>
                </div>
            </div>
        <?php endif; ?>
    </body>
</html>