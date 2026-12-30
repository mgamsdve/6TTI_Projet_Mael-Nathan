# Lecture d’un ticket — premier diagramme de classes

La démo locale utilise ces classes. Le contrôleur choisit une image et une réponse enregistrée. LectureVision ne connaît ni le navigateur ni le chemin des fichiers. Le même lecteur sert à la page et au test en ligne de commande.

```mermaid
classDiagram
    BaseController <|-- DemoOcr
    DemoOcr ..> LectureVision : lit la réponse
    DemoOcr ..> TicketStructure : lit les colonnes
    class TicketStructure {
        +lire(array lignes) array
    }
    class DemoOcr {
        +index() string
    }
    class LectureVision {
        +texte(string json) string
        +lignes(string json) array
    }
```

## Spécification de LectureVision.texte

Entrée : réponse JSON de Google Vision pour une image. Sortie : texte reconnu, sans espaces superflus aux extrémités. Une chaîne vide indique qu’aucun texte n’a été détecté. Un JSON invalide ou une erreur du service interrompt la lecture.

## Regroupement des mots

![GNS du regroupement](regroupement.svg)

Vision renvoie les trois montants en fin de texte. Sur la photo, 80,00 et Sous-total HT sont à la même hauteur. On compare donc le centre vertical de chaque mot au premier de sa ligne. La tolérance de 60 % de sa hauteur, avec un minimum de 3 pixels, absorbe les petits décalages du ticket net. Une photo très inclinée peut fausser ce regroupement.

Le début des colonnes Qté, PU et Total sert ensuite de repère horizontal. Le 200 de « BOITE 200 » reste dans le libellé car il est à gauche de Qté. Les contrôles portent sur la multiplication de chaque ligne, la somme HT et le total TTC.
