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

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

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
2. Une arrivée le jour d’un départ est possible parce que le premier séjour n’inclut pas la nuit du départ ; le bungalow peut être préparé et accueillir le client suivant ce jour-là.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
