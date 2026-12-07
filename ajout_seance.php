<?php
// On vérifie d'abord qu'il existe au moins un thème actif avant d'afficher le formulaire
$erreur = false;
require 'connexion.php';
    $requete = "SELECT * FROM themes WHERE supprime = 0";
    $resultat = mysqli_query($connect,$requete);
    if (!$resultat) {
        die("Query failed: $requete" . mysqli_error($connect));
    } 
    else {
        $resultats = mysqli_num_rows($resultat);
        if($resultats == 0){
            $erreur = true;
            $erreur_type = "aucun_theme";
        }
    }
    mysqli_close($connect);
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Ajout d'une séance</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php if ($erreur): ?>
            <h1>Corriger les informations</h1>
            <div class="form-container">
                <?php
                if ($erreur_type == "aucun_theme") {
                    echo "<p class='texte-erreur'>Aucun thème disponible pour créer une séance.</p>";
                }
                ?>
            </div>
        <?php else: ?>
            <h1>Ajout d'une séance</h1>

            <div class="form-container">

                <form action="ajouter_seance.php" method="post">

                    <div class="form-group">

                    <?php

                    require 'connexion.php';

                    // Liste déroulante avec uniquement les thèmes actifs (supprime = 0)
                    $requete = "SELECT `idtheme`,`nom`,`supprime` FROM themes WHERE 1";
                    $resultat = mysqli_query($connect,$requete);
                    if (!$resultat) {
                        die("Query failed: $requete" . mysqli_error($connect));
                    } 
                    else {
                        echo "<label for='theme'>Thèmes disponibles :</label>";
                        echo "<select name='theme' size='1' required>";
                        while ($row = mysqli_fetch_assoc($resultat)) {
                            if ($row['supprime'] == 0) {
                                echo "<option value='" . $row['idtheme'] . "'>" . htmlspecialchars($row['nom']) . "</option>";
                            }
                        }
                        echo "</select>";
                    }
                    mysqli_close($connect);
                    
                    // On empêche de sélectionner une date antérieure à aujourd'hui
                    date_default_timezone_set('Europe/Paris');
                    echo "</div>";
                    echo "<div class='form-group'>";
                    echo "<label for='date'>Date de la séance</label>";
                    echo "<input type='date' name='date' min='" . date('Y-m-d') . "' required>";
                    ?>     
                    </div>

                    <div class="form-group">
                        <label for="EffMax">Effectif maximum</label>
                        <input type="number" name="EffMax" min="1" required>
                    </div>

                    <div class="form-actions">
                        <input type="submit" value="Enregistrer">
                        <input type="reset" value="Réinitialiser">
                    </div>
                </form>
            </div>
        <?php endif; ?>    
    </body>
</html>
