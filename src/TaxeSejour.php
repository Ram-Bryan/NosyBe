<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcul de la taxe de séjour. */
final class TaxeSejour
{
    private const AR_PAR_ADULTE_PAR_NUIT = 2000;
    private const NUITS_TAXEES_MAX = 7;

    /** Taxe de 2 000 Ar par adulte et par nuit, sur les sept premières nuits (R11). */
    public static function calculer(int $adultes, int $nombreNuits): int
    {
        $nuitsTaxees = min(self::NUITS_TAXEES_MAX, max(0, $nombreNuits));

        return self::AR_PAR_ADULTE_PAR_NUIT * $adultes * $nuitsTaxees;
    }
}
