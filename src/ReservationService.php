<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use RuntimeException;

/** Enregistre une réservation en recalculant le devis sous verrou SQLite. */
final class ReservationService
{
    /**
     * Contrôle la demande et l'enregistre dans une transaction immédiate (R15).
     * Une réponse refusée contient ses erreurs ; les exceptions inattendues sont relancées.
     *
     * @return array{ok: bool, erreurs?: list<string>, id?: int, devis?: array, detail?: array}
     */
    public static function reserver(PDO $db, array $demande, string $jour): array
    {
        $db->exec('BEGIN IMMEDIATE');
        $transactionTerminee = false;

        try {
            $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
            $requete->execute([':id' => $demande['id_bungalow']]);
            $bungalow = $requete->fetch();
            if ($bungalow === false) {
                throw new RefusReservation(['Le bungalow demandé n’existe pas.']);
            }

            $erreurs = ValidationDemande::erreurs($demande, $jour, (int) $bungalow['capacite']);
            if ($erreurs !== []) {
                throw new RefusReservation($erreurs);
            }

            $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
            $conflits = Disponibilite::compterReservationsEnConflit(
                $db,
                $demande['id_bungalow'],
                $demande['arrivee'],
                $demande['depart']
            );
            $nuitsMinimales = SejourMinimal::nuitsMinimales($demande['arrivee'], $demande['depart']);

            $erreurs = [];
            if (count($nuits) < $nuitsMinimales) {
                $erreurs[] = "La durée minimale pour cette période est de {$nuitsMinimales} nuits.";
            }
            if ($conflits > 0) {
                $erreurs[] = 'Le bungalow est indisponible pour cette période.';
            }
            if ($erreurs !== []) {
                throw new RefusReservation($erreurs);
            }

            $detail = [];
            $sousTotal = 0;
            $sejourContientHauteSaison = false;
            foreach ($nuits as $nuit) {
                $prix = Tarif::prixNuit((int) $bungalow['prix_base'], $nuit);
                $detail[] = [$nuit, $prix];
                $sousTotal += $prix;
                if (Saison::coefficientPour($nuit) === 150) {
                    $sejourContientHauteSaison = true;
                }
            }

            $remise = Remises::calculerRemise(
                $sousTotal,
                Remises::pourcentageLongueDuree(count($nuits)),
                Remises::pourcentageFidelite(
                    $db,
                    $demande['email'],
                    $jour,
                    $sejourContientHauteSaison
                )
            );
            $net = $sousTotal - $remise['montant'];
            $taxe = TaxeSejour::calculer($demande['adultes'], count($nuits));
            $joursAvantArrivee = Dates::ecartJours($jour, $demande['arrivee']);
            $acompte = Acompte::calculer($net, $joursAvantArrivee);

            $insertion = $db->prepare(<<<'SQL'
                INSERT INTO reservation (
                    id_bungalow, nom_client, email, arrivee, depart,
                    adultes, enfants, statut, net, taxe, verse, cree_le
                ) VALUES (
                    :id_bungalow, :nom_client, :email, :arrivee, :depart,
                    :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree_le
                )
                SQL);
            $insertion->execute([
                ':id_bungalow' => $demande['id_bungalow'],
                ':nom_client' => $demande['nom_client'],
                ':email' => $demande['email'],
                ':arrivee' => $demande['arrivee'],
                ':depart' => $demande['depart'],
                ':adultes' => $demande['adultes'],
                ':enfants' => $demande['enfants'],
                ':net' => $net,
                ':taxe' => $taxe,
                ':verse' => $acompte,
                ':cree_le' => $jour,
            ]);

            $idReservation = (int) $db->lastInsertId();
            $db->exec('COMMIT');
            $transactionTerminee = true;

            return [
                'ok' => true,
                'id' => $idReservation,
                'devis' => [
                    'nombre_nuits' => count($nuits),
                    'sous_total' => $sousTotal,
                    'remise' => $remise,
                    'net' => $net,
                    'taxe' => $taxe,
                    'total' => $net + $taxe,
                    'acompte' => $acompte,
                ],
                'detail' => $detail,
            ];
        } catch (RefusReservation $refus) {
            return ['ok' => false, 'erreurs' => $refus->erreurs];
        } finally {
            if (!$transactionTerminee) {
                $db->exec('ROLLBACK');
            }
        }
    }
}

/** Refus métier attendu, dont la transaction doit être annulée. */
final class RefusReservation extends RuntimeException
{
    /** @param list<string> $erreurs */
    public function __construct(public readonly array $erreurs)
    {
        parent::__construct('La demande de réservation a été refusée.');
    }
}
