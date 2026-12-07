<?php
// Récupération de l'id du thème à désactiver
$idtheme_form = isset($_POST['idtheme']) ? intval($_POST['idtheme']) : '';

$erreur = false;
$erreur_type = false;
$suppression_reussie = false;

if (empty($idtheme_form)) {
    $erreur = true;
    $erreur_type= "idtheme"; 
}

// Vérification que le thème existe bien dans la table
if (!$erreur) {
    require 'connexion.php';
    $query_theme = "SELECT * FROM themes WHERE `idtheme`=$idtheme_form";
    $result = mysqli_query($connect, $query_theme);
    if (!$result) {
        die("Query failed: $query_theme " . mysqli_error($connect));
    } else {
        if (mysqli_num_rows($result)==0){
            $erreur = true;
            $erreur_type = "existe_pas";
        }
    }
    mysqli_close($connect);
}

// Suppression logique (supprime = 1) pour ne pas casser les anciennes séances liées à ce thème
if (!$erreur) {
    require 'connexion.php';
    $query_theme = "SELECT * FROM themes WHERE `idtheme`=$idtheme_form";
    $result = mysqli_query($connect, $query_theme);
    if (!$result) {
        die("Query failed: $query_theme " . mysqli_error($connect));
    }
    $theme = mysqli_fetch_assoc($result);
    $nom_theme = $theme['nom'];
    $description = $theme['descriptif'];
    $supprime = $theme['supprime'];
    if ($supprime == 1) {
        $erreur = true;
        $erreur_type = "deja_supprime";
    }
    else { 
        $query_suppression = "UPDATE `themes` SET `supprime`= 1 WHERE idtheme = '$idtheme_form'";
        if (mysqli_query($connect, $query_suppression)) {
            $suppression_reussie = true;
        }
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
                    echo "<select name='idtheme' size='1' class='erreur-champ' required>";
                    while ($row = mysqli_fetch_assoc($resultat)) {
                        $selected = ($row['idtheme']==$idtheme_form) ? "selected" : "";
                        echo "<option value='" . $row['idtheme'] . "' $selected>" . htmlspecialchars($row['nom']) . "</option>";
                    }
                    echo "</select>";
                    if($erreur_type=="idtheme"){echo "<span class='texte-erreur'>Veuillez sélectionner un thème</span>";}
                    if($erreur_type=="existe_pas"){echo "<span class='texte-erreur'>Ce thème n'existe pas</span>";}
                    if($erreur_type=="deja_supprime"){echo "<span class='texte-erreur'>Ce thème a déjà été supprimé</span>";}
                }
                mysqli_close($connect);
                ?>
                    </div>
                    <div class="form-actions">
                        <input type="submit" style="background-color: var(--supprime);" value="Supprimer">
                    </div>
            </form>
        </div>
        <?php elseif ($suppression_reussie): ?>
            <h1>Opération réussie</h1>
            <div class="resultat-carte">
                <p><strong>Nom du theme :</strong> <?php echo htmlspecialchars($nom_theme); ?></p>
                <p><strong>Description :</strong> <?php echo htmlspecialchars($description); ?></p>
                <hr style="border: 0; border-top: 1px solid #e1e4e8; margin: 15px 0;">
                <p style='color: #457B9D; font-weight: bold;'>Le theme a été supprimé avec succès de la base de données.</p>
                <div class="back-home">
                    <a href="suppression_theme.php" target="contenu" class="valider">Supprimer un autre thème</a>
                    <a href="accueil.html" target="contenu" class="continuer">Retour à l'accueil</a>
                </div>
            </div>
        <?php else: ?>
            <h1>Erreur technique</h1>
            <div class="resultat-carte" style="border-left-color: #E63946;">
                <p>Impossible de se connecter à la base de données ou de supprimer le thème.</p>
                <p>Veuillez contacter l'administrateur.</p>
            </div>
        <?php endif; ?>
    </body>
</html>
