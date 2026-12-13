<?php

namespace App\Libraries;

use UnexpectedValueException;

final class LectureVision
{
    public function texte(string $json): string
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        $response = $data['responses'][0] ?? null;
        if (! is_array($response) || isset($response['error'])) {
            throw new UnexpectedValueException('Réponse Vision invalide ou en erreur.');
        }

        return trim($response['fullTextAnnotation']['text'] ?? '');
    }
}
