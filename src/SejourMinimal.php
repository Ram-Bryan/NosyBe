<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

final class SejourMinimal {
    /** Retourne 5 nuits à Noël, 3 en haute saison, sinon 1. */
    public static function nuitsMinimales(string $arrivee, string $depart): int
    {
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        if ($dateArrivee === null || $dateDepart === null || $depart <= $arrivee) {
            throw new InvalidArgumentException('Le séjour doit avoir deux dates valides et un départ après l’arrivée.');
        }

        $hauteSaison = false;
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $moisJour = substr($nuit, 5, 5);
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                return 5;
            }
            if (Saison::coefficientPour($nuit) === 150) {
                $hauteSaison = true;
            }
        }

        return $hauteSaison ? 3 : 1;
    }
}
