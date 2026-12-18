<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;
use Bungalows\ReservationService;

$fichiersTemporaires = [];
$connexions = [];

$ouvrirScenario = static function () use (&$fichiersTemporaires, &$connexions): array {
    $chemin = sys_get_temp_dir() . '/bungalows-concurrence-' . bin2hex(random_bytes(6)) . '.sqlite';
    $fichiersTemporaires[] = $chemin;

    $ouvrirConnexion = static function () use ($chemin): PDO {
        $db = new PDO('sqlite:' . $chemin);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        return $db;
    };

    $premiere = $ouvrirConnexion();
    $premiere->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $premiere->exec(file_get_contents(__DIR__ . '/seed.sql'));
    $seconde = $ouvrirConnexion();
    $seconde->exec('PRAGMA busy_timeout = 0');
    $connexions[] = $premiere;
    $connexions[] = $seconde;

    return [$premiere, $seconde];
};

$insererDemande = static function (PDO $db, array $demande, int $net = 240000): void {
    $requete = $db->prepare(<<<'SQL'
        INSERT INTO reservation (
            id_bungalow, nom_client, email, arrivee, depart,
            adultes, enfants, statut, net, taxe, verse, cree_le
        ) VALUES (
            :id_bungalow, :nom_client, :email, :arrivee, :depart,
            :adultes, :enfants, 'CONFIRMEE', :net, 4000, 72000, '2026-12-18'
        )
        SQL);
    $requete->execute([
        ':id_bungalow' => $demande['id_bungalow'],
        ':nom_client' => $demande['nom_client'],
        ':email' => $demande['email'],
        ':arrivee' => $demande['arrivee'],
        ':depart' => $demande['depart'],
        ':adultes' => $demande['adultes'],
        ':enfants' => $demande['enfants'],
        ':net' => $net,
    ]);
};

$demandeA = [
    'id_bungalow' => 1,
    'nom_client' => 'Client A',
    'email' => 'client-a@exemple.mg',
    'arrivee' => '2027-04-10',
    'depart' => '2027-04-12',
    'adultes' => 1,
    'enfants' => 0,
];
$demandeB = $demandeA;
$demandeB['nom_client'] = 'Client B';
$demandeB['email'] = 'client-b@exemple.mg';
$jour = '2026-12-18';

try {
    echo "A) Vérification puis insertion sans verrou\n";
    [$dbA, $dbB] = $ouvrirScenario();

    $conflitsA = Disponibilite::compterReservationsEnConflit(
        $dbA,
        $demandeA['id_bungalow'],
        $demandeA['arrivee'],
        $demandeA['depart']
    );
    $conflitsB = Disponibilite::compterReservationsEnConflit(
        $dbB,
        $demandeB['id_bungalow'],
        $demandeB['arrivee'],
        $demandeB['depart']
    );
    echo "Vérification A : {$conflitsA} conflit(s) ; vérification B : {$conflitsB} conflit(s).\n";

    if ($conflitsA !== 0 || $conflitsB !== 0) {
        throw new RuntimeException('La période choisie pour la démonstration n’est pas libre au départ.');
    }

    $insererDemande($dbA, $demandeA);
    $insererDemande($dbB, $demandeB);
    $conflitsApresInsertions = Disponibilite::compterReservationsEnConflit(
        $dbA,
        $demandeA['id_bungalow'],
        $demandeA['arrivee'],
        $demandeA['depart']
    );
    echo "Après les deux insertions indépendantes : {$conflitsApresInsertions} réservations en conflit.\n\n";

    echo "B) Vérification et insertion protégées par BEGIN IMMEDIATE\n";
    [$dbA, $dbB] = $ouvrirScenario();

    // Simule la première requête après qu'elle a acquis le verrou, avant son COMMIT.
    $dbA->exec('BEGIN IMMEDIATE');
    $insererDemande($dbA, $demandeA);

    try {
        $resultatB = ReservationService::reserver($dbB, $demandeB, $jour);
        if ($resultatB['ok']) {
            throw new RuntimeException('La seconde réservation aurait dû être bloquée par le verrou.');
        }
        echo 'Seconde tentative pendant le verrou : refusée par les contrôles métier. ';
        echo implode(' ', $resultatB['erreurs']) . "\n";
    } catch (PDOException $erreur) {
        echo "Seconde tentative pendant le verrou : SQLite refuse l’accès concurrent.\n";
    }

    $dbA->exec('COMMIT');

    $resultatApresCommit = ReservationService::reserver($dbB, $demandeB, $jour);
    if ($resultatApresCommit['ok']) {
        throw new RuntimeException('La réservation protégée aurait dû détecter la première réservation.');
    }
    echo 'Après le COMMIT de A, la réservation protégée de B est refusée : ';
    echo implode(' ', $resultatApresCommit['erreurs']) . "\n";
} finally {
    $connexions = [];
    unset($dbA, $dbB);
    foreach ($fichiersTemporaires as $chemin) {
        foreach ([$chemin, $chemin . '-journal', $chemin . '-wal', $chemin . '-shm'] as $fichier) {
            if (is_file($fichier)) {
                unlink($fichier);
            }
        }
    }
}
