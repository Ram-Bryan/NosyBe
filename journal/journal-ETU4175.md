# Journal de bord individuel

**Nom et prénom :** RAMBOLIARISOA Tsihoarana Hasinarivo Bryan
**Numéro étudiant :** ETU004175
**Binôme avec :** RAHARINJATOVO Ianjara Nomena (ETU004011)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026 11h57 | 1 | Comptage SQL des réservations confirmées en conflit (R2) | `d6fb681` | Syntaxe PHP vérifiée ; jeux de chevauchement à vérifier lors du branchement | Fonction ajoutée dans `Disponibilite` |
| 2 | 18/12/2026 12h03| 1 | Ajout des périodes de fermeture au comptage des conflits (R2) | `68a65d3` | Syntaxe PHP vérifiée ; essais fermeture à refaire après intégration | Requête unique sur réservations confirmées et fermetures |
| 3 | 18/12/2026 12h07 | 1 | Branchement du contrôle R2 sur `POST /devis` | `65de0fc` | Syntaxe PHP vérifiée ; essais formulaire à réaliser | La validation complète R1, R3 et R4 reste à intégrer avec la personne A |
| 4 | 18/12/2026 12h13 | 1 | Réponse à la question 2 dans `NOTES.md` | `6e89ee2` | Explication du chevauchement des nuits et du ménage entre deux clients | Départ et arrivée le même jour ne partagent aucune nuit |
| 5 | 18/12/2026 12h56 | 2 | Calcul du pourcentage de remise longue durée (R8) | `5e343ab` | Seuils 7 nuits : 10 % ; 14 nuits : 15 % | Méthode ajoutée dans `Remises` |
| 6 | 18/12/2026 12h59 | 2 | Calcul du pourcentage de remise de fidélité (R9) | `933b276` | Syntaxe PHP vérifiée ; jeux de fidélité à faire | Le calcul de haute saison est fourni en paramètre par l'appelant |
| 7 | 18/12/2026 13h03 | 2 | Choix et calcul de la remise retenue (R10) | `8dcc160` | Remise la plus forte retenue ; égalité favorable à la durée ; arrondi à l'ariary | Méthode ajoutée dans `Remises` |
| 8 | 18/12/2026 13h04 | 2 | Calcul de la taxe de séjour (R11) | `d128ac6` | 2 000 Ar par adulte, sur 7 nuits au plus | Méthode ajoutée dans `TaxeSejour` |
| 9 | 18/12/2026 13h10 | 2 | Calcul de l’acompte (R12) | `2374dc7` | 30 % du net arrondi au millier supérieur ; net entier si arrivée dans moins de 7 jours | Méthode ajoutée dans `Acompte` |
| 10 | 18/12/2026 13h17 | 2 | Intégration du devis complet dans `POST /devis` | `597b397` | Appel tarif, remises, taxe et acompte ; rendu des montants | Assemblage réalisé après fusion des méthodes R5–R7 de la personne A |
| 11 | 18/12/2026 13h21 | 2 | Compléter les notes de calcul financier (R8–R12) | `9b5b94c` | Architecture, cas limites et réponses aux questions 3 et 4 décrits | Cas d’essai fonctionnels à exécuter |
| 12 | 18/12/2026 13h55 | 3 | Création du service de réservation atomique (R15) | `71ec88c` | Début `BEGIN IMMEDIATE`, recalcul des règles et devis, insertion puis `COMMIT` ; refus/exception avec `ROLLBACK` | Service ajouté dans `ReservationService` |
| 13 | 18/12/2026 13h58 | 3 | Branchement de `POST /reserver` au service atomique | `182f2b5` | Confirmation avec numéro et acompte ; affichage des refus | Route reliée au service transactionnel |
| 14 | 18/12/2026 14h03 | 3 | Démonstration de concurrence avec deux connexions (R15) | `6d56e5e` | Base temporaire ; course sans verrou et verrou immédiat | Script ajouté dans `concurrence.php` |
| 15 | 18/12/2026 14h11 | 3 | Documenter la course concurrente et le verrou immédiat | `784d944` | Séquence sans verrou et effet de `BEGIN IMMEDIATE` expliqués | Réponse ajoutée dans `NOTES.md` |
| 16 | 18/12/2026 14h16 | 3 | Vérifier le service et le script de concurrence (R15) | `77e68ce` | Deux insertions non protégées ; verrou occupé ; refus après commit ; rollback sur exception | Script et essais SQLite en mémoire réussis |
| 17 | 18/12/2026 15h23 | Bonus | Réaliser les bonus A et B | À compléter après commit | Prochaine arrivée libre, déclencheur anti-chevauchement et démonstration directe | Horizon annuel (dont année bissextile) vérifié en mémoire ; démo du déclencheur réussie |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b4396ff` | Relecture de R1/R3/R4 : prévoir le refus d'un nombre d'enfants négatif ; la validation actuelle pourrait sous-estimer les places occupées sur un POST direct | Correction ajoutée dans `9bc385c` |
| 2 | `6931477` | Relecture statique de R5–R7 (commits `3e12faf`, `9de6047`, `6931477`) : bornes saisonnières, nuits de vendredi/samedi, arrondi et nuits incluses pour le minimum sont cohérents ; aucune correction de code relevée | Aucune correction demandée ; jeux A–D et cas R7 restent à vérifier |
| 3 | `9f94d15` | Relecture statique de R13–R14 : paliers, saison de la nuit d'arrivée, arrondis, remboursement et reste dû cohérents ; aucun défaut relevé | Aucune correction demandée ; essais fonctionnels d'annulation à exécuter |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | 8a1c34e |
| 3 | `niveau-3` | 02daf2c |
