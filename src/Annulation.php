<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcul des montants liés à une annulation (R13/R14). */
final class Annulation
{
    /**
     * @return array{pourcentage: int, penalite: int, remboursement: int, resteDu: int}
     */
    public static function calculer(
        int $net,
        int $verse,
        int $joursAvantArrivee,
        bool $hauteSaison
    ): array {
        $pourcentage = self::pourcentagePenalite($joursAvantArrivee, $hauteSaison);
        $penalite = intdiv($net * $pourcentage + 50, 100);

        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'resteDu' => max(0, $penalite - $verse),
        ];
    }

    private static function pourcentagePenalite(int $joursAvantArrivee, bool $hauteSaison): int
    {
        if ($joursAvantArrivee < 0) {
            return 100;
        }

        if ($hauteSaison) {
            return match (true) {
                $joursAvantArrivee >= 28 => 0,
                $joursAvantArrivee >= 14 => 30,
                $joursAvantArrivee >= 4 => 70,
                default => 100,
            };
        }

        return match (true) {
            $joursAvantArrivee >= 14 => 0,
            $joursAvantArrivee >= 7 => 30,
            $joursAvantArrivee >= 2 => 70,
            default => 100,
        };
    }
}
