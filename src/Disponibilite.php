<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Requêtes liées à la disponibilité des bungalows. */
final class Disponibilite
{
    /**
     * Compte les réservations confirmées qui chevauchent la période demandée.
     *
     * Les séjours sont des périodes semi-ouvertes : le jour de départ n'est
     * pas une nuit. Deux séjours consécutifs ne se chevauchent donc pas.
     * Une réservation peut être exclue, par exemple lors d'une modification.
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
            FROM reservation
            WHERE id_bungalow = :id_bungalow
              AND statut = 'CONFIRMEE'
              AND arrivee < :depart
              AND depart > :arrivee
              AND (:id_ignore IS NULL OR id <> :id_ignore)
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
