<?php
// Récupération de la séance et de l'élève sélectionnés
date_default_timezone_set('Europe/Paris');
$date = date('Y-m-d');

$idseance = isset($_POST['seance']) ? intval($_POST['seance']) : '';
$ideleve = isset($_POST['eleve']) ? intval($_POST['eleve']) : '';

$erreur = false;
$insertion_reussie = false;



if (empty($idseance) || empty($ideleve)) {
$erreur = true;
    if (empty($idseance)){
        $erreur_type="seance";
    }
    elseif (empty($ideleve)){
        $erreur_type="eleve";
    }     
}

// Vérification de la séance : elle doit exister, être dans le futur et avoir des places libres
if (!$erreur) {
    require 'connexion.php';

    $query = "SELECT * FROM seances WHERE `idseance`= $idseance";
    $result = mysqli_query($connect, $query);

    if (!$result) {
        die("Query failed: $query " . mysqli_error($connect));
    } elseif (mysqli_num_rows($result) == 0) {
        $erreur = true;
        $erreur_type = "seance_inexistante";
    }
    else {
        $seance = mysqli_fetch_assoc($result);
        $EffMax = $seance['EffMax'];

        if ($seance['DateSeance'] < $date) {
            $erreur = true;
            $erreur_type = "seance_passee";
        }
        else {
            $query_inscr = "SELECT * FROM inscription WHERE `idseance`= $idseance";
            $result_inscr = mysqli_query($connect, $query_inscr);
            if (!$result_inscr) {
                die("Query failed: $query_inscr " . mysqli_error($connect));
            } else {
                $nb_inscrit = mysqli_num_rows($result_inscr);
                if ($EffMax <= $nb_inscrit) {
                    $erreur = true;
                    $erreur_type = "plus_de_place";
                }
            }
        }
    }

    mysqli_close($connect);
}

// Vérification anti-doublon : un élève ne peut pas s'inscrire deux fois à la même séance
if (!$erreur) {
    require 'connexion.php';        
    $query = "SELECT * FROM inscription WHERE `idseance`= '" . $idseance ."' AND `ideleve`='" . $ideleve . "'";
    $result = mysqli_query($connect, $query);
    if (!$result) {
        die("Query failed: $query " . mysqli_error($connect));
    } else {
        $num_row = mysqli_num_rows($result);
        if($num_row >= 1) {
            $erreur = true;
            $erreur_type = "existe_deja";
        }   
    }
    mysqli_close($connect);
}

// Vérification que l'élève existe bien dans la table eleves
if (!$erreur) {
    require 'connexion.php';        
    $query = "SELECT * FROM eleves WHERE `ideleve`='" . $ideleve . "'";
    $result = mysqli_query($connect, $query);
    if (!$result) {
        die("Query failed: $query " . mysqli_error($connect));
    } elseif (mysqli_num_rows($result) == 0) {
        $erreur = true;
        $erreur_type = "eleve_inexistant";
    }
    mysqli_close($connect);
}

// Inscription en base (note à NULL car la séance n'a pas encore eu lieu)
if (!$erreur) {
    require 'connexion.php';   
    $query = "INSERT INTO inscription (idseance, ideleve, note) VALUES ($idseance, $ideleve, NULL)";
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
        <title>Inscription à une séance</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body>
        <?php if ($erreur): ?>

        <h1>Corriger les informations</h1>

        <div class="form-container">
            <form action="inscrire_eleve.php" method="post">
                <div class="form-group">

                <?php

                require 'connexion.php';

                // On réaffiche le formulaire avec le champ fautif en rouge
                $requete = "SELECT `ideleve`,`nom`,`prenom`,`dateNaiss`,`dateInscription` FROM eleves WHERE 1";
                $resultat = mysqli_query($connect,$requete);
                if (!$resultat) {
                    die("Query failed: $requete" . mysqli_error($connect));
                } 
                else {
                    echo "<label for='eleve'>Élèves disponibles :</label>";
                    $classe_select = ($erreur_type == "eleve" || $erreur_type == "eleve_inexistant") ? "class='erreur-champ'" : "";
                    echo "<select name='eleve' size='1' $classe_select required>";
                    while ($row = mysqli_fetch_assoc($resultat)) {
                        $selected = ($row['ideleve']==$ideleve) ? "selected" : "";
                        echo "<option value='" . $row['ideleve'] . "' $selected>" . htmlspecialchars($row['prenom']) . " " . htmlspecialchars($row['nom']) . " né(e) le " . htmlspecialchars($row['dateNaiss']) . " Inscrit(e) le " . htmlspecialchars($row['dateInscription']) . "</option>";
                        
                    }
                    echo "</select>";
                    if ($erreur_type == "eleve"){echo "<span class='texte-erreur'>Veuillez choisir un élève</span>";}
                    if ($erreur_type == "eleve_inexistant"){echo "<span class='texte-erreur'>l'élève n'existe pas dans la base de données</span>";}
                    echo "</div>";
                    echo "<div class='form-group'>";
                }

                $query = "SELECT `idseance`,`DateSeance`,`EffMax`,`Idtheme` FROM seances WHERE 1";
                $resultat = mysqli_query($connect,$query);
                if (!$resultat) {
                    die("Query failed: $query" . mysqli_error($connect));
                } 
                else {
                    echo "<label for='seance'>Séances disponibles :</label>";
                    $classe_select = ($erreur_type == "seance" || $erreur_type == "existe_deja" || $erreur_type == "plus_de_place" || $erreur_type == "seance_passee" || $erreur_type == "seance_inexistante") ? "class='erreur-champ'" : "";
                    echo "<select name='seance' size='1' $classe_select required>";
                    while ($row = mysqli_fetch_assoc($resultat)) {

                        $idseance_option = $row['idseance'];
                        $EffMax = $row['EffMax'];
                        $date_seance = $row['DateSeance'];

                        $selected = ($idseance_option==$idseance)?"selected" : "";

                        $query_seance = "SELECT * FROM inscription WHERE `idseance` = $idseance_option";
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

                                    echo "<option value='" . $row['idseance'] . "' $selected> Séance du " . htmlspecialchars($row['DateSeance']) . " sur le theme " . htmlspecialchars($theme['nom']) . " (" . htmlspecialchars($places_restantes) . " places restantes)</option>";
                                }
                            }
                        }
                        
                    }
                    echo "</select>";
                    if ($erreur_type=="seance"){echo"<span class='texte-erreur'>Veuillez sélectionner une séance</span>";};
                    if ($erreur_type == "existe_deja"){echo "<span class='texte-erreur'>Cet élève est déjà inscrit(e) à cette séance</span>";}
                    if ($erreur_type == "plus_de_place"){echo "<span class='texte-erreur'>La séance n'a plus de place</span>";}
                    if ($erreur_type == "seance_passee"){echo "<span class='texte-erreur'>La séance est déjà passée</span>";}
                    if ($erreur_type == "seance_inexistante"){echo "<span class='texte-erreur'>La séance n'existe pas</span>";}
                    echo "</div>";
                }

                mysqli_close($connect);
                ?>
                <div class="form-actions">
                    <input type="submit" value="Corriger">
                    <input type="reset" value="Réinitialiser">
                </div>
            </form>

        </div>
        <?php elseif ($insertion_reussie): ?>
            <h1>Opération réussie</h1>
            <div class="resultat-carte">


                <?php 
                    // Récupération du thème, de la date et de l'élève pour afficher le récapitulatif
                    require 'connexion.php';
                    $query_theme = "SELECT `nom` FROM themes WHERE idtheme=(SELECT `idtheme` FROM seances WHERE `idseance`=$idseance)";
                    $result_theme = mysqli_query($connect,$query_theme);
                    if (!$result_theme) {
                        die("Query failed: $query_theme " . mysqli_error($connect));
                    }
                    $theme = mysqli_fetch_assoc($result_theme)['nom'];

                    $query_date = "SELECT `DateSeance` FROM seances WHERE idseance=$idseance";
                    $result_date = mysqli_query($connect,$query_date);
                    if (!$result_date) {
                        die("Query failed: $query_date " . mysqli_error($connect));
                    }
                    $date_seance= mysqli_fetch_assoc($result_date)['DateSeance'];

                    $query_eleve = "SELECT `nom`,`prenom`,`dateNaiss` FROM eleves WHERE ideleve=$ideleve";
                    $result_eleve = mysqli_query($connect,$query_eleve);
                    if (!$result_eleve) {
                        die("Query failed: $query_eleve " . mysqli_error($connect));
                    }
                    $eleve = mysqli_fetch_assoc($result_eleve);
                    $nom = $eleve['nom'];
                    $prenom = $eleve['prenom'];
                    $date_naissance = $eleve['dateNaiss'];
                    mysqli_close($connect);
                ?>

                <p><strong>Theme :</strong> <?php echo htmlspecialchars($theme); ?></p>
                <p><strong>Date :</strong> <?php echo htmlspecialchars($date_seance); ?></p>
                <p><strong>Eleve :</strong> <?php echo htmlspecialchars($prenom) . " " . htmlspecialchars($nom) . " né(e) le $date_naissance" ; ?></p>
                <hr style="border: 0; border-top: 1px solid #e1e4e8; margin: 15px 0;">
                <p style="color: #457B9D; font-weight: bold;">L'élève a été inscrit(e) avec succès à la séance.</p>
                <div class="back-home">
                    <a href="inscription_eleve.php" target="contenu" class="valider">Inscrire un autre élève</a>
                    <a href="accueil.html" target="contenu" class="continuer">Retour à l'accueil</a>
                </div>
            </div>
        <?php else: ?>
            <h1>Erreur technique</h1>
            <div class="resultat-carte" style="border-left-color: #E63946;">
                <p>Impossible de se connecter à la base de données ou d'inscrire l'élève.</p>
                <p>Veuillez contacter l'administrateur.</p>
            </div>
        <?php endif; ?>
    </body>
</html>
