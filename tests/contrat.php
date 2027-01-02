<?php
// Vérifie les exemples de la documentation, sans lancer de serveur.
function controle(bool $ok, string $nom): void {
    if (!$ok) {
        throw new RuntimeException("Échec : $nom");
    }
    echo "OK — $nom\n";
}
$routes = [];
foreach (file(__DIR__.'/../docs/api/README.md') as $ligne) {
    if (!preg_match('~^\| ((?:GET|POST) /api/[^ ]+) ~', $ligne, $m)) continue;
    preg_match_all('/`([^`]+)`/', $ligne, $exemples);
    $routes[$m[1]] = array_map(fn($v) => json_decode($v, true, flags: JSON_THROW_ON_ERROR), $exemples[1]);
}
controle(count($routes) === 6, 'Six échanges avec exemples JSON lisibles');
$article = $routes['GET /api/items'][0][0];
$chantier = $routes['GET /api/projects'][0][0];
[$prise, $sortie] = $routes['POST /api/stock-outputs'];
$demande = $routes['GET /api/stock-counts'][0][0];
[$compte, $resultat] = $routes['POST /api/stock-counts/'.$demande['id']];
controle($prise['item_id'] === $article['id'] && $demande['item_id'] === $article['id'] && $prise['project_id'] === $chantier['id'], 'Même article et bon chantier');
controle($prise['quantity'] > 0 && $sortie['quantity'] == -$prise['quantity'], 'Signe de la sortie');
controle(round($article['stock'] + $sortie['quantity'],3) == $sortie['stock'] && $sortie['stock'] === $compte['theoretical_qty'], 'Stock après sortie');
controle($resultat['id'] === $demande['id'] && $resultat['status'] === 'fait' && $resultat['counted_qty'] === $compte['counted_qty'] && $resultat['theoretical_qty'] === $compte['theoretical_qty'] && round($compte['counted_qty'] - $compte['theoretical_qty'],3) == $resultat['adjustment'], 'Comptage et écart');
$texte = file_get_contents(__DIR__.'/../docs/api/tickets.md');
preg_match_all('/`(\{.*?\})`/', $texte, $json);
$etats = [];
foreach ($json[1] as $exemple) {
    $ticket = json_decode($exemple,true,flags: JSON_THROW_ON_ERROR);
    if ($ticket['id'] !== 42) throw new RuntimeException('Identifiant incohérent');
    if ($ticket['status'] === 'erreur') {
        controle(isset($ticket['error']['code'], $ticket['error']['message']), 'Erreur de lecture détaillée');
    }
    $etats[] = $ticket['status'];
}
controle(array_unique($etats) && !array_diff(['en_attente','en_traitement','a_verifier','valide','doublon','erreur'],$etats), 'Même identifiant dans les six états documentés');

controle($resultat['counted_qty'] === '17.388' && $resultat['adjustment'] === '-5.796', 'Trois panneaux après inventaire');
