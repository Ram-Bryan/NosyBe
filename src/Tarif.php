<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;

/** Calcul du prix d'une nuit selon sa saison et le jour de la semaine. */
final class Tarif
{
    /** Prix d'une nuit, arrondi à l'ariary le plus proche (0,5 vers le haut). */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $date = Dates::lire($nuit);
        if ($date === null) {
            throw new InvalidArgumentException('La nuit doit être une date valide au format AAAA-MM-JJ.');
        }

        $coefficientSaison = Saison::coefficientPour($nuit);
        $jourSemaine = (int) $date->format('N');
        $coefficientWeekend = in_array($jourSemaine, [5, 6], true) ? 120 : 100;
        $numerateur = $prixBase * $coefficientSaison * $coefficientWeekend;

        return intdiv($numerateur + 5000, 10000);
    }
}
