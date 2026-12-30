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
