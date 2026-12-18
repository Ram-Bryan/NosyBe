<?php
declare(strict_types=1);

namespace Bungalows;
final class ValidationDemande
{
    public static function erreurs(array $demande, string $jour, int $capacite): array {
        $arrivee = Dates::lire($demande['arrivee']);
        $depart = Dates::lire($demande['depart']);
        $dateDuJour = Dates::lire($jour);

        if ($arrivee === null || $depart === null || $dateDuJour === null) {
            return ['Les dates doivent être de vraies dates au format AAAA-MM-JJ.'];
        }

        $erreurs = [];

        if ($demande['arrivee'] < $jour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }
        if ($demande['depart'] <= $demande['arrivee']) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        } elseif ($arrivee->diff($depart)->days > 30) {
            $erreurs[] = 'Le séjour ne peut pas dépasser 30 nuits.';
        }

        if ($demande['adultes'] < 1) {
            $erreurs[] = 'Le séjour doit compter au moins un adulte.';
        }

        if ($demande['enfants'] < 0) {
            $erreurs[] = 'Le nombre d’enfants ne peut pas être négatif.';
        }

        $enfants = max(0, $demande['enfants']);
        $placesOccupees = $demande['adultes'] + intdiv($enfants + 1, 2);
        if ($placesOccupees > $capacite) {
            $erreurs[] = "La capacité du bungalow est dépassée ({$placesOccupees} places nécessaires pour {$capacite}).";
        }

        return $erreurs;
    }
}
