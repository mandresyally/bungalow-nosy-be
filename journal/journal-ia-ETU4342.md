# Journal d'usage de l'IA individuel

**Nom et prénom :** RANOMENJANAHARY Mandresy Ally
**Numéro étudiant :** ETU4342
**Binôme avec :** personne, mon binome s'est reduit a moi tout seul

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 0 | *(exemple)* 11h10 | Assistant X, modèle Y | Condition de chevauchement de deux périodes | Modifiée | `<=` remplacé par `<` après le tableau à la main | Tableau de l'énoncé : 4 cas sur 4 | `a1b2c3d` |
| 1 | 09h50 | Claude Code (Anthropic), modele Opus 5 | La condition de chevauchement de deux periodes, et comment la mettre en SQL (R2) | Gardee apres verification | J'ai refait le tableau des 4 cas a la main avant d'accepter la condition `arrivee1 < depart2 ET arrivee2 < depart1` | Les 4 cas du tableau du 3, puis les 7 essais de disponibilite | `9dbd5c8` |
| 2 | 10h08 | Claude Code (Anthropic), modele Opus 5 | L'ordre dans lequel afficher les refus dans la route `POST /devis` | Modifiee | J'ai regroupe les refus de date (format, ordre des dates, arrivee passee) en un seul bloc qui s'affiche tout seul, d'apres le 2.4 | Un petit script `curl` sur les 16 essais du 3 : 16 sur 16 | `528eab4` |
| 3 | 10h41 | Claude Code (Anthropic), modele Opus 5 | Comment coder les bornes de saison de R5, surtout celle qui passe le 31 decembre | Modifiee | La premiere version comparait des dates completes, je l'ai passee en comparaison de "MM-JJ" avec deux tests separes pour la fin d'annee | J'ai teste les 14 bornes du tableau R5 une par une avant d'aller plus loin | `1ea27d5` |
| 4 | 12h02 | Claude Code (Anthropic), modele Opus 5 | Les formules d'arrondi en entier pour la remise, la taxe et l'acompte | Modifiee | On m'a d'abord propose un arrondi au plus proche pour l'acompte, or R12 dit au millier **superieur**. J'ai remplace par `intdiv(x + d - 1, d)` | Les 7 acomptes du sujet, dont le cas E qui tombe pile sur 405 000 et ne doit pas monter a 406 000 | `2c9bc3c` |
| 5 | 12h32 | Claude Code (Anthropic), modele Opus 5 | M'aider a formuler la reponse a la question 3, non cumulable contre non applicable | Modifiee | J'ai rajoute moi meme le contre exemple du sejour de 7 nuits avec 15 % de fidelite, c'est ce qui m'a fait comprendre la difference | Relu en comparant avec les cas C et E du sujet | `0df5438` |
| 6 | 15h00 | Claude Code (Anthropic), modele Opus 5 | Ecrire les classes du niveau 3 : les paliers de penalite, la transaction `BEGIN IMMEDIATE`, l'annulation logique | Gardee | Aucune modification de ma part sur le code livre | Verifie par les jeux d'essai du 5 : les 7 cas d'annulation, puis les 34 essais du niveau 3 passent | `aaf0796`, `a47d2e8`, `356f17f` |
| 7 | 15h05 | Claude Code (Anthropic), modele Opus 5 | Ecrire le script de preuve de concurrence demande au 5 | Gardee | Aucune modification de ma part | Execution du script : 2 reservations sans verrou, 1 seule avec `BEGIN IMMEDIATE` | `abd0e2a` |
| 8 | 15h07 | Claude Code (Anthropic), modele Opus 5 | Rediger la table de decision de l'annulation et les reponses aux questions 5, 6 et 7 | Gardee | Aucune modification de ma part | Table de decision recoupee palier par palier avec le tableau du 2.3 | `4943306`, `12c9128` |
| 9 | 15h35 | Claude Code (Anthropic), modele Opus 5 | Ecrire les deux bonus : la recherche de date libre et le declencheur SQL | Gardee | Aucune modification de ma part sur le code livre | 9 essais sur la recherche, recoupes avec `Disponibilite` ; trois INSERT directs pour le declencheur | `e7aee2e`, `34b2063`, `e913873` |
| 10 | 15h55 | Claude Code (Anthropic), modele Opus 5 | Rediger la reponse a la question bonus sur `BEGIN IMMEDIATE` | Gardee | Aucune modification de ma part | Verifie en tapant un INSERT chevauchant a la main dans `sqlite3` : `CHEVAUCHEMENT (19)` | `97488c8` |
| 11 | | | | | | | |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré :
2. Une chose comprise grâce à elle :
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
