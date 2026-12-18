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

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `9dbd5c8`, `528eab4` | Je travaille seul, donc la relecture croisee est remplacee par une relecture differee. La condition de chevauchement etait la seule ligne vraiment risquee, je l'ai reverifie a la main sur les 4 cas du tableau | Rien a corriger sur la logique |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `c9a0472` |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
