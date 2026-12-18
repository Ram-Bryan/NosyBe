<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcul de l'acompte à régler en ligne. */
final class Acompte
{
    /** Calcule 30 % du net arrondi au millier supérieur (R12). */
    public static function calculer(int $net, int $joursAvantArrivee): int
    {
        if ($joursAvantArrivee < 7) {
            return $net;
        }

        // ceil(30 % du net / 1 000), calculé sans nombre flottant.
        $milliers = intdiv($net * 30 + 99_999, 100_000);
        $acompte = $milliers * 1_000;

        return min($net, $acompte);
    }
}
