<?php
// Récupération de la séance choisie pour passer à la saisie des fautes
date_default_timezone_set('Europe/Paris');

$idseance_form = isset($_POST['seance']) ? intval($_POST['seance']) : '';

$erreur = false;
$notes = false;


if (empty($idseance_form)) {
$erreur = true;
$erreur_type="seance";
}

// On vérifie qu'il y a au moins un élève inscrit à cette séance
if(!$erreur){
    require 'connexion.php';
    $query_inscription = "SELECT * FROM inscription WHERE `idseance`=" . $idseance_form . "";
    $result_inscription = mysqli_query($connect,$query_inscription);
    if (!$result_inscription) {
        die("Query failed: $query_inscription" . mysqli_error($connect));
    } 
    else {
        $inscrits = mysqli_num_rows($result_inscription);
        if($inscrits==0){
            $erreur = TRUE;
            $erreur_type = "pas d'eleves";
        }
        else{
            $notes = true;
        }
    }
    mysqli_close($connect);
}

// Contrôle côté serveur : impossible de noter une séance qui n'a pas encore eu lieu
if(!$erreur){
    require 'connexion.php';
    $query_seance = "SELECT * FROM seances WHERE `idseance`=" . $idseance_form . "";
    $result_seance = mysqli_query($connect,$query_seance);
    if (!$result_seance) {
        die("Query failed: $query_seance" . mysqli_error($connect));
    } 
    else {
        $seance = mysqli_fetch_assoc($result_seance);
        $date_seance = $seance['DateSeance'];
        if($date_seance > date('Y-m-d')){
            $erreur = TRUE;
            $erreur_type = "seance_futur";
        }
    }
    mysqli_close($connect);
}

?>

<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Validation d'une séance</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php if ($erreur): ?>

        <h1>Corriger les informations</h1>

        <div class="form-container">
            <form action="valider_seance.php" method="post">
                <div class="form-group">

                <?php

                date_default_timezone_set('Europe/Paris');
                $date = date('Y-m-d');

                require 'connexion.php';

                $query = "SELECT `idseance`,`DateSeance`,`EffMax`,`Idtheme` FROM seances WHERE 1";
                $resultat = mysqli_query($connect,$query);
                if (!$resultat) {
                    die("Query failed: $query" . mysqli_error($connect));
                } 
                else {
                    echo "<label for='seance'>Séances disponibles :</label>";
                    echo "<select name='seance' size='1' id='seance' class='erreur-champ' required>";
                    while ($row = mysqli_fetch_assoc($resultat)) {

                        $idseance = $row['idseance'];
                        $EffMax = $row['EffMax'];
                        $date_seance = $row['DateSeance'];

                        if ($date_seance <= $date) {

                            $requete_theme = "SELECT `nom` FROM themes WHERE `idtheme` = '" . $row['Idtheme'] . "'";
                            $resultat_theme = mysqli_query($connect,$requete_theme);
                            if (!$resultat_theme) {
                                die("Query failed: $requete_theme" . mysqli_error($connect));
                            } 
                            else {
                                $theme = mysqli_fetch_assoc($resultat_theme);
                                $selected = ($idseance == $idseance_form) ? "selected" : "";
                                echo "<option value='" . $row['idseance'] . "' " . $selected . "> Séance du " . htmlspecialchars($row['DateSeance']) . " sur le theme " . htmlspecialchars($theme['nom']) . "</option>";
                            }
                        }
                        
                    }
                    echo "</select>";
                    if($erreur_type=="pas d'eleves"){echo "<span class='texte-erreur'>Aucun élève n'est inscrit à cette séance</span>";};
                    if($erreur_type=="seance"){echo "<span class='texte-erreur'>Veuillez saisir une séance</span>";};
                    if($erreur_type=="seance_futur"){echo "<span class='texte-erreur'>La séance n'est pas encore passée</span>";}

                    echo "</div>";
                }
                mysqli_close($connect);
                ?>
                <div class="form-actions">
                    <input type="submit" value="Enregistrer">
                    <input type="reset" value="Réinitialiser">
                </div>
            </form>

        </div>
        <?php elseif ($notes): ?>
            <h1>Noter les élèves</h1>
            <div class="form-container">
                <form action="noter_eleves.php" method="post">

                <?php
                require 'connexion.php';

                // Génération d'un champ de saisie par élève inscrit (pré-rempli si déjà noté)
                $query_inscription = "SELECT * FROM inscription WHERE idseance = $idseance_form";
                $result_inscription = mysqli_query($connect, $query_inscription);

                if (!$result_inscription) {
                    die("Query failed: $query_inscription" . mysqli_error($connect));
                } else {
                    echo "<input type='hidden' name='idseance' value='$idseance_form'>";

                    while ($row = mysqli_fetch_assoc($result_inscription)) {
                        $ideleve = $row['ideleve'];
                        $note = ($row['note'] !== null) ? $row['note'] : "";

                        $query_eleve = "SELECT * FROM eleves WHERE ideleve = $ideleve";
                        $result_eleve = mysqli_query($connect, $query_eleve);

                        if (!$result_eleve) {
                            die("Query failed: $query_eleve" . mysqli_error($connect));
                        } else {
                            $eleve = mysqli_fetch_assoc($result_eleve);
                            $prenom = htmlspecialchars($eleve['prenom']);
                            $nom = htmlspecialchars($eleve['nom']);

                            echo "<div class='form-group'>";
                            echo "<label for='note_$ideleve'>Nombres de fautes de $prenom $nom :</label>";
                            echo "<input type='number' id='note_$ideleve' min='0' max='40' name='notes[$ideleve]' value='$note' placeholder='Nombres de fautes (0-40)' required>";
                            echo "</div>";
                        }
                    }
                }
                mysqli_close($connect);
                ?>
                <div class="form-actions">
                    <input type="submit" value="Enregistrer">
                    <input type="reset" value="Réinitialiser">
                </div>
                </form>
            </div>
        <?php else: ?>
            <h1>Erreur technique</h1>
            <div class="resultat-carte" style="border-left-color: #E63946;">
                <p>Impossible de se connecter à la base de données ou de valider la séance.</p>
                <p>Veuillez contacter l'administrateur.</p>
            </div>
        <?php endif; ?>
    </body>
</html>
