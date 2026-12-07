<?php
// On vérifie s'il existe au moins une séance passée (ou du jour) à noter
$erreur = false;
date_default_timezone_set('Europe/Paris');
$date = date('Y-m-d');
require 'connexion.php';

    $requete = "SELECT * FROM seances WHERE DateSeance <= '$date'";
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
    mysqli_close($connect);
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Valider une séance</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php if ($erreur): ?>
            <h1>Corriger les informations</h1>
            <div class="form-container">
                <?php
                if ($erreur_type == "aucune_seance") {
                    echo "<p class='texte-erreur'>Aucune séance à valider.</p>";
                }
                ?>
            </div>
        <?php else: ?>
            <h1>Valider une séance</h1>
            <div class="form-container">
                <form action="valider_seance.php" method="post">
                    <div class="form-group">

                <?php

                date_default_timezone_set('Europe/Paris');
                $date = date('Y-m-d');

                require 'connexion.php';

                // Liste déroulante des séances dont la date est passée ou égale à aujourd'hui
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

                            if ($date_seance <= $date) {

                            $requete_theme = "SELECT `nom` FROM themes WHERE `idtheme` = '" . $row['Idtheme'] . "'";
                            $resultat_theme = mysqli_query($connect,$requete_theme);
                            if (!$resultat_theme) {
                                die("Query failed: $requete_theme" . mysqli_error($connect));
                            } 
                            else {
                                $theme = mysqli_fetch_assoc($resultat_theme);

                                echo "<option value='" . $row['idseance'] . "'> Séance du " . htmlspecialchars($row['DateSeance']) . " sur le theme " . htmlspecialchars($theme['nom']) . "</option>";
                            }
                        }
                        
                    }
                    echo "</select>";
                    echo "</div>";
                }
                mysqli_close($connect);
                ?>
                <div class="form-actions">
                    <input type="submit" value="Valider">
                    <input type="reset" value="Réinitialiser">
                </div>
            </form>
        </div>
        <?php endif; ?>
    </body>
</html>
