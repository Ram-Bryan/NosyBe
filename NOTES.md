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
| `public/index.php` | Routes Flight, lecture de la demande et préparation des données envoyées à la vue |
| `src/Base.php` (`Bungalows\Base`) | Ouvre la base SQLite, initialise le schéma et les données, et installe le déclencheur bonus |
| `src/Dates.php` (`Bungalows\Dates`) | Validation des dates et opérations sur les nuits et les écarts en jours |
| `src/ValidationDemande.php` (`Bungalows\ValidationDemande`) | Validation des dates, durée, adultes et capacité (R1, R3, R4) |
| `src/Disponibilite.php` (`Bungalows\Disponibilite`) | Comptage des conflits (R2) et recherche de la prochaine arrivée libre (bonus A) |
| `src/Saison.php` (`Bungalows\Saison`) | Retourne le coefficient de saison d'une nuit (R5) |
| `src/Tarif.php` (`Bungalows\Tarif`) | Calcule le prix d'une nuit selon la saison et le week-end (R6) |
| `src/SejourMinimal.php` (`Bungalows\SejourMinimal`) | Détermine la durée minimale du séjour selon les nuits incluses (R7) |
| `src/Remises.php` (`Bungalows\Remises`) | Calcule les remises de durée et fidélité, puis choisit et calcule la remise retenue (R8–R10) |
| `src/TaxeSejour.php` (`Bungalows\TaxeSejour`) | Calcule la taxe sur les sept premières nuits (R11) |
| `src/Acompte.php` (`Bungalows\Acompte`) | Calcule l'acompte en ligne selon le net et le délai avant l'arrivée (R12) |
| `src/ReservationService.php` (`Bungalows\ReservationService`) | Revalide, recalcule et insère une réservation dans une transaction immédiate (R15) |
| `concurrence.php` | Démontre la course concurrente avec deux connexions SQLite |
| `src/Annulation.php` (`Bungalows\Annulation`) | Calcule la pénalité, le remboursement et le reste dû selon le délai et la haute saison (R13/R14) |
| `bonus-declencheur.sql` | Déclencheur qui refuse une insertion confirmée chevauchant une autre réservation (bonus B) |
| `bonus-declencheur-demo.php` | Vérifie le déclencheur avec deux insertions SQL directes |
| `app/views/accueil.php` | Affichage du formulaire, des résultats et des réservations |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R8 | 6 puis 7 nuits | 0 %, puis 10 % | Comparer aux seuils de `pourcentageLongueDuree()` ; essai à exécuter |
| 2 | R8 | 13 puis 14 nuits | 10 %, puis 15 % | Comparer aux seuils de `pourcentageLongueDuree()` ; essai à exécuter |
| 3 | R9 | Courriel avec majuscules et espaces extérieurs ; départ le jour simulé | Le séjour confirmé terminé est compté malgré les différences de casse et espaces | Essai sur les réservations de démonstration avec variante du courriel ; à exécuter |
| 4 | R9 | Client fidèle, avec au moins une nuit haute saison | Aucune remise de fidélité n'est applicable | Refaire l'exemple E de l'énoncé ; essai à exécuter |
| 5 | R10 | Taux de fidélité égal au taux de durée | Une seule remise est retenue, celle de durée | Comparer `calculerRemise()` à un cas d'égalité ; essai à exécuter |
| 6 | R11 | Séjour de 14 nuits, deux adultes | Taxer 7 nuits seulement : 28 000 Ar | Refaire l'exemple F de l'énoncé ; essai à exécuter |
| 7 | R12 | Arrivée dans exactement 7 jours, puis 6 jours | À 7 jours, acompte de 30 % arrondi au millier ; à 6 jours, net entier | Comparer aux règles de R12 ; essais à exécuter |
| 8 | R15 | Deux demandes vérifient la même période avant insertion | Sans transaction, les deux insertions passent ; avec le service, une seule réservation est confirmée | `php concurrence.php` : deux conflits après les insertions non protégées, puis refus de la seconde demande protégée |
| 9 | R15 | La seconde demande arrive pendant que la première détient le verrou | SQLite bloque la seconde jusqu'à la fin de la transaction ; après le commit, elle est refusée comme occupée | `php concurrence.php` : seconde tentative bloquée, puis refus après le commit de A |
| 10 | Bonus A | Recherche de plusieurs nuits pendant une réservation et une fermeture | Retourner le premier jour où toutes les nuits sont libres | Essai sur une base en mémoire : réservation et fermeture contournées avant de trouver la première date libre |
| 11 | Bonus A | Aucune période disponible dans l'horizon annuel, y compris une année de 366 jours | Retourner aucune date | Essai sur une base en mémoire avec réservation couvrant l'année, cas bissextile compris |
| 12 | Bonus B | Deux INSERT directs sur les mêmes nuits | Le premier passe, le second échoue avec `CHEVAUCHEMENT` | `php bonus-declencheur-demo.php` : premier INSERT accepté, second refusé |

## Table de décision de l'annulation

| Palier (jours avant l'arrivée) | Pénalité hors haute saison | Palier haute saison (seuils doublés) | Pénalité haute saison |
|---|---:|---|---:|
| 14 jours ou plus | 0 % | 28 jours ou plus | 0 % |
| 7 à 13 jours | 30 % | 14 à 27 jours | 30 % |
| 2 à 6 jours | 70 % | 4 à 13 jours | 70 % |
| 0 ou 1 jour, ou arrivée dépassée | 100 % | 0 à 3 jours, ou arrivée dépassée | 100 % |

## Réponses aux questions

1. Deux sejour se chevauchent si : arrivee 1 < depart 2 et arrive2 < depart 1
2. L'arrivée peut avoir lieu le jour du départ d'un autre client parce que le jour du départ n'est pas une nuit réservée. Par exemple, un client quitte le bungalow le matin du 14 janvier, l'équipe fait le ménage dans la journée, puis le client suivant arrive le 14 janvier. Les deux séjours n'ont aucune nuit en commun.
3. Dans l'exemple C, la remise de fidélité est calculable, mais la remise longue durée (10 %) est plus élevée que celle de fidélité (8 %) : R10 interdit de cumuler et retient la plus forte. Dans l'exemple E, la remise de fidélité n'est pas applicable selon R9, car au moins une nuit est en haute saison ; il n'y a donc pas deux remises à comparer.
4. La taxe vaut 2 000 Ar par adulte pour les sept premières nuits seulement. Avec deux adultes : `2 000 × 2 × 7 = 28 000 Ar` ; les sept nuits restantes ne sont pas taxées.
5. La pénalité dépend de la saison de la nuit d'arrivée. Pour une arrivée le 14 juillet, hors haute saison, annuler 13 jours avant donne 30 %. Pour une arrivée le 15 juillet, la nuit d'arrivée est en haute saison : les seuils sont doublés, et 13 jours avant correspond au palier de 4 à 13 jours, donc 70 %. Seule la nuit d'arrivée détermine ce palier spécial.
6. Supprimer la réservation ferait perdre son historique : par exemple l'identité et les dates du séjour, ainsi que ses montants financiers (net, taxe, acompte versé). Après annulation, on perdrait aussi la trace du statut, de la pénalité, du remboursement et de la date d'annulation.
7. Sans verrou, A et B peuvent toutes deux vérifier la même période libre avant qu'aucune insertion n'ait lieu. A insère et valide, puis B insère en se fiant à son contrôle précédent : il y a alors deux réservations qui se chevauchent. `BEGIN IMMEDIATE` prend le verrou d'écriture avant le contrôle de disponibilité. Le second processus ne peut pas faire son contrôle et son insertion pendant que le premier détient ce verrou ; après le commit de A, son contrôle voit le conflit et refuse la réservation.

**Question bonus.** Non. Le déclencheur ajoute une protection au niveau de la base : un INSERT direct ou provenant d'un autre programme ne peut pas créer de chevauchement. `BEGIN IMMEDIATE` reste utile pour verrouiller dès le début la vérification de disponibilité et l'insertion réalisées par l'application, et pour que la seconde demande voie le conflit avant de tenter l'INSERT. Le déclencheur et la transaction protègent donc deux points différents.

## Bogue le plus instructif

- Symptôme : un horizon fixé arbitrairement à 365 jours peut couper trop tôt une recherche qui traverse une année bissextile.
- Cause : une année civile peut durer 366 jours.
- Correction : calculer la date anniversaire à partir du début de recherche, puis générer les arrivées jusqu'à cette borne exclusive.
- Vérification : le cas sans date libre couvre toute l'année calculée et renvoie `null`.
- Leçon : représenter « un an » avec les dates calendaires plutôt qu'un nombre de jours supposé constant.
