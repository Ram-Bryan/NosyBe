<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class Saison
{
    /** Retourne 150 (haute), 120 (moyenne) ou 100 (basse) pour une nuit valide. */
    public static function coefficientPour(string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new InvalidArgumentException('La nuit doit être une date valide au format AAAA-MM-JJ.');
        }

        $moisJour = $date->format('md');

        if (($moisJour >= '0715' && $moisJour <= '0915')
            || $moisJour >= '1215'
            || $moisJour <= '0105') {
            return 150;
        }

        if (($moisJour >= '0501' && $moisJour <= '0714')
            || ($moisJour >= '0916' && $moisJour <= '1130')) {
            return 120;
        }

        return 100;
    }
}
