<?php

namespace App\Controllers;

use App\Libraries\LectureVision;
use App\Libraries\TicketStructure;
use CodeIgniter\Exceptions\PageNotFoundException;

class DemoOcr extends BaseController
{
    public function index(): string
    {
        $exemples = [
            'net' => ['Ticket net', 'ticket-fictif', 'reponse-vision'],
            'pli' => ['Ticket plié', 'corpus-10/ticket-07', 'corpus-10/ticket-07'],
            'illisible' => ['Photo illisible', 'corpus-10/ticket-10', 'corpus-10/ticket-10'],
        ];
        $choix = $this->request->getGet('cas') ?? 'net';
        if (! is_string($choix) || ! isset($exemples[$choix])) {
            throw PageNotFoundException::forPageNotFound();
        }

        [, $image, $json] = $exemples[$choix];
        $dir = ROOTPATH . 'tests/ocr/';
        if (! is_readable($dir . $image . '.png') || ! is_readable($dir . $json . '.json')) {
            throw PageNotFoundException::forPageNotFound('Exemple OCR absent.');
        }

        $vision = new LectureVision();
        $reponse = file_get_contents($dir . $json . '.json');
        $lignes = $vision->lignes($reponse);

        return view('demo_ocr', [
            'choix' => $choix,
            'exemples' => $exemples,
            'photo' => base64_encode(file_get_contents($dir . $image . '.png')),
            'texte' => $vision->texte($reponse),
            'ticket' => (new TicketStructure())->lire($lignes),
        ]);
    }
}
