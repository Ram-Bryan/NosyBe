<?php
declare(strict_types=1);

namespace Bungalows;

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
}
