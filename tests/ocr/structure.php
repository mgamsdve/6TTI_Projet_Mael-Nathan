<?php

require_once __DIR__ . '/../../app/Libraries/LectureVision.php';
require_once __DIR__ . '/../../app/Libraries/TicketStructure.php';

function verifierLecture(bool $ok, string $test): void
{
    if (! $ok) {
        throw new RuntimeException($test);
    }
    echo "OK — $test\n";
}

$vision = new App\Libraries\LectureVision();
$lecteur = new App\Libraries\TicketStructure();
$json = file_get_contents(__DIR__ . '/reponse-vision.json');
$lignes = $vision->lignes($json);
$net = $lecteur->lire($lignes);
verifierLecture($net['fournisseur'] === 'BOIS DEMO' && $net['date'] === '03/11/2026', 'En-tête');
verifierLecture(array_column($net['articles'], 'nom') === ['MDF 18mm 2440x1220', 'VIS 4x40 BOITE 200', 'COLLE BOIS 750ml'], 'Libellés et dimensions');
verifierLecture(array_column($net['articles'], 'quantite') === [2, 1, 2], 'Quantités');
verifierLecture(array_column($net['articles'], 'prix') === [3000, 800, 600], 'Prix unitaires HT');
verifierLecture(array_column($net['articles'], 'montant') === [6000, 800, 1200], 'Montants HT');
verifierLecture([$net['ht'], $net['tva'], $net['ttc'], $net['alertes']] === [8000, 1680, 9680, []], 'Totaux retrouvés par position');

foreach (['60,00', '96,80'] as $montant) {
    $modifie = str_replace('"'.$montant.'"', '"99,99"', $json);
    verifierLecture($lecteur->lire($vision->lignes($modifie))['alertes'] !== [], "Incohérence détectée pour $montant");
}
$sansTva = array_filter($lignes, fn ($ligne) => $ligne[0]['texte'] !== 'TVA');
$partiel = $lecteur->lire(array_values($sansTva));
verifierLecture($partiel['tva'] === null && $partiel['alertes'] !== [], 'TVA absente');
foreach (['07', '10'] as $numero) {
    $lignes = $vision->lignes(file_get_contents(__DIR__ . "/corpus-10/ticket-$numero.json"));
    $ticket = $lecteur->lire($lignes);
    verifierLecture(($lignes === []) === ($numero === '10'), "Présence de texte sur le ticket $numero");
    verifierLecture($ticket['ttc'] === null && $ticket['alertes'] !== [], "Aucun total retenu pour $numero");
}

$lignes = $vision->lignes($json);
$variante = $lignes;
foreach ($variante as $i => $ligne) {
    foreach ($ligne as $j => $mot) {
        $variante[$i][$j]['x'] = $mot['x'] * 2 + 25;
        $variante[$i][$j]['texte'] = match ($mot['texte']) {
            'Article' => 'Désignation', 'Qte' => 'Qté', '96,80' => '96.80€',
            default => $mot['texte'],
        };
    }
    if ($ligne[0]['texte'] === 'TOTAL') {
        $lignes[] = $ligne;
    }
}
verifierLecture($lecteur->lire($variante) === $net, 'Autres titres, colonnes déplacées et point décimal');
$double = $lecteur->lire($lignes);
verifierLecture($double['ttc'] === null && $double['alertes'] !== [], 'Deux lignes TTC, aucun choix automatique');
$pli = $lecteur->lire($vision->lignes(file_get_contents(__DIR__ . '/corpus-10/ticket-07.json')));
verifierLecture(in_array('49,90 €', $pli['indices'], true) && in_array('4990 €', $pli['indices'], true), 'Deux valeurs à comparer sur la photo');

foreach (glob(__DIR__ . '/corpus-10/ticket-*.json') as $fichier) {
    $lecture = $lecteur->lire($vision->lignes(file_get_contents($fichier)));
    verifierLecture($lecture['ttc'] === null && $lecture['alertes'] !== [], basename($fichier) . ' à vérifier');
}
