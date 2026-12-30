<?php

namespace App\Libraries;

final class TicketStructure
{
    // Format de la démo : quantité entière et prix HT à deux décimales.
    public function lire(array $lignes): array
    {
        $ticket = ['fournisseur' => null, 'date' => null, 'articles' => [],
            'ht' => null, 'tva' => null, 'ttc' => null, 'alertes' => []];
        $colonnes = null;
        foreach ($lignes as $i => $ligne) {
            $mots = array_column($ligne, 'texte');
            $texte = implode(' ', $mots);
            if ($i === 0 && str_contains($texte, ' - ')) {
                $ticket['fournisseur'] = explode(' - ', $texte)[0];
            }
            if (preg_match('~^Date : (\d\d/\d\d/\d{4})~', $texte, $date)) {
                $ticket['date'] = $date[1];
            }
            if ($texte === 'Article Qte PU HT Total HT') {
                $colonnes = [$ligne[1]['x'], $ligne[2]['x'], $ligne[4]['x']];
                continue;
            }

            $cle = match (true) {
                str_starts_with($texte, 'Sous - total HT') => 'ht',
                str_starts_with($texte, 'TVA ') => 'tva',
                str_starts_with($texte, 'TOTAL TTC') => 'ttc',
                default => null,
            };
            if ($cle !== null) {
                $colonnes = null;
                if ($ticket[$cle] !== null) {
                    $ticket['alertes'][] = "Plusieurs montants pour $cle.";
                }
                $ticket[$cle] = $this->centimes(end($mots));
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
        return preg_match('/^\d+[,.]\d{2}$/D', $texte) ? (int) str_replace([',', '.'], '', $texte) : null;
    }
}
