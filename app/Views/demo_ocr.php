<!doctype html>
<html lang="fr">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TicketStock · Essais OCR</title>
<style>
body{font:17px/1.5 system-ui;color:#143633;background:#f3f5ef;max-width:1100px;margin:auto;padding:2vw}
nav,main{display:flex;gap:1rem;flex-wrap:wrap}
a{padding:.5rem .9rem;color:inherit;border:1px solid #32645c;border-radius:.5rem;text-decoration:none}
a[aria-current],a:hover{background:#18584e;color:white}
section{flex:1 1 320px;min-width:0;background:white;padding:1rem;margin-top:1rem;border-radius:.6rem}
img{display:block;max-width:100%;margin:auto}
pre{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.35}
h2{font-size:1.15rem;margin-top:0}
table{width:100%;border-collapse:collapse;font-size:.94rem}
td,th{padding:.65rem .2rem;text-align:right;border-bottom:1px solid #dce5df}
td:first-child,th:first-child{text-align:left;overflow-wrap:anywhere}
.alert{padding:.8rem;background:#fff2d6;color:#783e00;border-left:4px solid #b4650a}
summary{cursor:pointer;color:#18584e}
@media(max-width:720px){main{flex-direction:column}section{flex:auto;margin:0}img{max-height:42vh}main{margin-top:1rem}table{font-size:.85rem}}
</style>
<h1>TicketStock · Lecture d’un ticket</h1>
<p>Réponses Google Vision enregistrées le 3 novembre. Aucun montant n’est validé ici.</p>
<nav>
<?php foreach ($exemples as $id => [$titre]): ?>
<a href="?cas=<?= esc($id) ?>" <?= $id === $choix ? 'aria-current="page"' : '' ?>><?= esc($titre) ?></a>
<?php endforeach ?>
</nav>
<main>
<section><h2>Image envoyée</h2><img alt="<?= esc($exemples[$choix][0]) ?>" src="data:image/png;base64,<?= $photo ?>"></section>
<section>
<?php $euros = static fn ($n) => $n === null ? '—' : number_format($n / 100, 2, ',', ' ') . ' €'; ?>
<h2><?= esc($ticket['fournisseur'] ?? 'Fournisseur à vérifier') ?></h2>
<p><?= esc($ticket['date'] ?? 'Date non reconnue') ?></p>
<?php foreach ($ticket['alertes'] as $alerte): ?>
<p class="alert"><?= esc($alerte) ?></p>
<?php endforeach ?>
<?php if ($ticket['articles']): ?>
<table>
<thead><tr><th>Article</th><th>Qté</th><th>PU HT</th><th>Total HT</th></tr></thead>
<tbody>
<?php foreach ($ticket['articles'] as $article): ?>
<tr><td><?= esc($article['nom']) ?></td><td><?= $article['quantite'] ?? '—' ?></td>
<td><?= $euros($article['prix']) ?></td><td><?= $euros($article['montant']) ?></td></tr>
<?php endforeach ?>
</tbody>
<tfoot>
<?php foreach (['ht' => 'Total HT', 'tva' => 'TVA', 'ttc' => 'Total TTC'] as $cle => $libelle): ?>
<tr><th colspan="3"><?= $libelle ?></th><td><?= $euros($ticket[$cle]) ?></td></tr>
<?php endforeach ?>
</tfoot></table>
<?php endif ?>
<p>Lecture à vérifier · Stock inchangé</p>
<details <?= $ticket['alertes'] ? 'open' : '' ?>><summary>Texte brut</summary><pre><?= esc($texte === '' ? 'Aucun texte détecté.' : $texte) ?></pre></details></section>
</main>
</html>
