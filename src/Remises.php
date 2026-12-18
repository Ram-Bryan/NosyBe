<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Règles de remise du devis. */
final class Remises
{
    /** Pourcentage de remise longue durée selon le nombre de nuits (R8). */
    public static function pourcentageLongueDuree(int $nombreNuits): int
    {
        if ($nombreNuits >= 14) {
            return 15;
        }

        if ($nombreNuits >= 7) {
            return 10;
        }

        return 0;
    }

    /**
     * Pourcentage de remise de fidélité selon les séjours terminés (R9).
     * Le booléen indique si au moins une nuit du séjour demandé est en haute saison.
     */
    public static function pourcentageFidelite(
        PDO $db,
        string $email,
        string $jour,
        bool $sejourContientHauteSaison
    ): int {
        if ($sejourContientHauteSaison) {
            return 0;
        }

        $requete = $db->prepare(<<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE statut = 'CONFIRMEE'
              AND depart <= :jour
              AND LOWER(TRIM(email)) = LOWER(TRIM(:email))
            SQL);
        $requete->execute([
            ':jour' => $jour,
            ':email' => $email,
        ]);
        $sejoursTermines = (int) $requete->fetchColumn();

        if ($sejoursTermines >= 5) {
            return 8;
        }

        if ($sejoursTermines >= 2) {
            return 5;
        }

        return 0;
    }
}
