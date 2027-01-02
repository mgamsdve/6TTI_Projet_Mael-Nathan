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
<section><h2>Texte brut</h2><pre><?= esc($texte === '' ? 'Aucun texte détecté.' : $texte) ?></pre></section>
</main>
</html>
