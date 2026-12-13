<?php

// Relit les réponses sauvegardées sans contacter Google Vision.
if (PHP_SAPI !== 'cli') {
    exit;
}

$ticket = $argv[1] ?? 'demo';
if ($ticket === 'demo') {
    $file = 'reponse-vision.json';
} elseif (preg_match('/^(0[1-9]|10)$/D', $ticket)) {
    $file = "corpus-10/ticket-$ticket.json";
} else {
    fwrite(STDERR, "Usage : php tests/ocr/relecture.php [demo|01 à 10]\n");
    exit(1);
}

$path = __DIR__ . '/' . $file;
if (!is_readable($path)) {
    fwrite(STDERR, "Réponse locale manquante : $file\n");
    exit(1);
}

require_once __DIR__ . '/../../app/Libraries/LectureVision.php';

try {
    $text = (new App\Libraries\LectureVision())->texte(file_get_contents($path));
} catch (JsonException | UnexpectedValueException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

echo "Lecture enregistrée — $file\n";
echo $text === '' ? "Aucun texte détecté." : $text;
echo PHP_EOL;
