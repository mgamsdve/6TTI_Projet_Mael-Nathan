<?php

namespace App\Libraries;

final class TicketStructure
{
    // Format de la démo : quantité entière et prix HT à deux décimales.
    public function lire(array $lignes): array
    {
        $ticket = ['fournisseur' => null, 'date' => null, 'articles' => [],
            'ht' => null, 'tva' => null, 'ttc' => null, 'alertes' => [], 'indices' => []];
        $colonnes = null;
        $totauxVus = [];
        foreach ($lignes as $i => $ligne) {
            $mots = array_column($ligne, 'texte');
            $texte = implode(' ', $mots);
            if ($i === 0 && str_contains($texte, ' - ')) {
                $ticket['fournisseur'] = explode(' - ', $texte)[0];
            }
            if (preg_match('~^Date : (\d\d/\d\d/\d{4})~', $texte, $date)) {
                $ticket['date'] = $date[1];
            }
            $titre = mb_strtoupper($texte, 'UTF-8');
            if (preg_match('/^(ARTICLE|DÉSIGNATION|DESIGNATION|LIBELLÉ) (QTE|QTÉ|QUANTITÉ|QTY) PU( HT)? TOTAL HT$/uD', $titre)) {
                $colonnes = [$ligne[1]['x'], $ligne[2]['x'], $ligne[count($ligne) - 2]['x']];
                continue;
            }

            $cle = match (true) {
                preg_match('/^(SOUS[ -]*)?TOTAL HT\b/', $titre) === 1 => 'ht',
                str_starts_with($titre, 'TVA ') => 'tva',
                str_starts_with($titre, 'TOTAL TTC ') => 'ttc',
                default => null,
            };
            if ($cle !== null) {
                $colonnes = null;
                if (isset($totauxVus[$cle])) {
                    $ticket['alertes'][] = "Plusieurs montants pour $cle. Vérifier la photo.";
                    $ticket[$cle] = null;
                } else {
                    if (end($mots) === '€') {
                        array_pop($mots);
                    }
                    $ticket[$cle] = $this->centimes(end($mots));
                }
                $totauxVus[$cle] = true;
                continue;
            }
            if ($colonnes === null) {
                continue;
            }

            [$q, $pu, $total] = $colonnes;
            $champs = [[], [], [], []];
            foreach ($ligne as $mot) {
                $x = $mot['x'];
                $index = match (true) {
                    $x < $q => 0, $x < $pu => 1, $x < $total => 2, default => 3,
                };
                $champs[$index][] = $mot['texte'];
            }
            [$nom, $quantite, $prix, $montant] = array_map(fn ($c) => implode(' ', $c), $champs);
            $prix = $this->centimes($prix);
            $montant = $this->centimes($montant);
            $quantite = ctype_digit($quantite) ? (int) $quantite : null;
            if ($nom === '' || ! $quantite || $prix === null || $montant === null || $quantite * $prix !== $montant) {
                $ticket['alertes'][] = "Ligne à contrôler : $texte";
            }
            $ticket['articles'][] = compact('nom', 'quantite', 'prix', 'montant');
        }
        if (! $lignes) {
            $ticket['alertes'][] = 'Aucun texte détecté. Reprendre la photo.';
        } elseif (! $ticket['articles']) {
            // Le symbole € permet de montrer les valeurs douteuses sans les additionner.
            foreach ($lignes as $ligne) {
                $texte = implode(' ', array_column($ligne, 'texte'));
                preg_match_all('/(?:€\s*[\d.,]+|[\d.,]+\s*€)/u', $texte, $trouves);
                foreach ($trouves[0] as $valeur) {
                    if (! in_array($valeur, $ticket['indices'], true)) {
                        $ticket['indices'][] = $valeur;
                    }
                }
            }
            $ticket['ht'] = $ticket['tva'] = $ticket['ttc'] = null;
            $ticket['alertes'][] = 'Colonnes non reconnues. Vérifier les montants sur la photo.';
        } elseif (in_array(null, [$ticket['ht'], $ticket['tva'], $ticket['ttc']], true)
            || array_sum(array_column($ticket['articles'], 'montant')) !== $ticket['ht']
            || $ticket['ht'] + $ticket['tva'] !== $ticket['ttc']) {
            $ticket['alertes'][] = 'Totaux absents ou incohérents.';
        }
        return $ticket;
    }

    private function centimes(string $texte): ?int
    {
        $texte = preg_replace('/€$/u', '', $texte);
        return preg_match('/^\d+[,.]\d{2}$/D', $texte) ? (int) str_replace([',', '.'], '', $texte) : null;
    }
}
