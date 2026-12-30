# Revoir les trois essais OCR

Les réponses du 3 novembre sont enregistrées. Les exemples fonctionnent sans clé et sans appel externe.

Depuis la racine du dépôt, exécuter `php tests/ocr/verifier.php`, puis `php spark serve` avec CI_ENVIRONMENT réglé sur development dans le fichier .env. Ouvrir http://localhost:8080/demo/ocr.

| Exemple | À observer |
|---|---|
| Net | Dans le texte brut, les trois totaux 80,00, 16,80 et 96,80 sont détachés de leurs libellés. |
| Plié | Le texte contient 49,90 € et 4990 €. Il faut vérifier leur position sur la photo avant de retenir un total. |
| Illisible | Le service a répondu sans reconnaître de texte. Aucun montant ne doit être déduit de cette absence. |

En terminal, utiliser `php tests/ocr/relecture.php` avec demo, 07 ou 10. Les autres numéros exigent le corpus local complet.

Ces exemples ne mesurent pas la précision sur de vrais achats. La démo ne modifie aucun stock.

## Essai de lecture structurée

Lancer `php tests/ocr/structure.php`. Les valeurs de référence viennent du ticket fictif et de la lecture des photos. Les montants sont comparés en centimes.

| Photo | Référence | Résultat et limite |
|---|---|---|
| BOIS DEMO | MDF 2 × 30 €, vis 1 × 8 €, colle 2 × 6 € | Trois lignes distinctes. HT 80 €, TVA 16,80 €, TTC 96,80 €. |
| 07 | On distingue 49,90 € et 4990 € sur la photo. Article et total incertains. | Le texte est affiché pour contrôle. Impossible de choisir un total fiable. |
| 10 | Aucune ligne lisible sur la photo de l’écran. | Liste vide. La page demande une autre photo et laisse le total absent. |

La lecture suppose une photo droite et les titres de colonnes du premier ticket. Un fournisseur avec une autre mise en page demande un nouvel essai. La page ne valide aucun achat.

## Refaire le test sur une copie propre

1. Dans une nouvelle copie de la branche à tester, lancer `composer install --no-dev`. Copier `.env.example` vers `.env` si ce fichier n’existe pas et vérifier la ligne `CI_ENVIRONMENT = development`.
2. Lancer `php tests/ocr/verifier.php` puis `php tests/ocr/structure.php`. Les fichiers 07 et 10 sont fournis. Le deuxième test parcourt aussi les autres réponses du dossier si le corpus complet est présent.
3. Lancer `php spark serve` et ouvrir [la démo](http://localhost:8080/demo/ocr). Changer de photo et comparer le tableau avec le texte brut. L’adresse `/demo/ocr?cas=inconnu` doit répondre 404.
4. Sur petit écran, contrôler que chaque article garde sa quantité, son prix unitaire et son total. Pour le ticket plié, vérifier que les nombres repérés restent séparés du total retenu.

Une variante du ticket net sert à déplacer les colonnes et à remplacer « Article » par « Désignation ». C’est un test sur les mots déjà reconnus. Il ne prouve pas qu’un nouveau fournisseur sera lu correctement. Deux lignes TTC entraînent une alerte et la case TTC reste vide.

Sur les dix réponses locales, aucune ne donne un tableau complet fiable. Par exemple, la photo 02 présente des totaux concurrents et la 07 montre 49,90 € et 4990 €. La page permet de comparer ces valeurs à l’image. Pour la photo 10, elle propose de reprendre la photo.
