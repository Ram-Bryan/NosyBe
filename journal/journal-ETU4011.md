# Journal de bord individuel

**Nom et prénom :** RAHARINJATOVO Ianjara Nomena
**Numéro étudiant :** ETU004011
**Binôme avec :** RAMBOLIARISOA Tsihoarana Hasinarivo Bryan (ETU004175)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d’essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026, 12h11 | 1 | Validation des dates, de la capacité et des adultes/durée (R1, R3, R4) | `b4396ff` | Cas capacité Ylang 2/1 ; date invalide avec `curl` ; autres refus combinés vérifiés | Syntaxe PHP vérifiée ; R2 laissé à B |
| 2 | 18/12/2026, 12h55 | 2 | Coefficient saisonnier appliqué à une nuit (R5) | `3e12faf` | Syntaxe PHP vérifiée ; cas saisonniers non exécutés | Coefficients 150/120/100 selon le mois et le jour |
| 3 | 18/12/2026, 12h57 | 2 | Prix par nuit selon la saison et le week-end (R6) | `9de6047` | Syntaxe PHP vérifiée ; exemples de prix non exécutés | Détail nuit par nuit et sous-total ajoutés à `/devis` |
| 4 | 18/12/2026, 13h03 | 2 | Contrôle de la durée minimale selon la période (R7) | `6931477` | Syntaxe PHP vérifiée ; cas R7 fonctionnels non exécutés | Refus R7 ajouté après validation et disponibilité |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `65de0fc` (R2/B) | J'ai demandé de vérifier que la disponibilité était bien reliée aux validations R1/R3/R4 et que la date invalide affichait un seul refus | La disponibilité a été intégrée à `/devis` lors de la fusion du niveau 1 |
| 2 | `9b5b94c` (N2/B) | J'ai vérifié que les noms des méthodes utilisées par le devis (`prixNuit`, remises, taxe, acompte) étaient cohérents, ainsi que le cas d'une arrivée dans moins de 7 jours |  |
| 3 | `77e68ce` (R15/B) | J'ai relu le service : `BEGIN IMMEDIATE` est lancé avant les contrôles et l'insertion ; les refus et les exceptions entraînent un rollback. J'ai aussi vérifié le script de concurrence | `php concurrence.php` s'est exécuté avec succès |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 9b13d0c|
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
