# Journal de bord individuel

**Nom et prénom :** RANOMENJANAHARY Mandresy Ally
**Numéro étudiant :** ETU4342
**Binôme avec :** personne, mon binome s'est reduit a moi tout seul

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 09h42 | 1 | Controles de validite de la demande : les dates, la duree, l'adulte, la capacite (R1, R3, R4) | `a758d07` | Vanille 2 ad. / 5 enf. : refus capacite ; 0 ad. / 1 enf. : refus adulte ; 10 -> 10 fev : refus depart ; 10 fev -> 13 mars : refus 31 nuits | La capacite est calculee en entier avec `intdiv($enfants + 1, 2)`, pas avec un `ceil()` sur un flottant |
| 2 | 18/12 09h58 | 1 | Controle de disponibilite : une seule requete SQL, `UNION ALL` des reservations et des fermetures (R2) | `9dbd5c8` | Ylang 13 -> 15 jan refuse ; 16 -> 18 jan accepte ; Vanille 2 -> 4 mars refuse a cause de la fermeture ; 8 -> 10 mars accepte | Comparaisons strictes `<`. Avec `<=` une arrivee le jour d'un depart serait bloquee. J'ai prevu le parametre `$exclure` pour modifier un sejour plus tard |
| 3 | 18/12 10h13 | 1 | Route `POST /devis` avec les controles du niveau 1 | `528eab4` | Les 16 essais du 3 passent, dont le 30 fevrier 2027 que j'ai du envoyer en `curl` parce que le champ date du navigateur le refuse | Un refus de date s'affiche tout seul (2.4), par contre duree + adulte + capacite sortent ensemble |
| 4 | 18/12 10h26 | 1 | Notes : architecture, cas limites, reponses aux questions 1 et 2 | `c9a0472` | Les 4 cas du tableau de chevauchement refaits a la main | Le `seed.sql` fourni contient deja Rakoto 10 -> 14 jan et Rasoa 14 -> 16 jan cote a cote, ca prouve que le `<` est le bon choix |
| 5 | 18/12 10h48 | 2 | Calcul de la saison d'une nuit (R5) | `1ea27d5` | Les 14 bornes testees une par une : 05/01 et 15/12 en haute, 06/01 et 14/12 en basse, 14/07 en moyenne, 15/07 en haute | Je comparais au debut des dates completes, ca ne marchait pas pour la haute saison de fin d'annee. Je suis passe a une comparaison sur "MM-JJ" |
| 6 | 18/12 11h15 | 2 | Prix d'une nuit avec la majoration du week-end, et sejour minimal (R6, R7) | `d314b63` | Les 3 prix du sujet : jeudi 04/02 = 180 000, vendredi 05/02 = 216 000, vendredi 16/07 = 324 000. Et les 3 cas de sejour minimal | `format('N')` donne 1 pour lundi, donc vendredi et samedi ce sont les numeros 5 et 6 |
| 7 | 18/12 11h43 | 2 | Remises de longue duree et de fidelite, la plus forte gagne (R8, R9, R10) | `8819fe8` | Cas C : longue duree 10 % gagne contre fidelite 8 %. Cas D : fidelite 8 %. Cas D2 : fidelite 5 %. Cas E : aucune | Deux methodes separees, une pour l'existence de la remise (R9) et une pour le choix (R10) |
| 8 | 18/12 12h07 | 2 | Taxe de sejour, acompte et montage du devis (R11, R12) | `2c9bc3c` | Les 7 acomptes du sujet et les 5 taxes, testes a part avant de brancher la route | L'acompte s'arrondit au millier **superieur**, pas au plus proche. J'avais mis `+ 500`, c'etait faux |
| 9 | 18/12 12h25 | 2 | Calcul du devis dans la route `POST /devis` | `ed511f8` | Les 9 cas A a H du sujet, les 3 cas de sejour minimal, et les 16 essais du niveau 1 en non-regression | La vue attend un entier pour afficher des ariary, donc le nombre de nuits doit partir en chaine sinon il s'affiche "3 Ar" |
| 10 | 18/12 12h35 | 2 | Notes : cas limites du niveau 2 et reponses aux questions 3 et 4 | `0df5438` | Relu en comparant avec les cas C, E et F du sujet | Le contre exemple des 7 nuits avec 15 % de fidelite m'a fait comprendre la question 3 |
| 11 | | | | | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `9dbd5c8`, `528eab4` | Je travaille seul, donc la relecture croisee est remplacee par une relecture differee. La condition de chevauchement etait la seule ligne vraiment risquee, je l'ai reverifie a la main sur les 4 cas du tableau | Rien a corriger sur la logique |
| 2 | `8819fe8`, `2c9bc3c` | Relecture differee : j'ai verifie qu'aucun arrondi ne passe par un flottant, et que la taxe ne rentre jamais dans le net | Rien a corriger, les constantes nommees aident a relire |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `c9a0472` |
| 2 | `niveau-2` | `0df5438` |
| 3 | `niveau-3` | |
