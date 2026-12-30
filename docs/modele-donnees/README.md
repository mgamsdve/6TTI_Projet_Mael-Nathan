# Modèle de données

Issue #13. Le schéma est dans `modele-donnees.drawio` (page **MCD** et page **MLD**), avec un export de chaque page : `mcd.png` et `mld.png`.

![MCD](mcd.png)

![MLD](mld.png)

[Cas de relecture et calculs](relecture.md)

## Comment lire les cardinalités du MCD

On utilise la lecture classique de Merise. On part d’un seul élément du rectangle et on lit les chiffres du même côté. Le premier donne le minimum, le second le maximum. La lettre n veut dire « plusieurs possibles ».

Pour « déposer », un utilisateur peut déposer zéro, un ou plusieurs tickets (0,n). Chaque ticket est déposé par un seul utilisateur (1,1).

### Pourquoi deux traits entre TICKET et « doubler » ?

Un même achat peut être photographié plusieurs fois. Les deux traits distinguent les rôles des tickets enregistrés.

- En haut (0,n), le ticket original peut avoir zéro, un ou plusieurs doublons.
- En bas (0,1), un ticket peut être le doublon d’un seul original au maximum.

Si les tickets 43 et 44 sont deux nouvelles photos du ticket 42, les deux indiquent 42 dans le champ `duplicate_of`. Sur le ticket 42, ce champ reste vide. Aucun ticket ne se désigne lui-même.

## Choix du modèle

- **Montants hors TVA.** L'atelier récupère la TVA : les coûts, les prix et la valeur du stock sont tous calculés HTVA. Le ticket garde quand même ses totaux TVA comprise pour vérifier les montants.
- **Unité de stock.** Une quantité en stock est toujours exprimée dans l'unité de stock de l'article (`items.stock_unit`). La conversion est faite à la lecture du ticket et figée sur la ligne (`conversion_factor`, `stock_quantity`). Si le conditionnement change plus tard, les anciens achats ne bougent pas.
- **Valorisation au coût moyen pondéré (CMUP).** `items.avg_cost` est recalculé à chaque entrée :
  `nouveau coût = (stock × ancien coût + quantité entrée × coût d'achat) / (stock + quantité entrée)`.
  Chaque mouvement enregistre le coût du moment dans `stock_movements.unit_cost`. Le coût d'un chantier ne change donc plus quand les prix évoluent ensuite.
- **Stock courant calculé.** Le stock d'un article est la somme de `stock_movements.quantity` (positive pour une entrée, négative pour une sortie, signe de l'écart pour un ajustement). Il n'y a pas de colonne de stock dans `items`, pour éviter deux valeurs contradictoires.
- **Seuil de recommande calculé.** Il n'est pas stocké : consommation moyenne des quatre dernières semaines × `lead_time_days` du dernier fournisseur de l'article (dans `price_history`).
- **Doublons.** `image_hash` (SHA-256 du fichier reçu) détecte la même photo envoyée deux fois. `fingerprint` (SHA-256 de fournisseur + date + total, calculé après la lecture) détecte le même ticket photographié deux fois. En cas de correspondance, le ticket passe en `doublon`, `duplicate_of` pointe vers l'original et le gérant confirme.
- **Journal des corrections.** Toute modification manuelle ajoute une ligne dans `correction_log`. Une correction appliquée automatiquement par la vérification des montants est aussi journalisée, avec `user_id` vide.
- **Pas de suppression physique** des utilisateurs et des articles : `is_active` passe à faux, l'historique reste valable.

## Tables

| Table | Entité MCD | Rôle |
|---|---|---|
| `users` | UTILISATEUR | Comptes du gérant et des ouvriers. Le rôle limite l'accès (l'ouvrier scanne, déclare des sorties et compte). |
| `suppliers` | FOURNISSEUR | Les fournisseurs. Le numéro de TVA sert à reconnaître le fournisseur sur le ticket ; le délai de livraison sert au seuil de recommande. |
| `categories` | CATEGORIE | Panneaux, quincaillerie, colles, finition… Sert à ventiler l'export comptable. |
| `items` | ARTICLE | Le catalogue : unité de stock et coût moyen courant. |
| `item_packagings` | CONDITIONNEMENT | Forme sous laquelle un article est acheté et règle de conversion vers l'unité de stock. Peut être propre à un fournisseur. |
| `label_aliases` | EQUIVALENCE | Équivalences apprises : un libellé normalisé chez un fournisseur correspond à un article (et éventuellement à un conditionnement). Unique par couple `(supplier_id, label_normalized)`. |
| `tickets` | TICKET | Un ticket déposé : photo, état du traitement, réponse brute de l'OCR, totaux lus, détection des doublons. |
| `ticket_lines` | LIGNE_TICKET | Une ligne lue sur le ticket : montants, confiance OCR, article rapproché, conversion appliquée. |
| `price_history` | PRIX | Un prix payé, ramené à l'unité de stock (€/m², €/pièce…). Créé à la validation du ticket. Sert aux courbes de prix et à la comparaison des fournisseurs. |
| `stock_movements` | MOUVEMENT | Toute variation du stock : entrée, sortie ou ajustement. |
| `stock_counts` | COMPTAGE | Les comptages demandés chaque semaine et leur résultat. |
| `projects` | CHANTIER | Les chantiers et le montant matière prévu au devis. |
| `correction_log` | CORRECTION | Journal des interventions manuelles et des corrections automatiques. |

Les associations `alimenter` et `régulariser` (0,1 des deux côtés) deviennent des clés étrangères uniques et facultatives dans `stock_movements`.

### Règles sur `stock_movements`

| `type` | Clé renseignée | `quantity` |
|---|---|---|
| `entree` | `ticket_line_id` | positive |
| `sortie` | `project_id` | négative |
| `ajustement` | `stock_count_id` (vide si le gérant corrige sans comptage) | écart constaté, positif ou négatif |

### Valeurs des ENUM

| Colonne | Valeurs |
|---|---|
| `users.role` | `gerant`, `ouvrier` |
| `items.stock_unit` | `piece`, `m`, `m2`, `l`, `kg` |
| `item_packagings.conversion_type` | `fixe` (facteur saisi), `surface` (longueur × largeur lues dans le libellé, mm → m²), `longueur` (longueur lue dans le libellé) |
| `tickets.source` | `photo`, `manuel` |
| `tickets.status` | `en_attente`, `en_traitement`, `a_verifier`, `valide`, `doublon`, `erreur` |
| `ticket_lines.status` | `ok`, `a_verifier`, `corrige`, `ignore` |
| `stock_movements.type` | `entree`, `sortie`, `ajustement` |
| `stock_counts.status` | `a_faire`, `fait` |
| `projects.status` | `en_cours`, `termine` |

Traitement d'un ticket : `en_attente` (photo déposée dans la file) → `en_traitement` → `a_verifier` (lignes douteuses à contrôler) → `valide`. Après trois échecs (`attempts`), il passe en `erreur` et peut être relancé à partir de `ocr_raw` ou de la photo.

## Vérification sur l'exemple

Départ : l'article *MDF 18 mm* (unité `m2`) a un stock de 5,796 m² (un panneau) à 8,28 €/m².

| Étape | Enregistrements |
|---|---|
| 1. Photo du ticket | `tickets` : `status = en_attente`, `image_path`, `image_hash` |
| 2. Lecture | `ocr_raw` rempli, `supplier_id` reconnu par le numéro de TVA, `total` vérifié, `fingerprint` calculé |
| 3. Ligne lue | `ticket_lines` : `raw_label = "MDF 18MM 2800X2070"`, `quantity = 4`, `unit_price = 52,00`, `line_total = 208,00` |
| 4. Rapprochement | `label_aliases` donne l'article *MDF 18 mm* et le conditionnement *Panneau 2800 × 2070* (`surface`) |
| 5. Conversion | `conversion_factor = 2,8 × 2,07 = 5,796` ; `stock_quantity = 4 × 5,796 = 23,184` m² |
| 6. Validation | `stock_movements` : `entree`, +23,184 m², `unit_cost = 208 / 23,184 = 8,9717` €/m² ; `price_history` : 8,9717 €/m² ; `items.avg_cost` passe à (5,796 × 8,28 + 208) / 28,98 = **8,8334** €/m² |
| 7. Sortie | L'ouvrier prend un panneau pour le chantier *Cuisine Dupont* : `stock_movements` : `sortie`, −5,796 m², `unit_cost = 8,8334`, `project_id` → coût imputé **51,20 €** |
| 8. Comptage | `stock_counts` : `theoretical_qty = 23,184`, `counted_qty = 17,388` (trois panneaux) → `stock_movements` : `ajustement`, −5,796 m² ; `correction_log` : 23,184 → 17,388 |

Pour retrouver les achats qui ont contribué au coût moyen, sans identifier le panneau physique : `projects` → ses sorties dans `stock_movements` → `items` → les entrées de cet article avant la date de sortie (celles qui forment le coût moyen) → `ticket_lines` → `tickets.image_path`, la photo d'origine. Le coût du chantier se compare à `projects.quote_material_amount`.
