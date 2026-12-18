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
| 7 | R5 | La haute saison de fin d'annee est a cheval sur deux annees (15 decembre -> 5 janvier) | On ne compare que le "MM-JJ", et on teste `>= '12-15' OU <= '01-05'`, pas un intervalle, sinon aucune date ne tombe dedans | Teste les 14 bornes une par une : 05/01 et 15/12 en haute, 06/01 et 14/12 en basse |
| 8 | R9 vs R10 | Un client fidele qui part en haute saison (cas E) et un client fidele avec un long sejour (cas C) | Deux mecanismes differents : en haute saison la fidelite **n'existe pas**, ailleurs elle existe mais se fait battre par la plus forte | Cas E : remise "aucune". Cas C : "longue duree 10 %" alors que faly a droit a 8 % |
| 9 | R11 | Un sejour de 14 nuits (cas F) | La taxe plafonne a 7 nuits, donc 7 x 2 x 2000 = 28 000, la meme chose que pour 7 nuits (cas B) | Cas B et cas F donnent tous les deux 28 000 Ar de taxe |
| 10 | R12 | Un acompte qui tombe pile sur un millier (cas E : 30 % de 1 350 000 = 405 000) | L'arrondi au millier superieur ne doit pas rajouter 1 000 quand c'est deja pile. La formule `intdiv(x + d - 1, d)` gere ca toute seule | Cas E : 405 000 et pas 406 000 |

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

**3. Dans l'exemple C la remise de fidelite est ecartee, dans l'exemple E elle n'existe pas du tout. Quelle difference entre "non cumulable" (R10) et "non applicable" (R9) ?**

Ce sont deux etages differents du calcul, et c'est pour ca que je les ai mis dans deux methodes
separees de `Remise`.

*Non applicable* (R9) c'est une condition d'existence. Des qu'une seule nuit du sejour est en haute
saison, la remise de fidelite n'existe pas, point. `pourcentageFidelite()` renvoie 0 avant meme de
regarder combien de sejours le client a fait. Dans le cas E (13 -> 18 juillet, les nuits du 15, 16
et 17 sont en haute saison) Randria Faly a bien ses 5 sejours termines, mais ca ne sert a rien : il
n'y a aucune remise de fidelite a mettre dans la balance.

*Non cumulable* (R10) c'est une regle de choix entre deux remises qui existent toutes les deux. Dans
le cas C (8 -> 15 fevrier, aucune nuit de haute saison) faly a droit a ses 8 % de fidelite, cette
remise existe vraiment. Simplement le sejour fait 7 nuits, donc la longue duree donne 10 %, et comme
on ne cumule pas, c'est 10 % qui gagne. Le resultat est le meme qu'un client inconnu (cas B), mais le
chemin n'est pas le meme : le 8 % a bien ete calcule, il a juste perdu la comparaison.

La difference se voit sur un cas que le sujet ne donne pas : un sejour de 7 nuits hors haute saison
pour un client qui aurait 15 % de fidelite. En "non cumulable" c'est le 15 % qui gagnerait. Si la
fidelite etait "non applicable", il resterait 10 %. Et quand les deux pourcentages sont egaux, R10
tranche : c'est la longue duree qui passe, d'ou le `>=` dans `Remise::meilleure()`.

**4. Dans l'exemple F la taxe est de 28 000 Ar pour 14 nuits. Pourquoi ?**

Parce que R11 ne compte la taxe que sur les **7 premieres nuits** du sejour, les 7 suivantes sont
gratuites de ce cote la. Le calcul c'est `min(14, 7) x 2 adultes x 2 000 = 7 x 2 x 2 000 = 28 000`.

C'est d'ailleurs exactement la meme taxe que dans le cas B, qui ne fait que 7 nuits : a partir de 7
nuits la taxe ne bouge plus. Deux autres choses a ne pas oublier sur cette taxe : les enfants en sont
exoneres (cas H, 2 adultes + 2 enfants, taxe de 6 x 2 x 2 000 = 24 000 et pas 48 000), et elle n'est
jamais remisee, elle ne rentre pas dans le net et elle se paie sur place.

## Bogue le plus instructif

*(a remplir)*
