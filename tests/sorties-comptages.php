<?php
// Essai isolé de deux règles du modèle. La base disparaît à la fin du script.
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(<<<'SQL'
PRAGMA foreign_keys = ON;
CREATE TABLE users (id INTEGER PRIMARY KEY);
INSERT INTO users VALUES (7), (8);
CREATE TABLE stock_counts (
    id INTEGER PRIMARY KEY,
    status TEXT NOT NULL,
    counted_by INTEGER REFERENCES users(id),
    counted_at TEXT,
    theoretical_qty NUMERIC,
    counted_qty NUMERIC CHECK (counted_qty >= 0),
    CHECK (
        (status = 'a_faire' AND counted_by IS NULL AND counted_at IS NULL AND counted_qty IS NULL)
        OR (status = 'fait' AND counted_by IS NOT NULL AND counted_at IS NOT NULL
            AND theoretical_qty IS NOT NULL AND counted_qty IS NOT NULL)
    )
);
CREATE TABLE stock_movements (id INTEGER PRIMARY KEY, quantity NUMERIC NOT NULL);
CREATE TABLE output_requests (
    user_id INTEGER NOT NULL REFERENCES users(id),
    request_key TEXT NOT NULL,
    request_data TEXT NOT NULL,
    movement_id INTEGER NOT NULL UNIQUE REFERENCES stock_movements(id),
    response_data TEXT NOT NULL,
    PRIMARY KEY (user_id, request_key)
);
SQL);

function verifierCas(bool $ok, string $test): void
{
    if (! $ok) {
        throw new RuntimeException($test);
    }
    echo "OK — $test\n";
}

$db->exec("INSERT INTO stock_counts (id, status) VALUES (12, 'a_faire')");
$sql = "UPDATE stock_counts SET status='fait', counted_by=?, counted_at=?,
    theoretical_qty=23.184, counted_qty=? WHERE id=12";
$date = '2026-12-15 10:00:00';
foreach (['auteur absent' => [null, $date, 17.388], 'date absente' => [7, null, 17.388],
          'quantité absente' => [7, $date, null], 'quantité négative' => [7, $date, -1]] as $cas => $valeurs) {
    try {
        $db->prepare($sql)->execute($valeurs);
        throw new RuntimeException("Accepté à tort : $cas");
    } catch (PDOException $e) {
        verifierCas($e->getCode() === '23000', "Comptage refusé : $cas");
    }
}
$db->prepare($sql)->execute([7, $date, 0]);
verifierCas($db->query("SELECT COUNT(*) FROM stock_counts WHERE status='fait' AND counted_qty=0 AND counted_by=7")->fetchColumn() == 1, 'Zéro compté avec auteur et date');

// Les données de cet exemple ont déjà été vérifiées et mises dans le même ordre.
function sortir(PDO $db, int $user, string $cle, array $donnees): array
{
    $json = json_encode($donnees, JSON_THROW_ON_ERROR);
    $db->beginTransaction();
    try {
        $chercher = $db->prepare('SELECT * FROM output_requests WHERE user_id=? AND request_key=?');
        $chercher->execute([$user, $cle]);
        $demande = $chercher->fetch(PDO::FETCH_ASSOC);
        if ($demande) {
            $db->commit();
            return $demande['request_data'] === $json
                ? json_decode($demande['response_data'], true, flags: JSON_THROW_ON_ERROR)
                : [409, 'cle_reutilisee'];
        }
        $db->prepare('INSERT INTO stock_movements (quantity) VALUES (?)')->execute([-$donnees['quantity']]);
        $id = (int) $db->lastInsertId();
        $reponse = [201, $id];
        $db->prepare('INSERT INTO output_requests VALUES (?, ?, ?, ?, ?)')
            ->execute([$user, $cle, $json, $id, json_encode($reponse)]);
        $db->commit();
        return $reponse;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

$panneau = ['project_id' => 8, 'item_id' => 4, 'quantity' => '5.796'];
$premiere = sortir($db, 7, '52', $panneau);
verifierCas($premiere[0] === 201 && sortir($db, 7, '52', $panneau) === $premiere, 'Même réponse après une coupure');
verifierCas(sortir($db, 7, '52', ['project_id' => 9] + $panneau) === [409, 'cle_reutilisee'], 'Autre chantier refusé avec le même numéro');
verifierCas($db->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn() == 1, 'Un seul mouvement enregistré');
verifierCas(sortir($db, 8, '52', $panneau)[1] !== $premiere[1], 'Numéros indépendants entre utilisateurs');
try {
    sortir($db, 99, '53', $panneau);
    throw new RuntimeException('Utilisateur inconnu accepté');
} catch (PDOException $e) {
    verifierCas($e->getCode() === '23000' && $db->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn() == 2, 'Échec de la demande, mouvement annulé');
}
