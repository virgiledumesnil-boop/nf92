<?php
// On vérifie qu'il reste au moins un thème actif à supprimer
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
        mysqli_close($connect);
    }
?>
<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>Suppression d'un thème</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php if ($erreur): ?>

            <h1>Corriger les informations</h1>

            <div class="form-container">
                <?php
                if ($erreur_type == "aucun_theme") {
                    echo "<p class='texte-erreur'>Aucun thème à supprimer.</p>";
                }
                ?>
            </div>

        <?php else: ?>

            <h1>Suppression d'un Thème</h1>

            <div class="form-container">

                <!-- Petite fenêtre de confirmation JS avant d'envoyer la suppression -->
                <form action="supprimer_theme.php" method="post" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce thème ? (vous pourrez le réactiver plus tard)');">

                    <div class="form-group">

                    <?php

                    require 'connexion.php';

                    $requete = "SELECT `idtheme`,`nom` FROM themes WHERE supprime = 0";
                    $resultat = mysqli_query($connect,$requete);
                    if (!$resultat) {
                        die("Query failed: $requete" . mysqli_error($connect));
                    } 
                    else {
                        echo "<label for='theme'>Thèmes disponibles :</label>";
                        echo "<select name='idtheme' size='1' required>";
                        while ($row = mysqli_fetch_assoc($resultat)) {
                            echo "<option value='" . $row['idtheme'] . "'>" . htmlspecialchars($row['nom']) . "</option>";
                        }
                        echo "</select>";
                        mysqli_close($connect);
                    }
                    
                    ?>

                        </div>

                        <div class="form-actions">
                            <input type="submit" style="background-color: var(--supprime);" value="Supprimer">
                        </div>
                </form>
            </div>
        <?php endif; ?>            
    </body>
</html>
