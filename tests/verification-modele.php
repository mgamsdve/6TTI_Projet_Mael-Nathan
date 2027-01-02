<?php

// Recalcul de l'exemple de la documentation, sans base de données.
function comparer(float $calcul, float $attendu, string $libelle): void
{
    if (abs($calcul - $attendu) > 0.000001) {
        throw new RuntimeException("$libelle : $calcul au lieu de $attendu");
    }
    echo "$libelle : $attendu\n";
}

$panneau = 2800 * 2070 / 1000000;
$entree = 4 * $panneau;
$stock = $panneau + $entree;
$cout = ($panneau * 8.28 + 4 * 52) / $stock;
comparer($entree, 23.184, 'Entrée en m²');
comparer(round($cout, 4), 8.8334, 'CMUP');
comparer(round($panneau * $cout, 2), 51.20, 'Sortie en euros HT');
$stock -= $panneau;
comparer($stock, 23.184, 'Stock théorique');
$ecart = 3 * $panneau - $stock;
comparer($ecart, -5.796, 'Ajustement');
comparer($stock + $ecart, 17.388, 'Stock final');
