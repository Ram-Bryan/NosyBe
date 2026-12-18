# Notes du binôme

**Binôme :** RAHARINJATOVO Ianjara Nomena & RAMBOLIARISOA Tsihoarana Hasinarivo Bryan
**Groupe / classe :** B/S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 |Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

| Fichier / classe | Rôle |
|---|---|
| `public/index.php` | Déclare les routes Flight, lit les champs de la demande et prépare les données envoyées à la vue |
| `src/Base.php` (`Bungalows\Base`) | Ouvre la base SQLite et initialise le schéma et les données de démonstration |
| `src/Dates.php` (`Bungalows\Dates`) | Valide les dates et fournit les opérations sur les nuits et les écarts en jours |
| `src/ValidationDemande.php` (`Bungalows\ValidationDemande`) | Vérifie les règles de date, durée, adultes et capacité (R1, R3, R4) |
| `src/Disponibilite.php` (`Bungalows\Disponibilite`) | Compte en une requête SQL les réservations confirmées et fermetures en conflit (R2) |
| `app/views/accueil.php` | Affiche le formulaire, le résultat du devis et les réservations |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. Deux sejour se chevauchent si : arrivee 1 < depart 2 et arrive2 < depart 1
2. L'arrivée peut avoir lieu le jour du départ d'un autre client parce que le jour du départ n'est pas une nuit réservée. Par exemple, un client quitte le bungalow le matin du 14 janvier, l'équipe fait le ménage dans la journée, puis le client suivant arrive le 14 janvier. Les deux séjours n'ont aucune nuit en commun.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
