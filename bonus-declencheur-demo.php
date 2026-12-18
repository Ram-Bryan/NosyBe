<?php
declare(strict_types=1);

$chemin = sys_get_temp_dir() . '/bungalows-trigger-' . bin2hex(random_bytes(6)) . '.sqlite';
$db = null;

try {
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
    $db->exec(file_get_contents(__DIR__ . '/bonus-declencheur.sql'));

    echo "INSERT direct n°1 : ";
    $db->exec(<<<'SQL'
        INSERT INTO reservation (
            id_bungalow, nom_client, email, arrivee, depart,
            adultes, enfants, statut, net, taxe, verse, cree_le
        ) VALUES (
            1, 'Essai Déclencheur A', 'trigger-a@exemple.mg',
            '2027-04-10', '2027-04-12', 1, 0, 'CONFIRMEE',
            240000, 4000, 72000, '2026-12-18'
        )
        SQL);
    echo "accepté\n";

    echo "INSERT direct n°2 sur les mêmes nuits : ";
    try {
        $db->exec(<<<'SQL'
            INSERT INTO reservation (
                id_bungalow, nom_client, email, arrivee, depart,
                adultes, enfants, statut, net, taxe, verse, cree_le
            ) VALUES (
                1, 'Essai Déclencheur B', 'trigger-b@exemple.mg',
                '2027-04-10', '2027-04-12', 1, 0, 'CONFIRMEE',
                240000, 4000, 72000, '2026-12-18'
            )
            SQL);
        throw new RuntimeException('Le déclencheur aurait dû refuser le second INSERT.');
    } catch (PDOException $erreur) {
        if (!str_contains($erreur->getMessage(), 'CHEVAUCHEMENT')) {
            throw $erreur;
        }
        echo "refusé avec CHEVAUCHEMENT\n";
    }

    $nombre = (int) $db->query(<<<'SQL'
        SELECT COUNT(*)
        FROM reservation
        WHERE id_bungalow = 1
          AND arrivee = '2027-04-10'
          AND depart = '2027-04-12'
          AND statut = 'CONFIRMEE'
        SQL)->fetchColumn();
    if ($nombre !== 1) {
        throw new RuntimeException('Le nombre de réservations conservées est incorrect.');
    }
} finally {
    $db = null;
    foreach ([$chemin, $chemin . '-journal', $chemin . '-wal', $chemin . '-shm'] as $fichier) {
        if (is_file($fichier)) {
            unlink($fichier);
        }
    }
}
