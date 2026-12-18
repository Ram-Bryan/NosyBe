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

    /**
     * Applique la remise la plus forte au sous-total (R10).
     * En cas d'égalité, la remise longue durée est retenue.
     *
     * @return array{type: ?string, pourcentage: int, montant: int}
     */
    public static function calculerRemise(
        int $sousTotal,
        int $pourcentageLongueDuree,
        int $pourcentageFidelite
    ): array {
        if ($pourcentageLongueDuree === 0 && $pourcentageFidelite === 0) {
            return ['type' => null, 'pourcentage' => 0, 'montant' => 0];
        }

        if ($pourcentageLongueDuree >= $pourcentageFidelite) {
            $type = 'longue durée';
            $pourcentage = $pourcentageLongueDuree;
        } else {
            $type = 'fidélité';
            $pourcentage = $pourcentageFidelite;
        }

        $montant = intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'type' => $type,
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }
}
