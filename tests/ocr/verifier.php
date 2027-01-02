<?php

// Vérification locale des exemples, sans appel à Vision ni connexion à MySQL.
require_once __DIR__ . '/../../app/Libraries/LectureVision.php';

function verifier(bool $ok, string $test): void
{
    if (! $ok) {
        throw new RuntimeException($test);
    }
    echo "OK — $test\n";
}

$vision = new App\Libraries\LectureVision();
foreach (['reponse-vision' => '96,80', 'corpus-10/ticket-07' => '4990 €', 'corpus-10/ticket-10' => ''] as $nom => $attendu) {
    $texte = $vision->texte(file_get_contents(__DIR__ . "/$nom.json"));
    verifier($attendu === '' ? $texte === '' : str_contains($texte, $attendu), $nom);
}
foreach (['{', '{}', '{"responses":[{"error":{"code":403}}]}'] as $json) {
    try {
        $vision->texte($json);
        throw new RuntimeException("Réponse acceptée à tort : $json");
    } catch (JsonException | UnexpectedValueException $e) {
        echo "OK — réponse rejetée\n";
    }
}
