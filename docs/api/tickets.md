# Envoi et suivi d’un ticket (#20)

Proposition à relire avec Nathan pour les issues #14 et #21. Ces routes ne sont pas encore implémentées. Le format des erreurs, la limite de taille et la fréquence de suivi restent à valider.

## Depuis la camionnette

Le gérant ou l’ouvrier connecté prend une photo ou la choisit dans sa galerie. Sans réseau, il garde la photo et l’importe une fois reconnecté. Le mobile réduit l’image avant l’envoi.

1. Le mobile envoie `POST /api/tickets` en `multipart/form-data`, avec un champ `photo` (JPEG ou PNG, 5 Mio maximum après réduction). Le serveur vérifie le contenu de l’image, enregistre le fichier et met le ticket en attente. Il répond sans attendre Google Vision.
2. Le mobile garde l’identifiant reçu. Le serveur fixe source à photo et uploaded_by à l’utilisateur connecté. Il peut quitter l’écran de capture.
3. Tant que l’application est visible, elle consulte `GET /api/tickets/42` toutes les 5 secondes. Elle reprend le suivi à la réouverture. L’ouvrier peut suivre ses propres dépôts, le gérant peut suivre tous les tickets.

Exemple avec le ticket fictif BOIS DEMO, dans une session déjà ouverte.

| Échange | Réponse |
|---|---|
| POST avec `photo=ticket-fictif.png` (fichier) | 202 · `{"id":42,"status":"en_attente"}` |
| GET pendant la lecture | 200 · `{"id":42,"status":"en_traitement"}` |
| GET après lecture, côté ouvrier | 200 · `{"id":42,"status":"a_verifier"}` |
| GET côté gérant | 200 · `{"id":42,"status":"a_verifier","total":"96.80"}` |

Le mobile arrête les requêtes dès que le ticket quitte les deux premiers états. Pour `a_verifier`, il indique que le ticket attend le contrôle du gérant. La lecture seule ne crée aucune entrée en stock. Une fois le ticket validé, le GET renvoie `{"id":42,"status":"valide"}`.

## Si le traitement ne se passe pas comme prévu

- **Doublon possible** — même fichier ou même fournisseur, date et total. Le suivi renvoie 200 et `{"id":42,"status":"doublon"}`. Le gérant compare les deux tickets avant toute entrée en stock. Lui seul reçoit aussi `duplicate_of`, l’identifiant de l’original.
- **Échec de lecture** — après trois tentatives, le GET renvoie 200 et `{"id":42,"status":"erreur","error":{"code":"lecture_impossible","message":"Lecture impossible."}}`. La consultation a réussi. Le gérant peut relancer le traitement sur le même ticket ou le saisir manuellement si la photo est illisible.
- **Connexion interrompue pendant le suivi** — reprendre le GET avec le même identifiant, sans renvoyer la photo.

## Refus de la requête

Exemple de réponse HTTP 413 avant la mise en file.

```json
{"error":{"code":"photo_trop_lourde","message":"Réduisez la photo à 5 Mio maximum."}}
```

| HTTP | Code | Cause |
|---|---|---|
| 401 | session_expiree | Connexion nécessaire |
| 403 | acces_refuse | Ticket d’un autre ouvrier consulté sans le rôle gérant |
| 404 | ticket_inconnu | Identifiant introuvable |
| 413 | photo_trop_lourde | Plus de 5 Mio |
| 415 | format_invalide | Format autre que JPEG ou PNG |
| 422 | photo_invalide | Fichier absent ou image illisible par le serveur |
