# Vérification du modèle sur un achat de MDF

Support de relecture pour #17 et #18. Calcul sur papier à confronter à la future base.

1. Un panneau de 2 800 × 2 070 mm couvre 5,796 m². Quatre panneaux à 52 € HT ajoutent 23,184 m² pour 208 €. Garder cette conversion sur la ligne protège les anciens achats si le format change.
2. Avec un panneau déjà en stock à 8,28 €/m², la valeur totale devient 255,99088 € pour 28,980 m². Le coût moyen vaut 8,8334 €/m² après arrondi.
3. Une sortie de 5,796 m² coûte 51,20 € au chantier. Il reste 23,184 m². Un achat ultérieur ne doit pas modifier ces 51,20 €.
4. Si on ne retrouve que trois panneaux, on compte 17,388 m². Il faut ajuster de −5,796 m² et conserver la trace de la correction.

## Choix proposés pour la première version

- Le coût moyen permet de retrouver les achats qui ont contribué au prix. Il ne permet pas de retrouver de quel lot venait physiquement le panneau. Garder la trace comptable. Le suivi par lot nécessiterait un lien supplémentaire.
- Une remise globale de 10 € sur un achat de 208 € change le coût. Proposition : répartir la remise au prorata des lignes HT et affecter l’écart d’arrondi à la dernière ligne. Contrôler que la somme vaut 198 €.
- Un achat en attente ne fournit ni quantité disponible ni prix. Si la sortie dépasse le stock validé, la refuser (409). Le gérant vérifie l’achat puis l’ouvrier peut refaire la demande.
- Deux achats différents le même jour chez le même fournisseur peuvent avoir le même total. L’empreinte déclenche une vérification par le gérant. Elle ne justifie pas de supprimer une photo.

## Contrôle des liens

| Cas | Vérification | Décision proposée |
|---|---|---|
| Deux validations de la même ligne | Un seul mouvement peut porter son ticket_line_id. | Créer mouvement et prix dans la même transaction, une seule fois. |
| Sortie chantier | Le couple article et chantier est sur le mouvement. | Lire le coût enregistré à la sortie, même après un nouvel achat. |
| Écart de comptage | Le mouvement porte stock_count_id et le journal identifie le comptage. | Conserver quantité théorique et quantité comptée. Ne rien ajouter au stock pour un écart nul. |
| Correction OCR | Le journal garde le champ avant et après correction. | Sans intervention humaine, laisser user_id vide. |

Lancer `php tests/verification-modele.php` pour contrôler les calculs. Ce test ne vérifie pas les contraintes MySQL. Les cas du tableau restent à tester après création des tables.

## Passage du téléphone aux tables

- Le serveur lit le rôle dans `users` et le chantier dans `projects`. La quantité positive de la demande devient une sortie négative dans `stock_movements`.
- Les valeurs du comptage vont dans `stock_counts`. Le serveur calcule l’écart à partir de ses mouvements et conserve le lien vers le comptage.
- Un ticket suspect garde sa photo dans `tickets`. La comparaison avec l’original précède la validation. En cas de correction, garder la valeur initiale, la nouvelle et l’auteur dans `correction_log`.
- Le modèle représente les calculs de cet exemple. La protection des sorties répétées décrite dans le [contrat](../api/README.md) nécessite encore un stockage des clés. Voir la [proposition de table et les règles de comptage](README.md#sorties-et-comptages-à-valider-le-5-janvier) avant de modifier les exports.

## Comparaison avec le cahier des charges (#17)

| Point vérifié | Écart ou risque | Proposition |
|---|---|---|
| Conversion du panneau (§ 3.2) | Le cahier parle d’une règle sur l’article. Un même article peut être acheté sous plusieurs formats. | Partir du libellé et du fournisseur dans `label_aliases`, retrouver l’article et son format dans `item_packagings`, puis conserver le facteur sur `ticket_lines`. Si le format est incertain, demander confirmation avant l’entrée. |
| Sortie (§ 3.3) et coût du chantier (§ 3.5) | Recalculer une ancienne sortie au prix actuel changerait le coût du chantier. | Pour chaque sortie du chantier, multiplier la quantité prise par le coût enregistré sur le mouvement. Additionner avant d’arrondir au centime et comparer à `projects.quote_material_amount`. Exclure les ajustements. |
| Droit de compter (§ 3.6 et page 5) | Le § 3.6 cite seulement le scan et la sortie pour l’ouvrier. L’écran mobile prévoit aussi le comptage. | Autoriser l’ouvrier à répondre aux comptages demandés, sans pouvoir modifier directement le stock. Confirmer ce choix à deux et clarifier la consigne avec la prof. |
| Journal des corrections (§ 3.6) | Un mouvement seul ne montre pas les deux valeurs du comptage. Le champ auteur du journal peut être vide. | Pour un comptage manuel, enregistrer ensemble le comptage, l’ajustement éventuel et la correction. Exiger l’auteur connecté et la date. Réserver l’auteur vide aux corrections automatiques. |

Exemple de contrôle du journal : pour le comptage 12, retrouver dans `stock_counts` la personne et la date, dans `stock_movements` un seul ajustement de −5,796 m² lié à ce comptage, et dans `correction_log` la référence au comptage 12 avec 23,184 avant et 17,388 après. La sortie du chantier reste à 51,20 €. Ce contrôle décrit les données attendues avant la création des tables.
