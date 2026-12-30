<?php

namespace App\Libraries;

use UnexpectedValueException;

final class LectureVision
{
    private function reponse(string $json): array
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $response = $data['responses'][0] ?? null;
        if (! is_array($response) || isset($response['error'])) {
            throw new UnexpectedValueException('Réponse Vision invalide ou en erreur.');
        }

        return $response;
    }

    public function texte(string $json): string
    {
        return trim($this->reponse($json)['fullTextAnnotation']['text'] ?? '');
    }

    public function lignes(string $json): array
    {
        // La première annotation contient le texte complet.
        $annotations = $this->reponse($json)['textAnnotations'] ?? [];
        $mots = [];
        foreach (array_slice($annotations, 1) as $annotation) {
            $points = $annotation['boundingPoly']['vertices'] ?? [];
            if (count($points) !== 4 || ($annotation['description'] ?? '') === '') {
                continue;
            }
            // Vision omet parfois les coordonnées égales à zéro.
            $ys = array_map(fn ($p) => $p['y'] ?? 0, $points);
            $mots[] = [
                'texte' => $annotation['description'],
                'x' => $points[0]['x'] ?? 0,
                'y' => (min($ys) + max($ys)) / 2,
                'hauteur' => max($ys) - min($ys),
            ];
        }
        usort($mots, fn ($a, $b) => $a['y'] <=> $b['y']);
        $lignes = [];
        foreach ($mots as $mot) {
            if (! $lignes || $mot['y'] - $centre > $tolerance) {
                $lignes[] = [];
                $centre = $mot['y'];
                $tolerance = max(3, $mot['hauteur'] * 0.6);
            }
            $lignes[array_key_last($lignes)][] = $mot;
        }
        foreach ($lignes as $i => $ligne) {
            usort($ligne, fn ($a, $b) => $a['x'] <=> $b['x']);
            $lignes[$i] = $ligne;
        }
        return $lignes;
    }
}
