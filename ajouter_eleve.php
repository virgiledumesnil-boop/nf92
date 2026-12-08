<?php
// Récupération des données envoyées par ajout_eleve.html
$nom = isset($_POST['nom']) ? $_POST['nom'] : '';
$prenom = isset($_POST['prenom']) ? $_POST['prenom'] : '';
$date_naissance = isset($_POST['date_naissance']) ? $_POST['date_naissance'] : '';

date_default_timezone_set('Europe/Paris');
$date = date('Y-m-d');

$erreur = false;
$erreur_type = false;
$age = null;

// Vérification des champs saisis et de l'âge minimum (15 ans)
if (empty($nom)) {
    $erreur = true;
    $erreur_type = "nom";
} elseif (empty($prenom)) {
    $erreur = true;
    $erreur_type = "prenom";
} elseif (empty($date_naissance)) {
    $erreur = true;
    $erreur_type = "date";
} elseif (strlen($date_naissance) !== 10 || date_create($date_naissance) === false) {
    $erreur = true;
    $erreur_type = "futur2";
} elseif ($date_naissance > $date) {
    $erreur = true;
    $erreur_type = "futur";
} else {
    $age = date_diff(date_create($date_naissance), date_create($date));
    if ($age->y < 15) {
        $erreur = true;
        $erreur_type = "jeune";
    }
}

// On regarde si un élève avec le même nom et prénom existe déjà en base
$homonyme = false;
if (!$erreur) {
    require 'connexion.php';
    $nom_sec = mysqli_real_escape_string($connect, $nom);
    $prenom_sec = mysqli_real_escape_string($connect, $prenom);

    $query = "SELECT * FROM eleves WHERE nom='$nom_sec' AND prenom='$prenom_sec'";
    $result = mysqli_query($connect, $query);
    if (!$result) {
        die("Query failed: $query " . mysqli_error($connect));
    } else {
        if (mysqli_num_rows($result) > 0) {
            $homonyme = true;
        }
    }
    mysqli_close($connect);
}

$insertion_reussie = false;

// S'il n'y a ni erreur ni homonyme, on insère directement l'élève
if (!$erreur && !$homonyme) {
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
?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Ajout d'un élève</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php if ($erreur): ?>
            <h1>Corriger les informations</h1>
            <div class="form-container">
                <form action="ajouter_eleve.php" method="POST">

                    <div class="form-group">
                        <label for="nom">Nom :</label>
                        <input <?php if ($erreur_type == "nom") { echo "class='erreur-champ'"; } ?> type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($nom); ?>" required>
                        <?php if ($erreur_type == "nom") { echo "<span class='texte-erreur'>Veuillez saisir un Nom</span>"; } ?>
                    </div>

                    <div class="form-group">
                        <label for="prenom">Prénom :</label>
                        <input class="<?php if ($erreur_type == "prenom") { echo "erreur-champ"; } ?>" type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($prenom); ?>" required>
                        <?php if ($erreur_type == "prenom") { echo "<span class='texte-erreur'>Veuillez saisir un Prénom</span>"; } ?>
                    </div>

                    <div class="form-group">
                        <label for="date_naissance">Date de naissance :</label>
                        <input class="<?php if ($erreur_type == "date" || $erreur_type == "jeune" || $erreur_type == "futur" || $erreur_type == "futur2") { echo "erreur-champ"; } ?>" type="date" id="date_naissance" name="date_naissance" value="<?php echo htmlspecialchars($date_naissance); ?>" required>
                        <?php if ($erreur_type == "date") { echo "<span class='texte-erreur'>Veuillez saisir une date</span>"; } ?>
                        <?php if ($erreur_type == "jeune") { echo "<span class='texte-erreur'>Il faut avoir plus de 15 ans pour s'inscrire</span>"; } ?>
                        <?php if ($erreur_type == "futur") { echo "<span class='texte-erreur'>Veuillez saisir une date antérieure à aujourd'hui</span>"; } ?>
                        <?php if ($erreur_type == "futur2") { echo "<span class='texte-erreur'>Veuillez saisir une date à 8 chiffres</span>"; } ?>
                    </div>

                    <div class="form-actions">
                        <input type="submit" value="Corriger les informations">
                        <a href="ajout_eleve.html" target="contenu" class="continuer">Abandonner</a>
                    </div>

                </form>
            </div>

        <?php elseif ($homonyme): ?>
            <!-- Homonyme détecté : on transmet les données en champs cachés à valider_eleve.php -->
            <h1>Homonyme détecté</h1>
            <div class="resultat-carte" style="border-left-color: var(--supprime);">
                <p>Un élève portant déjà le nom <strong><?php echo htmlspecialchars($prenom . " " . $nom); ?></strong> existe dans la base de données.</p>
                <p><strong>Date de naissance saisie :</strong> <?php echo htmlspecialchars($date_naissance); ?> (<?php echo $age->y; ?> ans)</p>
                <hr style="border: 0; border-top: 1px solid #e1e4e8; margin: 15px 0;">
                <p style="font-weight: bold;">Souhaitez-vous tout de même enregistrer ce nouvel élève ?</p>

                <form action="valider_eleve.php" method="POST">
                    <input type="hidden" name="nom" value="<?php echo htmlspecialchars($nom); ?>">
                    <input type="hidden" name="prenom" value="<?php echo htmlspecialchars($prenom); ?>">
                    <input type="hidden" name="date_naissance" value="<?php echo htmlspecialchars($date_naissance); ?>">

                    <div class="form-actions">
                        <button type="submit" name="choix" value="oui" class="valider">Oui, confirmer l'ajout</button>
                        <button type="submit" name="choix" value="non" class="continuer">Non, abandonner</button>
                    </div>
                </form>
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
                <p style="color: #457B9D; font-weight: bold;">L'élève a été ajouté avec succès à la base de données.</p>
                <div class="back-home">
                    <a href="ajout_eleve.html" target="contenu" class="valider">Ajouter un autre élève</a>
                    <a href="accueil.html" target="contenu" class="continuer">Retour à l'accueil</a>
                </div>
            </div>

        <?php else: ?>
            <h1>Erreur technique</h1>
            <div class="resultat-carte" style="border-left-color: #E63946;">
                <p>Impossible de se connecter à la base de données ou d'enregistrer l'élève.</p>
                <p>Veuillez contacter l'administrateur.</p>
            </div>
        <?php endif; ?>
    </body>
</html>