# Journal d'usage de l'IA individuel

**Nom et prénom :** RAMBOLIARISOA Tsihoarana Hasinarivo Bryan
**Numéro étudiant :** ETU004175
**Binôme avec :** RAHARINJATOVO Ianjara Nomena (ETU004011)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12/2026 11h57 | Assistant Codex | Ajouter le comptage SQL des réservations en conflit pour ma tâche R2 | Gardée, avec paramètres liés et période semi-ouverte | J’ai ajouté `Disponibilite::compterReservationsEnConflit()` | Syntaxe PHP vérifiée ; cas fonctionnels à vérifier au branchement | `d6fb681` |
| 2 | 18/12/2026 12h03 | Assistant Codex | Ajouter les fermetures au contrôle SQL de disponibilité | Gardée | J’ai étendu la requête avec un `UNION ALL` sur `fermeture` et gardé les bornes semi-ouvertes | Syntaxe PHP vérifiée ; essais fonctionnels à réaliser après intégration | `68a65d3` |
| 3 | 18/12/2026 12h07 | Assistant Codex | Relier le contrôle de disponibilité à `POST /devis` | Gardée comme intégration partielle de R2 | J’ai ajouté le contrôle de conflits après garde-fous de dates et existence du bungalow | Syntaxe PHP vérifiée ; essais du formulaire à réaliser | `65de0fc` |
| 4 | 18/12/2026 12h55 | Assistant Codex | Ajouter le calcul du pourcentage de remise longue durée selon R8 | Gardée | J’ai créé `Remises::pourcentageLongueDuree()` avec les seuils 7 et 14 nuits | Syntaxe PHP vérifiée ; essais métier à réaliser | `5e343ab` |
| 5 | 18/12/2026 12h59 | Assistant Codex | Ajouter le calcul de la remise de fidélité selon R9 | Gardée | J’ai ajouté le comptage SQL des séjours terminés et les seuils de 5 % et 8 %, avec le cas haute saison en paramètre | Syntaxe PHP vérifiée ; essais métier à réaliser | `933b276` |
| 6 | 18/12/2026 13h03 | Assistant Codex | Choisir et calculer la remise applicable selon R10 | Gardée | J’ai ajouté la sélection du taux le plus fort, la priorité durée en cas d’égalité et l’arrondi entier | Syntaxe PHP vérifiée ; essais métier à réaliser | `8dcc160` |
| 7 | 18/12/2026 13h04 | Assistant Codex | Calculer la taxe de séjour selon R11 | Gardée | J’ai créé `TaxeSejour::calculer()` avec les sept premières nuits seulement | Syntaxe PHP vérifiée ; essais métier à réaliser | `d128ac6` |
| 8 | 18/12/2026 13h10 | Assistant Codex | Calculer l’acompte selon R12 | Gardée | J’ai créé `Acompte::calculer()` avec calcul entier du plafond au millier et paiement intégral à moins de 7 jours | Syntaxe PHP vérifiée ; essais métier à réaliser | `2374dc7` |
| 9 | 18/12/2026 13h17 | Assistant Codex | Intégrer les calculs R8–R12 au devis et afficher le détail financier | Gardée | J’ai relié le prix des nuits de A aux calculs de remise, taxe et acompte, puis ajouté les lignes du devis | Syntaxes PHP vérifiées ; jeux tarifaires de l’énoncé à réaliser | `597b397` |
| 10 | 18/12/2026 13h55 | Assistant Codex | Créer le service transactionnel de réservation conforme à R15 | Gardée | J’ai créé `ReservationService::reserver()` avec revalidation, recalcul du devis et insertion sous `BEGIN IMMEDIATE` | Syntaxe PHP vérifiée ; scénario de concurrence et jeux réservation à réaliser | `71ec88c` |
| 11 | 18/12/2026 13h58 | Assistant Codex | Brancher le formulaire de réservation au service atomique | Gardée | J’ai ajouté `POST /reserver`, qui appelle le service et présente la confirmation ou les refus | Syntaxe PHP vérifiée ; essais réservation à réaliser | `182f2b5` |
| 12 | 18/12/2026 14h03 | Assistant Codex | Écrire le script de preuve de concurrence avec deux connexions SQLite | Gardée | J’ai ajouté une démonstration sur fichiers temporaires : vérification/insertion non atomiques puis verrou immédiat avec `ReservationService` | Syntaxe PHP vérifiée ; script à exécuter | `6d56e5e` |
| 13 | 18/12/2026 14h16 | Assistant Codex | Vérifier la réservation transactionnelle et le script à deux connexions | Résultats conformes | J’ai exécuté `concurrence.php` et des essais de service sur SQLite en mémoire | Deux demandes sans verrou insérées ; verrou protégé puis refus par conflit ; transaction annulée après erreur d'insertion | `77e68ce` |
| 14 | 18/12/2026 15h02 | Assistant Codex | Résoudre les conflits de code entre réservation et annulation, puis relire R13–R14 | Routes conservées ; aucun défaut statique relevé dans l'annulation | J’ai conservé `/reserver` et `/annuler/@id` ainsi que leurs imports | Syntaxe PHP vérifiée ; essais fonctionnels d'annulation à exécuter | `a3c4842` |
| 15 | 18/12/2026 15h23 | Assistant Codex | Implémenter et vérifier les bonus A et B | Code et démonstrations gardés | J’ai ajouté la recherche SQL de date libre, le déclencheur et sa démonstration par INSERT directs | Recherche multi-nuits, horizon bissextile sans date libre et erreur `CHEVAUCHEMENT` vérifiés | À compléter après commit |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle : J’ai compris que BEGIN IMMEDIATE protège la vérification et l’insertion ensemble, tandis que le déclencheur contrôle directement les insertions dans la base.
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :
- R2 — Disponibilité : « Deux séjours se chevauchent si l’arrivée de chacun est avant le départ de l’autre. Le jour du départ n’est pas une nuit, donc un nouveau client peut arriver ce jour-là. »

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
