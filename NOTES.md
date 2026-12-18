# Notes du binome

**Binome :** RANOMENJANAHARY Mandresy Ally (ETU4342) - binome reduit a une seule personne
**Groupe / classe :**

## Repartition du travail

J'ai fait le TP tout seul, donc les deux colonnes du 1.4 sont tenu par la meme personne. Je
les ai fait dans l'ordre A puis B a chaque niveau pour garder la logique du sujet. Comme il n'y
a personne pour la relecture croisee, je relis moi meme tout le code du niveau avant de poser
l'etiquette, et je note la remarque dans mon journal.

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) - ETU4342 | Disponibilite (R2) - ETU4342 |
| 2 | Saisons, week-end, sejour minimal (R5 a R7) - ETU4342 | Remises, taxe, acompte (R8 a R12) - ETU4342 |
| 3 | Annulation (R13, R14) - ETU4342 | Reservation sure (R9, R15) - ETU4342 |

## Architecture choisie

Les routes de `public/index.php` ne font que lire le formulaire et passer le resultat a la vue.
Toutes les regles de gestion sont dans `src/`, espace de nom `Bungalows`.

| Classe | Role |
|---|---|
| `Base` *(fourni)* | La connexion SQLite, et la creation de la base au premier appel |
| `Dates` *(fourni)* | Lire une date AAAA-MM-JJ, l'ecart en jours, ajouter des jours, la liste des nuits |
| `Demande` | La demande de sejour : les champs du formulaire, les nuits, les places occupees (R3), le courriel normalise |
| `Validation` | Les controles de validite : les dates (R1), la duree et l'adulte (R4), la capacite (R3) |
| `Catalogue` | Lecture des bungalows, renvoie null quand le numero n'existe pas |
| `Disponibilite` | R2 : compte les lignes en conflit (reservations CONFIRMEE + fermetures) en une seule requete SQL |
| `Etude` | Le chef d'orchestre, il enchaine les controles dans l'ordre du 2.4 pour que la route reste courte |

## Cas limites reperes (au moins 5)

| N° | Exigence | Cas limite | Decision prise | Comment verifie |
|---|---|---|---|---|
| 1 | R2 | Un depart le jour J et une arrivee le jour J sur le meme bungalow (Ylang 10 -> 14 jan et 14 -> 16 jan) | Pas de conflit. Les deux comparaisons sont strictes (`<`), jamais `<=` | Essai Ylang 16 -> 18 jan : accepte. Et le `seed.sql` fourni contient deja ces deux reservations cote a cote |
| 2 | R2 | Un sejour qui part le premier jour d'une fermeture, ou qui arrive le jour de la reouverture | Accepte dans les deux cas, parce que la fermeture va de `debut` inclus a `fin` exclue, exactement comme un sejour | Vanille 27 fev -> 1er mars : accepte. Vanille 8 -> 10 mars : accepte. Vanille 2 -> 4 mars : refuse |
| 3 | R3 | Un nombre impair d'enfants, genre 5 enfants | Arrondi au dessus, donc 3 places. Calcule en entier avec `intdiv($enfants + 1, 2)`, sans jamais passer par un `ceil()` flottant | Vanille 2 ad. + 5 enf. = 5 places pour 4 : refuse. Vanille 2 ad. + 4 enf. = 4 places : accepte |
| 4 | R1 | Une date qui ressemble a une date mais qui n'existe pas, le 30 fevrier 2027 | Refus de date, et ce refus s'affiche tout seul : sans dates sures on ne peut calculer ni les nuits ni les prix | Le champ `<input type="date">` du navigateur refuse de l'envoyer, donc je l'ai teste en `curl` comme le sujet le conseille |
| 5 | R4 / 2.4 | Une demande qui cumule plusieurs problemes a la fois (0 adulte **et** capacite depassee) | Les refus duree / adulte / capacite s'affichent ensemble, c'est ce que demande le 2.4. Par contre un refus de date coupe tout le reste | Vanille 0 ad. / 1 enf. : un seul refus (l'adulte), parce que 1 place passe dans 4. Teste aussi 0 ad. / 9 enf. : les deux refus sortent ensemble |
| 6 | R1 / R4 | Un depart egal a l'arrivee (10 -> 10 fevrier) | Refus, le depart doit etre strictement apres. Et on ne controle **pas** la regle des 30 nuits dans ce cas, le nombre de nuits ne veut rien dire | Vanille 10 -> 10 fev : un seul refus affiche |

## Table de decision de l'annulation

| Jours avant l'arrivee | Hors haute saison | Haute saison |
|---|---|---|
| | | |

*(a remplir au niveau 3)*

## Reponses aux questions

**1. Quelle condition unique, avec deux comparaisons, couvre les quatre cas ?**

Une nuit porte la date du soir, et le jour du depart n'est pas une nuit. Un sejour occupe donc
les nuits de `arrivee` incluse a `depart` exclue. Deux intervalles comme ca se coupent si et
seulement si chacun commence avant la fin de l'autre :

```
arrivee1 < depart2   ET   arrivee2 < depart1
```

Les deux comparaisons sont **strictes**. Verification sur le tableau du 3 :

| Periode 1 | nuits | Periode 2 | nuits | `a1 < d2` | `a2 < d1` | Chevauchement |
|---|---|---|---|---|---|---|
| 10 -> 14 janvier | 10, 11, 12, 13 | 14 -> 16 janvier | 14, 15 | `10 < 16` vrai | `14 < 14` **faux** | **non** |
| 10 -> 14 janvier | 10, 11, 12, 13 | 13 -> 15 janvier | 13, 14 | `10 < 15` vrai | `13 < 14` vrai | **oui**, la nuit du 13 |
| 10 -> 20 janvier | 10 ... 19 | 12 -> 13 janvier | 12 | `10 < 13` vrai | `12 < 20` vrai | **oui**, periode 2 est dedans |
| 10 -> 12 janvier | 10, 11 | 10 -> 12 janvier | 10, 11 | `10 < 12` vrai | `10 < 12` vrai | **oui**, les deux sont pareil |

Les fermetures ont les memes bornes (`debut` inclus, `fin` exclue) donc elles passent dans la
meme condition. En SQL ca donne `arrivee < :depart AND depart > :arrivee`, et un `COUNT(*)`
suffit, il n'y a pas besoin de boucler en PHP.

**2. Pourquoi la disponibilite doit elle accepter une arrivee le jour d'un depart ?**

Parce que la journee du jour J se partage entre deux clients sans qu'ils dorment ensemble : le
premier rend les cles le matin, le second s'installe l'apres midi. La seule chose qu'on loue
vraiment c'est la **nuit**, et la nuit du J appartient au second client tout seul.

Exemple concret, il est deja dans les donnees de demo : Rakoto a Ylang du 10 au 14 janvier (les
nuits du 10 au 13) et il part le matin du 14, Rasoa arrive le 14 janvier et dort les nuits du 14
et du 15. C'est exactement le remplissage que cherche Mme Voahangy. Si on refusait ce cas elle
perdrait une nuit a chaque changement de client, donc un bungalow vide un jour sur deux en
pleine saison. Et au passage, un controle ecrit avec `<=` dirait que le `seed.sql` fourni est
lui meme en conflit, ce qui prouve bien que c'est faux.

## Bogue le plus instructif

*(a remplir)*
