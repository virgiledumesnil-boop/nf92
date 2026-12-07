<?php
// Vérifications préalables : au moins un élève, au moins une séance, et au moins une séance future avec de la place
$erreur = false;
require 'connexion.php';
$requete = "SELECT * FROM eleves WHERE 1";
$resultat = mysqli_query($connect,$requete);
date_default_timezone_set('Europe/Paris');
$date = date('Y-m-d');
if (!$resultat) {
    die("Query failed: $requete" . mysqli_error($connect));
} 
else {
    $resultats = mysqli_num_rows($resultat);
    if($resultats == 0){
        $erreur = true;
        $erreur_type = "aucun_eleve";
    }
}

if(!$erreur){
    $requete = "SELECT * FROM seances WHERE 1";
    $resultat = mysqli_query($connect,$requete);
    if (!$resultat) {
        die("Query failed: $requete" . mysqli_error($connect));
    } 
    else {
        $resultats = mysqli_num_rows($resultat);
        if($resultats == 0){
            $erreur = true;
            $erreur_type = "aucune_seance";
        }
    }
}

// On regarde s'il reste au moins une séance à venir qui n'est pas complète
if(!$erreur){
    $seances_libres = [];
    $requete = "SELECT * FROM seances WHERE DateSeance >= '$date'";
    $resultat = mysqli_query($connect,$requete);
    if (!$resultat) {
        die("Query failed: $requete" . mysqli_error($connect));
    } 
    else {
        while($row = mysqli_fetch_assoc($resultat)){
            $idseance = $row['idseance'];
            $EffMax = $row['EffMax'];

            $query_seance = "SELECT * FROM inscription WHERE idseance=$idseance";
            $result_seance = mysqli_query($connect,$query_seance);
            if (!$result_seance) {
                die("Query failed: $query_seance " . mysqli_error($connect));
            }
            $nb_inscrit = mysqli_num_rows($result_seance);
            if($nb_inscrit < $EffMax){
                $seances_libres[] = $row;
            }
        }
        if(count($seances_libres) == 0){
            $erreur = true;
            $erreur_type = "aucune_seance_libres";
        }
    }
}
mysqli_close($connect);
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Inscrire un élève</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>

        <?php if ($erreur): ?>
            <h1>Corriger les informations</h1>
            <div class="form-container">
                <?php
                if ($erreur_type == "aucun_eleve") {echo "<p class='texte-erreur'>Aucun élève à inscrire.</p>";}
                elseif ($erreur_type == "aucune_seance") {echo "<p class='texte-erreur'>Aucune séance disponible.</p>";}
                elseif ($erreur_type == "aucune_seance_libres") {echo "<p class='texte-erreur'>Aucune séance libre disponible.</p>";}
                ?>
            </div>
        <?php else: ?>
            <h1>Inscrire un élève à une séance</h1>
            <div class="form-container">
                <form action="inscrire_eleve.php" method="post">
                    <div class="form-group">

                    <?php

                    date_default_timezone_set('Europe/Paris');
                    $date = date('Y-m-d');

                    require 'connexion.php';

                    // Liste déroulante de tous les élèves
                    $requete = "SELECT `ideleve`,`nom`,`prenom`,`dateNaiss`,`dateInscription` FROM eleves WHERE 1";
                    $resultat = mysqli_query($connect,$requete);
                    if (!$resultat) {
                        die("Query failed: $requete" . mysqli_error($connect));
                    } 
                    else {
                        echo "<label for='eleve'>Élèves disponibles :</label>";
                        echo "<select name='eleve' size='1' required>";
                        while ($row = mysqli_fetch_assoc($resultat)) {
                            echo "<option value='" . $row['ideleve'] . "'>" . htmlspecialchars($row['prenom']) . " " . htmlspecialchars($row['nom']) . " né(e) le " . htmlspecialchars($row['dateNaiss']) . " inscrit(e) le " . htmlspecialchars($row['dateInscription']) . "</option>";
                            
                        }
                        echo "</select>";
                        echo "</div>
                                <div class='form-group'>";
                    }

                    // Liste déroulante des séances futures ayant encore des places disponibles
                    $query = "SELECT `idseance`,`DateSeance`,`EffMax`,`Idtheme` FROM seances WHERE 1";
                    $resultat = mysqli_query($connect,$query);
                    if (!$resultat) {
                        die("Query failed: $query" . mysqli_error($connect));
                    } 
                    else {
                        echo "<label for='seance'>Séances disponibles :</label>";
                        echo "<select name='seance' size='1' required>";
                        while ($row = mysqli_fetch_assoc($resultat)) {

                            $idseance = $row['idseance'];
                            $EffMax = $row['EffMax'];
                            $date_seance = $row['DateSeance'];

                            $query_seance = "SELECT * FROM inscription WHERE `idseance` = $idseance";
                            $result_seance = mysqli_query($connect,$query_seance);
                            if (!$result_seance) {
                                die("Query failed: $query_seance" . mysqli_error($connect));
                            } 
                            else {
                                $nb_inscrit = mysqli_num_rows($result_seance);
                                $places_restantes = $EffMax - $nb_inscrit;

                                if (($nb_inscrit < $EffMax) && ($date_seance>=$date)) {

                                    $requete_theme = "SELECT `nom` FROM themes WHERE `idtheme` = '" . $row['Idtheme'] . "'";
                                    $resultat_theme = mysqli_query($connect,$requete_theme);
                                    if (!$resultat_theme) {
                                        die("Query failed: $requete_theme" . mysqli_error($connect));
                                    } 
                                    else {
                                        $theme = mysqli_fetch_assoc($resultat_theme);

                                        echo "<option value='" . $row['idseance'] . "'> Séance du " . htmlspecialchars($row['DateSeance']) . " sur le theme " . htmlspecialchars($theme['nom']) . " (" . htmlspecialchars($places_restantes) . " places restantes)</option>";
                                    }
                                }
                            }
                            
                        }
                        echo "</select>";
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
        <?php endif; ?>
    </body>
</html>
