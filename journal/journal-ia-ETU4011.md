# Journal d'usage de l'IA individuel

**Nom et prénom :** RAHARINJATOVO Ianjara Nomena
**Numéro étudiant :** ETU004011
**Binôme avec :** RAMBOLIARISOA Tsihoarana Hasinarivo Bryan (ETU004175)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12/2026, avant 12h11 (heure du commit) | ChatGPT, GPT-6 | Créer la validation R1/R3/R4 et raccorder la demande à `POST /devis` ; compléter les notes du niveau 1 | Partiellement gardée : validation et notes conservées ; suggestion d'implémenter R2 retirée car cette tâche appartient à B | J'ai demandé le retrait de la disponibilité R2 et gardé uniquement la partie de A | `php -l` ; `curl` pour date invalide (un seul refus), capacité et refus combinés ; R2 à vérifier avec le code de B | `b4396ff` |
| 2 | 18/12/2026, 12h55 | ChatGPT, GPT-6 | Ajouter le coefficient saisonnier d'une nuit selon R5 | Gardée : classe `Saison` retournant 150, 120 ou 100 | Aucune modification du code | `php -l src/Saison.php` ; cas fonctionnels saisonniers non exécutés | `3e12faf` |
| 3 | 18/12/2026, 12h57 | ChatGPT, GPT-6 | Calculer le prix d'une nuit avec saison et week-end (R6), puis afficher le détail et le sous-total | Gardée : classe `Tarif` et détail des nuits dans le devis | J'ai demandé de ne plus créer de commit local après le commit R6 | `php -l src/Tarif.php` et `php -l public/index.php` ; exemples de prix non exécutés | `9de6047` |
| 4 | 18/12/2026, 13h03 | ChatGPT, GPT-6 | Ajouter la durée minimale R7 et l'appliquer aux demandes valides | Gardée : 5 nuits à Noël, 3 si une nuit est en haute saison, sinon 1 ; R7 peut s'ajouter au refus R2 | J'ai demandé d'inscrire le hash après mon commit | `php -l src/SejourMinimal.php` et `php -l public/index.php` ; cas fonctionnels R7 non exécutés | `6931477` |
| 5 | 18/12/2026, 14h23 | Copilot SDK (modèle non communiqué) | Implémenter l'annulation logique et les pénalités R13/R14, et compléter la table de décision | Gardée, à relire et valider personnellement | Aucun commit demandé ; l'ID de route est une chaîne comme le fournit Flight | `php -l` sur les fichiers PHP ; 9 cas de calcul vérifiés (seuils, remboursement, reste dû, arrondi demi-ariary) ; une requête HTTP a renvoyé 500 avant la correction du type de l'ID, route non retestée | `9f94d15`|

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
