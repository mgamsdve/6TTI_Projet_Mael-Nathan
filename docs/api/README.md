# Échanges entre le mobile et le serveur

Proposition pour #14, #19 et #21. Les exemples décrivent les données à échanger. Les routes restent à programmer.

## Règles communes

Même domaine pour la PWA et CodeIgniter. Après connexion, le navigateur conserve la session dans un cookie sécurisé. Les écritures utilisent la protection CSRF de CodeIgniter. Le serveur déduit l’utilisateur et son rôle de la session. Il ne fait jamais confiance à un identifiant d’ouvrier envoyé par le téléphone.

Le gérant et l’ouvrier peuvent effectuer les opérations ci-dessous. Pour le comptage, la proposition est de limiter l’ouvrier aux demandes qui lui sont présentées. Ce droit reste à confirmer avec la prof. La connexion est publique. Les montants et quantités décimales sont transmis en chaînes avec un point. Les dates suivent le format AAAA-MM-JJ. Seul l’envoi de photo utilise un formulaire multipart.

[Photo, suivi et doublons (#20)](tickets.md)

## Sortir un panneau pour le chantier Cuisine Dupont

Exemples JSON fictifs. Pour les lectures, la requête se limite à l’adresse indiquée.

| Requête | Corps envoyé | Réponse |
|---|---|---|
| POST /api/session | `{"email":"atelier@example.org","password":"<saisi>"}` | 200 `{"id":7,"role":"ouvrier"}` |
| GET /api/items | — | 200 `[{"id":4,"name":"MDF 18 mm","stock_unit":"m2","stock":"28.980"}]` |
| GET /api/projects | — | 200 `[{"id":8,"name":"Cuisine Dupont","status":"en_cours"}]` |
| POST /api/stock-outputs | `{"project_id":8,"item_id":4,"quantity":"5.796"}` | 201 `{"id":31,"type":"sortie","quantity":"-5.796","stock":"23.184"}` |
| GET /api/stock-counts | — | 200 `[{"id":12,"item_id":4,"planned_for":"2026-12-15","status":"a_faire"}]` |
| POST /api/stock-counts/12 | `{"theoretical_qty":"23.184","counted_qty":"17.388"}` | 200 `{"id":12,"status":"fait","theoretical_qty":"23.184","counted_qty":"17.388","adjustment":"-5.796"}` |

Le téléphone indique la quantité prise en positif. Le serveur applique le signe une seule fois et fige le coût moyen du moment. Le champ stock est la somme des mouvements. Le comptage envoie le stock observé, jamais l’écart. Le serveur recalcule ce dernier au moment de l’enregistrement. Si le stock a changé pendant le comptage, demander une nouvelle vérification. Un écart nul ne crée aucun mouvement.

## Cas à tester

- 401 pour une session absente ou expirée, 403 pour une action interdite, 404 pour une référence inconnue.
- 422 si la sortie vaut zéro ou moins, ou si le comptage est négatif. Compter zéro est valable.
- 409 si le chantier est terminé ou le comptage déjà enregistré. Un double envoi ne doit pas créer un deuxième ajustement.

Exemple HTTP 409 pour le second envoi du comptage.

```json
{"error":{"code":"comptage_termine","message":"Ce comptage est déjà enregistré."}}
```

## Règles à valider ensemble

- Au début du comptage, le mobile lit aussi le stock de l’article. Il joint cette quantité au résultat dans theoretical_qty. Le serveur compare cette valeur à la somme des mouvements dans une transaction. En cas de différence, il renvoie 409 avec le code stock_modifie et demande un nouveau comptage. La quantité fournie par le mobile ne sert jamais à calculer l’ajustement.
- Si une sortie dépasse le stock, afficher un avertissement. Pour la première version, renvoyer 409 avec le code stock_insuffisant et laisser le stock intact.
- Pour toute erreur HTTP, renvoyer un objet error avec code et message comme dans les deux exemples. Pour une lecture OCR échouée, le GET a bien abouti et renvoie le statut erreur du ticket.
- Le champ stock est calculé. adjustment est la quantité du mouvement d’ajustement. Les champs photo et password restent des entrées de requête. La base conserve image_path et password_hash. Aucun hash ni chemin de fichier ne revient au mobile.

[Diagramme UML de la lecture OCR](classes.md)

## Auteur du comptage

Pour le comptage 12, la demande en attente ne porte pas encore de nom. Quand le comptage passe à `fait`, le serveur utilise l’utilisateur de la session et l’heure du serveur. Il conserve les deux quantités, même si elles sont égales. Le téléphone ne choisit jamais l’auteur. Si la session a expiré, refuser la saisie sans changer le stock.

## Vérification des exemples

Lancer `php tests/contrat.php` depuis la racine. Le test lit les exemples JSON des deux pages et vérifie les identifiants, les signes et les quantités. Il ne fait aucune requête HTTP.

Pour éviter une double sortie, envoyer un en-tête `Idempotency-Key` distinct par action. En cas de coupure, réutiliser la clé. Le serveur devra enregistrer la clé avec l’utilisateur et le résultat dans la transaction. Même clé et mêmes données donnent la réponse initiale. Si les données diffèrent, renvoyer 409 (`cle_reutilisee`). La table proposée est [output_requests](../modele-donnees/README.md#sorties-et-comptages-à-valider-le-5-janvier). Vérifier la demande déjà enregistrée avant de tester à nouveau le stock. Sinon, après la sortie du dernier panneau, une nouvelle tentative pourrait annoncer à tort un stock insuffisant.

Pour une sortie ou un comptage, verrouiller l’article avant de relire son stock. Exemple de test à deux téléphones : les deux voient 5,796 m² et demandent chacun un panneau. Une seule sortie doit réussir. Le second reçoit 409 (`stock_insuffisant`).
