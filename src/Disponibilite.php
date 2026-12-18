<?php
declare(strict_types=1);

namespace Bungalows;

use InvalidArgumentException;
use PDO;

/** Requêtes liées à la disponibilité des bungalows. */
final class Disponibilite
{
    /**
     * Compte les réservations confirmées et fermetures qui chevauchent la période.
     *
     * Les périodes sont semi-ouvertes : le jour de départ ou de fin n'est pas
     * une nuit bloquée. Une réservation peut être exclue lors d'une modification.
     */
    public static function compterReservationsEnConflit(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservationIgnoree = null
    ): int {
        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM (
                SELECT id
                FROM reservation
                WHERE id_bungalow = :id_bungalow
                  AND statut = 'CONFIRMEE'
                  AND arrivee < :depart
                  AND depart > :arrivee
                  AND (:id_ignore IS NULL OR id <> :id_ignore)

                UNION ALL

                SELECT id
                FROM fermeture
                WHERE id_bungalow = :id_bungalow
                  AND debut < :depart
                  AND fin > :arrivee
            ) AS conflits
            SQL;

        $requete = $db->prepare($sql);
        $requete->bindValue(':id_bungalow', $idBungalow, PDO::PARAM_INT);
        $requete->bindValue(':arrivee', $arrivee, PDO::PARAM_STR);
        $requete->bindValue(':depart', $depart, PDO::PARAM_STR);
        $requete->bindValue(':id_ignore', $idReservationIgnoree, $idReservationIgnoree === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $requete->execute();

        return (int) $requete->fetchColumn();
    }

    /** Première arrivée offrant `$nombreNuits` nuits consécutives libres dans l'année de recherche. */
    public static function prochaineArriveeLibre(
        PDO $db,
        int $idBungalow,
        int $nombreNuits,
        string $dateDebutRecherche
    ): ?string {
        $dateDebut = Dates::lire($dateDebutRecherche);
        if ($dateDebut === null) {
            throw new InvalidArgumentException('La date de début de recherche doit être valide.');
        }
        if ($nombreNuits < 1) {
            throw new InvalidArgumentException('Le nombre de nuits doit être positif.');
        }

        $sql = <<<'SQL'
            WITH RECURSIVE candidats(arrivee, decalage) AS (
                SELECT :date_debut, 0
                UNION ALL
                SELECT date(arrivee, '+1 day'), decalage + 1
                FROM candidats
                WHERE decalage + 1 < :horizon
            )
            SELECT candidats.arrivee
            FROM candidats
            WHERE NOT EXISTS (
                SELECT 1
                FROM reservation r
                WHERE r.id_bungalow = :id_reservation
                  AND r.statut = 'CONFIRMEE'
                  AND r.arrivee < date(candidats.arrivee, '+' || :nuits_reservation || ' days')
                  AND r.depart > candidats.arrivee
            )
              AND NOT EXISTS (
                SELECT 1
                FROM fermeture f
                WHERE f.id_bungalow = :id_fermeture
                  AND f.debut < date(candidats.arrivee, '+' || :nuits_fermeture || ' days')
                  AND f.fin > candidats.arrivee
            )
            ORDER BY candidats.decalage
            LIMIT 1
            SQL;

        $requete = $db->prepare($sql);
        $requete->bindValue(':date_debut', $dateDebutRecherche, PDO::PARAM_STR);
        $horizon = (int) $dateDebut->diff($dateDebut->modify('+1 year'))->format('%a');
        $requete->bindValue(':horizon', $horizon, PDO::PARAM_INT);
        $requete->bindValue(':id_reservation', $idBungalow, PDO::PARAM_INT);
        $requete->bindValue(':nuits_reservation', $nombreNuits, PDO::PARAM_INT);
        $requete->bindValue(':id_fermeture', $idBungalow, PDO::PARAM_INT);
        $requete->bindValue(':nuits_fermeture', $nombreNuits, PDO::PARAM_INT);
        $requete->execute();

        $arrivee = $requete->fetchColumn();
        return $arrivee === false ? null : (string) $arrivee;
    }
}
