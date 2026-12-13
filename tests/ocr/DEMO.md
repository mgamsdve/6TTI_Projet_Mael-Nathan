# Revoir les trois essais OCR

Les réponses du 3 novembre sont enregistrées. Les exemples fonctionnent sans clé et sans appel externe.

Depuis la racine du dépôt, exécuter `php tests/ocr/verifier.php`, puis `php spark serve` avec CI_ENVIRONMENT réglé sur development dans le fichier .env. Ouvrir http://localhost:8080/demo/ocr.

| Exemple | À observer |
|---|---|
| Net | Les trois totaux 80,00, 16,80 et 96,80 sont détachés de leurs libellés. |
| Plié | Le texte contient 49,90 € et 4990 €. Il faut vérifier leur position sur la photo avant de retenir un total. |
| Illisible | Le service a répondu sans reconnaître de texte. Aucun montant ne doit être déduit de cette absence. |

En terminal, utiliser `php tests/ocr/relecture.php` avec demo, 07 ou 10. Les autres numéros exigent le corpus local complet.

Ces exemples ne mesurent pas la précision sur de vrais achats. La démo ne reconstruit pas encore les articles et ne modifie aucun stock.
