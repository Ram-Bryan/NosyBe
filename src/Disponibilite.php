<?php
declare(strict_types=1);

namespace Bungalows;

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
}
