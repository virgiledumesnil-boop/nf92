<?php
// Récupération de la séance et du tableau associatif notes[ideleve] => nb_fautes
date_default_timezone_set('Europe/Paris');
$date_actuelle = date('Y-m-d');

$idseance = isset($_POST['idseance']) ? intval($_POST['idseance']) : 0;
$notes = isset($_POST['notes']) && is_array($_POST['notes'])? $_POST['notes'] : [];

$erreur = false;
$erreur_type = "";
$erreurs_eleves = [];
$mise_a_jour_reussie = false;


if ($idseance <= 0 || empty($notes)) {
    $erreur = true;
}

// Vérification que chaque nombre de fautes est bien un nombre entre 0 et 40
if (!$erreur) {
    foreach ($notes as $ideleve => $note) {
        if ($note === '' || !is_numeric($note) || $note < 0 || $note > 40) {
            $erreur = true;
            $erreurs_eleves[] = intval($ideleve);
        }
    }
}

// On s'assure que la séance existe et qu'elle a déjà eu lieu avant d'enregistrer les notes
if(!$erreur){
    require 'connexion.php';
    $query_seance = "SELECT * FROM seances WHERE `idseance`=" . $idseance . "";
    $result_seance = mysqli_query($connect,$query_seance);
    if (!$result_seance) {
        die("Query failed: $query_seance" . mysqli_error($connect));
    } 
    else {
        if(mysqli_num_rows($result_seance) != 0){
            $seance = mysqli_fetch_assoc($result_seance);
            $date_seance = $seance['DateSeance'];            
            if($date_seance > $date_actuelle){
                $erreur = true;
                $erreur_type = "seance_futur";
            }
        }
        else{
            $erreur = true;
            $erreur_type = "seance_inexistante";
        }
    }
    mysqli_close($connect);
}

// Mise à jour des notes dans la table inscription (une requête UPDATE par élève)
if (!$erreur) {
    require 'connexion.php';

    $tout_ok = true;
    foreach ($notes as $ideleve => $note) {
        $ideleve_sec = intval($ideleve);
        $note_sec = intval($note);

        $query = "UPDATE inscription SET note = $note_sec WHERE idseance = $idseance AND ideleve = $ideleve_sec";
        if (!mysqli_query($connect, $query)) {
            $tout_ok = false;
        }
    }
    if ($tout_ok) {
        $mise_a_jour_reussie = true;
    }
    mysqli_close($connect);
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Enregistrement des notes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php if ($erreur && $idseance > 0 && !empty($notes)): ?>
        <h1>Corriger les notes</h1>
        <div class="form-container">
            <form action="noter_eleves.php" method="post">
                <input type="hidden" name="idseance" value="<?php echo $idseance; ?>">

                <?php
                require 'connexion.php';
                foreach ($notes as $ideleve => $note_saisie) {
                    $ideleve_sec = intval($ideleve);
                    $query_eleve = "SELECT prenom, nom FROM eleves WHERE ideleve = $ideleve_sec";
                    $res = mysqli_query($connect, $query_eleve);
                    if (!$res) {
                        die("Query failed: $query_eleve " . mysqli_error($connect));
                    }
                    $eleve = mysqli_fetch_assoc($res);

                    $a_une_erreur = in_array($ideleve_sec, $erreurs_eleves);
                    $classe_input = $a_une_erreur ? "class='erreur-champ'" : "";

                    echo "<div class='form-group'>";
                    echo "<label for='note_$ideleve_sec'>Nombres de fautes de " . htmlspecialchars($eleve['prenom'] . " " . $eleve['nom']) . " :</label>";
                    echo "<input type='number' id='note_$ideleve_sec' name='notes[$ideleve_sec]' min='0' max='40' value='" . htmlspecialchars($note_saisie) . "' $classe_input required>";
                    if ($a_une_erreur) {echo "<span class='texte-erreur'>Les nombres de fautes doivent être compris entre 0 et 40.</span>";}
                    echo "</div>";
                }
                mysqli_close($connect);

                if ($erreur_type == "seance_futur"){echo "<span class='texte-erreur'>La séance n'est pas encore passée.</span>";}
                if ($erreur_type == "seance_inexistante"){echo "<span class='texte-erreur'>La séance n'existe pas.</span>";}
                ?>

                <div class="form-actions">
                    <input type="submit" value="Corriger les notes">
                </div>
            </form>
        </div>

    <?php elseif ($mise_a_jour_reussie): ?>
        <h1>Opération réussie</h1>
        <div class="resultat-carte">
            <p style="color: #457B9D; font-weight: bold;">Toutes les notes ont été enregistrées avec succès :</p>
            <hr style="border: 0; border-top: 1px solid #e1e4e8; margin: 15px 0;">
            <?php
            // Récapitulatif des fautes enregistrées pour chaque élève
            require 'connexion.php';
            foreach ($notes as $ideleve => $note) {
                $ideleve_sec = intval($ideleve);
                $query_eleve = "SELECT prenom, nom FROM eleves WHERE ideleve = $ideleve_sec";
                $res = mysqli_query($connect, $query_eleve);
                if (!$res) {
                    die("Query failed: $query_eleve " . mysqli_error($connect));
                }
                $eleve = mysqli_fetch_assoc($res);
                echo "<p><strong>" . htmlspecialchars($eleve['prenom'] . " " . $eleve['nom']) . " :</strong> " . intval($note) . " fautes / 40</p>";
            }
            mysqli_close($connect);
            ?>
            <div class="back-home">
                <a href="validation_seance.php" target="contenu" class="valider">Noter une autre séance</a>
                <a href="accueil.html" target="contenu" class="continuer">Retour à l'accueil</a>
            </div>
        </div>

    <?php else: ?>
        <h1>Erreur technique</h1>
        <div class="resultat-carte" style="border-left-color: #E63946;">
            <p>Impossible d'enregistrer les notes ou données manquantes.</p>
        </div>
    <?php endif; ?>

</body>
</html>
