# Lecture d’un ticket — premier diagramme de classes

La démo locale utilise ces classes. Le contrôleur choisit une image et une réponse enregistrée. LectureVision ne connaît ni le navigateur ni le chemin des fichiers. Le même lecteur sert à la page et au test en ligne de commande.

```mermaid
classDiagram
    BaseController <|-- DemoOcr
    DemoOcr ..> LectureVision : lit la réponse
    class DemoOcr {
        +index() string
    }
    class LectureVision {
        +texte(string json) string
    }
```

## Spécification de LectureVision.texte

Entrée : réponse JSON de Google Vision pour une image. Sortie : texte reconnu, sans espaces superflus aux extrémités. Une chaîne vide indique qu’aucun texte n’a été détecté. Un JSON invalide ou une erreur du service interrompt la lecture.

La reconstruction des lignes reste à concevoir. Sur le ticket net, les prix et les libellés des totaux ne sont pas sur les mêmes lignes dans le texte brut. Le prochain essai devra comparer les positions verticales des mots et vérifier l’association des trois montants avec HT, TVA et TTC. Préparer le GNS de cette méthode avant de la programmer.
