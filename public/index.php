<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Acompte;
use Bungalows\Annulation;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Remises;
use Bungalows\ReservationService;
use Bungalows\Saison;
use Bungalows\SejourMinimal;
use Bungalows\Tarif;
use Bungalows\TaxeSejour;
use Bungalows\ValidationDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /prochaine-arrivee', function (): void {
    $donnees = Flight::request()->data;
    $idBungalow = (int) $donnees->id_bungalow;
    $nombreNuits = (int) $donnees->nombre_nuits;
    $dateDebut = (string) $donnees->date_debut_recherche;
    $db = Base::ouvrir();

    $bungalow = $db->prepare('SELECT id FROM bungalow WHERE id = :id');
    $bungalow->execute([':id' => $idBungalow]);

    if ($bungalow->fetchColumn() === false) {
        $message = ['type' => 'erreur', 'texte' => 'Le bungalow demandé n’existe pas.'];
    } elseif ($nombreNuits < 1 || $nombreNuits > 30) {
        $message = ['type' => 'erreur', 'texte' => 'Le nombre de nuits doit être compris entre 1 et 30.'];
    } elseif (Dates::lire($dateDebut) === null) {
        $message = ['type' => 'erreur', 'texte' => 'La date de début de recherche doit être une vraie date.'];
    } else {
        $arriveeLibre = Disponibilite::prochaineArriveeLibre(
            $db,
            $idBungalow,
            $nombreNuits,
            $dateDebut
        );
        $message = $arriveeLibre === null
            ? ['type' => 'erreur', 'texte' => 'Aucune arrivée libre trouvée dans l’année de recherche.']
            : ['type' => 'ok', 'texte' => "Première arrivée libre pour {$nombreNuits} nuits : {$arriveeLibre}."];
    }

    page([
        'jour' => jourDuFormulaire(),
        'rechercheLibre' => [
            'id_bungalow' => $idBungalow,
            'nombre_nuits' => $nombreNuits,
            'date_debut_recherche' => $dateDebut,
        ],
        'message' => $message,
    ]);
});

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    // 1. Récupérer le bungalow et sa capacité
    $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
    $requete->execute([':id' => $saisie['id_bungalow']]);
    $bungalow = $requete->fetch();

    if (!$bungalow) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => ['Le bungalow demandé n’existe pas.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    // 2. Validation métier (dates, capacité, champs obligatoires…)
    $erreurs = ValidationDemande::erreurs($saisie, $jour, (int) $bungalow['capacite']);

    // 3. Vérification de disponibilité (uniquement si la saisie est valide)
    if ($erreurs === []) {
        $arrivee = Dates::lire($saisie['arrivee']);
        $depart = Dates::lire($saisie['depart']);

        if ($arrivee === null || $depart === null) {
            $erreurs[] = 'Les dates doivent être de vraies dates au format AAAA-MM-JJ.';
        } elseif ($saisie['depart'] <= $saisie['arrivee']) {
            $erreurs[] = 'Le départ doit être strictement après l’arrivée.';
        } else {
            $conflits = Disponibilite::compterReservationsEnConflit(
                $db,
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            );
            if ($conflits > 0) {
                $erreurs[] = 'Le bungalow est indisponible pour cette période.';
            }

            $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
            $minimum = SejourMinimal::nuitsMinimales($saisie['arrivee'], $saisie['depart']);
            if (count($nuits) < $minimum) {
                $erreurs[] = "La durée minimale pour cette période est de {$minimum} nuits.";
            }
        }
    }

    $detail = [];
    $lignes = [];
    if ($erreurs === []) {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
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

        $pourcentageLongueDuree = Remises::pourcentageLongueDuree(count($nuits));
        $pourcentageFidelite = Remises::pourcentageFidelite(
            $db,
            $saisie['email'],
            $jour,
            $sejourContientHauteSaison
        );
        $remise = Remises::calculerRemise(
            $sousTotal,
            $pourcentageLongueDuree,
            $pourcentageFidelite
        );
        $net = $sousTotal - $remise['montant'];
        $taxe = TaxeSejour::calculer($saisie['adultes'], count($nuits));
        $total = $net + $taxe;
        $joursAvantArrivee = Dates::ecartJours($jour, $saisie['arrivee']);
        $acompte = Acompte::calculer($net, $joursAvantArrivee);

        $lignes = [
            ['Nombre de nuits', count($nuits) . ' nuits'],
            ['Sous-total des nuits', $sousTotal],
            [
                $remise['type'] === null
                    ? 'Remise'
                    : 'Remise ' . $remise['type'] . ' (' . $remise['pourcentage'] . ' %)',
                $remise['type'] === null ? 'Aucune' : $remise['montant'],
            ],
            ['Net des nuits après remise', $net],
            ['Taxe de séjour (à payer sur place)', $taxe],
            ['Total du séjour', $total],
            ['Acompte à verser en ligne', $acompte],
        ];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => $erreurs === [],
        ],
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Devis calculé. Bungalow disponible pour cette période.']
            : null,
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    try {
        $reservation = ReservationService::reserver($db, $saisie, $jour);
    } catch (\Throwable $erreur) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => ['Une erreur est survenue pendant l’enregistrement. Veuillez réessayer.'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    if (!$reservation['ok']) {
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'resultat' => [
                'erreurs' => $reservation['erreurs'],
                'lignes' => [],
                'detail' => [],
                'reservable' => false,
            ],
        ]);
        return;
    }

    $devis = $reservation['devis'];
    $remise = $devis['remise'];
    $lignes = [
        ['Nombre de nuits', $devis['nombre_nuits'] . ' nuits'],
        ['Sous-total des nuits', $devis['sous_total']],
        [
            $remise['type'] === null
                ? 'Remise'
                : 'Remise ' . $remise['type'] . ' (' . $remise['pourcentage'] . ' %)',
            $remise['type'] === null ? 'Aucune' : $remise['montant'],
        ],
        ['Net des nuits après remise', $devis['net']],
        ['Taxe de séjour (à payer sur place)', $devis['taxe']],
        ['Total du séjour', $devis['total']],
        ['Acompte versé en ligne', $devis['acompte']],
    ];

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $reservation['detail'],
            'reservable' => false,
        ],
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation n°' . $reservation['id'] . ' confirmée. L’acompte est enregistré comme versé.',
        ],
    ]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $requete = $db->prepare('SELECT * FROM reservation WHERE id = :id');
    $requete->execute([':id' => $id]);
    $reservation = $requete->fetch();

    if (!$reservation) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Cette réservation n’existe pas.'],
        ]);
        return;
    }

    if ($reservation['statut'] !== 'CONFIRMEE') {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.'],
        ]);
        return;
    }

    if (Dates::lire($jour) === null) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'La date d’annulation doit être une vraie date au format AAAA-MM-JJ.'],
        ]);
        return;
    }

    if ($jour >= $reservation['depart']) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Un séjour terminé ne peut pas être annulé.'],
        ]);
        return;
    }

    $joursAvantArrivee = Dates::ecartJours($jour, $reservation['arrivee']);
    $hauteSaison = Saison::coefficientPour($reservation['arrivee']) === 150;
    $montants = Annulation::calculer(
        (int) $reservation['net'],
        (int) $reservation['verse'],
        $joursAvantArrivee,
        $hauteSaison
    );

    $requete = $db->prepare(<<<'SQL'
        UPDATE reservation
        SET statut = 'ANNULEE',
            penalite = :penalite,
            remboursement = :remboursement,
            annulee_le = :annulee_le
        WHERE id = :id AND statut = 'CONFIRMEE'
        SQL);
    $requete->execute([
        ':penalite' => $montants['penalite'],
        ':remboursement' => $montants['remboursement'],
        ':annulee_le' => $jour,
        ':id' => $id,
    ]);

    if ($requete->rowCount() !== 1) {
        page([
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'Cette réservation a déjà été annulée.'],
        ]);
        return;
    }

    $formatAr = static fn (int $montant): string => number_format($montant, 0, ',', ' ') . ' Ar';
    page([
        'jour' => $jour,
        'message' => [
            'type' => 'ok',
            'texte' => 'Annulation enregistrée. Pénalité : ' . $formatAr($montants['penalite'])
                . ' ; remboursement : ' . $formatAr($montants['remboursement'])
                . ' ; reste dû : ' . $formatAr($montants['resteDu']) . '.',
        ],
    ]);
});

Flight::start();
