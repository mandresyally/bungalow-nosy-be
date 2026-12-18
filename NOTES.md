# Notes du binome

**Binome :** RANOMENJANAHARY Mandresy Ally (ETU4342) - binome reduit a une seule personne
**Groupe / classe :**

## Repartition du travail

J'ai fait le TP tout seul, donc les deux colonnes du 1.4 sont tenu par la meme personne. Je
les ai fait dans l'ordre A puis B a chaque niveau pour garder la logique du sujet. Comme il y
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
| `Annulation` | R13 et R14 : les paliers de penalite, avec les seuils doubles quand la nuit d'arrivee est en haute saison |
| `Reservation` | R15 : enregistrement et annulation logique, chacun dans une transaction ouverte par `BEGIN IMMEDIATE` |
| `Recherche` | Bonus A : la premiere date d'arrivee a partir de laquelle n nuits de suite sont libres |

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
| 10 | R12 | Un acompte qui tombe pile sur un millier (cas E : 30 % de 1 350 000 = 405 000) | L'arrondi au millier superieur ne doit pas rajouter 1 000 quand c'est deja pile. La formule `intdiv(x + d - 1, d)` gere ca tout seule | Cas E : 405 000 et pas 406 000 |
| 11 | R13 | Une annulation a la date de depart, ou apres (sejour deja fini) | Refus. Le test est `jour >= depart`, avec un `>=` et pas un `>`, parce que le 2.4 dit "egale ou posterieure au depart" | Annulation de la resa n3 (depart le 14/01) le 14/01 : refus. Le 20/01 : refus. Le 13/01 : acceptee |
| 12 | R13 | Une annulation apres que la date d'arrivee est deja passee | `ecartJours` renvoie un nombre **negatif**, qui ne doit pas repasser sous un seuil par accident. La boucle teste `>= seuil`, donc un negatif tombe forcement dans le 100 % | Teste avec une annulation posterieure a l'arrivee mais anterieure au depart : 100 % |
| 13 | R2 / 2.4 | Recreer exactement le meme sejour juste apres l'avoir annule | Accepte. `Disponibilite` ne compte que les lignes `CONFIRMEE`, donc la ligne `ANNULEE` ne bloque plus rien | Annulation de Rakoto 10 -> 14 jan, puis recreation du meme sejour : acceptee |
| 14 | R15 | Deux clients qui demandent le meme bungalow en meme temps | La verification et l'insertion sont dans la meme transaction ouverte par `BEGIN IMMEDIATE`, pas par `PDO::beginTransaction()` qui envoie un `BEGIN` differe | `concurrence.php` : 2 reservations sans verrou, 1 seule avec |

## Table de decision de l'annulation

Une ligne par palier, pour les deux saisons. Je l'ai construite en superposant les deux
colonnes du tableau du 2.3 : les seuils hors haute saison sont 14 / 7 / 2, et R14 les double
en 28 / 14 / 4 quand la **nuit d'arrivee** est en haute saison. Les lignes ou les deux
colonnes different sont celle qui m'ont servi de cas de test.

| Jours avant l'arrivee | Hors haute saison | Haute saison | Les deux colonnes |
|---|---|---|---|
| 28 et plus | 0 % | 0 % | pareil |
| 14 a 27 | 0 % | 30 % | **different** |
| 7 a 13 | 30 % | 70 % | **different** |
| 4 a 6 | 70 % | 70 % | pareil |
| 2 a 3 | 70 % | 100 % | **different** |
| 0 ou 1 | 100 % | 100 % | pareil |
| arrivee deja passee (nombre negatif) | 100 % | 100 % | pareil |

En code ca tient en une boucle sur les trois seuils, multiplies par 1 ou par 2 :

```php
$facteur = $arriveeHauteSaison ? 2 : 1;
foreach ([14 => 0, 7 => 30, 2 => 70] as $seuil => $pourcentage) {
    if ($joursAvant >= $seuil * $facteur) {
        return $pourcentage;
    }
}
return 100;
```

Les cas de test que j'en ai tire, tous verifie : 14 j hors haute = 0 %, 7 j = 30 %, 5 j = 70 %,
28 j en haute = 0 %, 13 j en haute = 70 %, 4 j en haute = 70 %, 3 j en haute = 100 %.

## Reponses aux questions

**1. Quelle condition unique, avec deux comparaisons, couvre les quatre cas ?**

Une nuit porte la date du soir, et le jour du depart n'est pas une nuit. Un sejour occupe donc
les nuits de `arrivee` incluse a `depart` exclue. Deux intervalle comme ca se coupent si et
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

Les fermetures ont les memes bornes (`debut` inclus, `fin` exclue) donc elle passent dans la
meme condition. En SQL ca donne `arrivee < :depart AND depart > :arrivee`, et un `COUNT(*)`
suffit, il y a pas besoin de boucler en PHP.

**2. Pourquoi la disponibilite doit elle accepter une arrivee le jour d'un depart ?**

Parce que la journee du jour J se partage entre deux clients sans qu'ils dorment ensemble : le
premier rend les cles le matin, le second s'installe l'apres midi. La seule chose qu'on loue
vraiment c'est la **nuit**, et la nuit du J appartient au second client tout seul.

Exemple concret, il est deja dans les donnees de demo : Rakoto a Ylang du 10 au 14 janvier (les
nuits du 10 au 13) et il part le matin du 14, Rasoa arrive le 14 janvier et dort les nuits du 14
et du 15. C'est exactement le remplissage que cherche Mme Voahangy. Si on refuserait ce cas elle
perdrait une nuit a chaque changement de client, donc un bungalow vide un jour sur deux en
pleine saison. Et au passage, un controle ecrit avec `<=` dirait que le `seed.sql` fourni est
lui meme en conflit, se qui prouve bien que c'est faux.

**3. Dans l'exemple C la remise de fidelite est ecartee, dans l'exemple E elle n'existe pas du tout. Quelle difference entre "non cumulable" (R10) et "non applicable" (R9) ?**

Ce sont deux etages differents du calcul, et c'est pour ca que je les ai mis dans deux methode
separees de `Remise`.

*Non applicable* (R9) c'est une condition d'existence. Des qu'une seule nuit du sejour est en haute
saison, la remise de fidelite n'existe pas, point. `pourcentageFidelite()` renvoie 0 avant meme de
regarder combien de sejours le client a fait. Dans le cas E (13 -> 18 juillet, les nuits du 15, 16
et 17 sont en haute saison) Randria Faly a bien ces 5 sejours termines, mais ca ne sert a rien : il
n'y a aucune remise de fidelite a mettre dans la balance.

*Non cumulable* (R10) c'est une regle de choix entre deux remises qui existent toutes les deux. Dans
le cas C (8 -> 15 fevrier, aucune nuit de haute saison) faly a droit a ces 8 % de fidelite, cette
remise existe vraiment. Simplement le sejour fait 7 nuits, donc la longue duree donne 10 %, et comme
on ne cumule pas, c'est 10 % qui gagne. Le resultat est le meme qu'un client inconnu (cas B), mais le
chemin n'est pas le meme : le 8 % a bien ete calculer, il a juste perdu la comparaison.

La difference se voit sur un cas que le sujet ne donne pas : un sejour de 7 nuits hors haute saison
pour un client qui aurait 15 % de fidelite. En "non cumulable" c'est le 15 % qui gagnerait. Si la
fidelite etait "non applicable", il resterait 10 %. Et quant les deux pourcentages sont egaux, R10
tranche : c'est la longue duree qui passe, d'ou le `>=` dans `Remise::meilleure()`.

**4. Dans l'exemple F la taxe est de 28 000 Ar pour 14 nuits. Pourquoi ?**

Parce que R11 ne compte la taxe que sur les **7 premieres nuits** du sejour, les 7 suivante sont
gratuite de ce cote la. Le calcul c'est `min(14, 7) x 2 adultes x 2 000 = 7 x 2 x 2 000 = 28 000`.

C'est d'ailleurs exactement la meme taxe que dans le cas B, qui ne fait que 7 nuits : a partir de 7
nuits la taxe ne bouge plus. Deux autres choses a ne pas oublier sur cette taxe : les enfants en sont
exoneres (cas H, 2 adultes + 2 enfants, taxe de 6 x 2 x 2 000 = 24 000 et pas 48 000), et elle n'est
jamais remisee, elle ne rentre pas dans le net et elle se paie sur place.

**5. Pourquoi une arrivee le 14 juillet 2027 et une arrivee le 15 juillet 2027, annulees toutes les deux 13 jours avant, donnent 30 % et 70 % ?**

Parce que ce n'est pas le nombre de jours qui change, c'est la **grille** qui changent sous les pieds
du client.

Le 15 juillet est le premier jour de la haute saison (R5 : du 15 juillet au 15 septembre). Comme
R14 regarde **uniquement la nuit d'arrivee**, un sejour qui commence le 14 juillet est juge sur les
seuils normaux et un sejour qui commence le 15 juillet sur les seuils doubles :

| | Seuils | 13 jours avant tombe dans... | Penalite |
|---|---|---|---|
| Arrivee le 14 juillet (moyenne) | 14 / 7 / 2 | la tranche "7 a 13" | **30 %** |
| Arrivee le 15 juillet (haute) | 28 / 14 / 4 | la tranche "4 a 13" | **70 %** |

Verifie en vrai : `Annulation::calculer(1000000, 0, '2027-07-14', '2027-07-01')` renvoie 30 % et
`Annulation::calculer(1000000, 0, '2027-07-15', '2027-07-02')` renvoie 70 %.

La raison de gestion est dans le message de Mme Voahangy : en haute saison elle ne revend pas le
bungalow. Treize jours de preavis, c'est confortable en fevrier et beaucoup trop court au mois
d'aout. Elle se protege donc plus tot dans le calendrier.

Un detail qui m'a fait tiquer : le reste du sejour ne compte pas. Un sejour du 14 au 20 juillet a
cinq nuits de haute saison sur six, mais sa nuit d'arrivee est en saison moyenne, donc il garde les
seuils normaux. C'est volontaire, R14 dit "seule la nuit d'arrivee compte", et ca evite d'avoir a
decider ce qu'on ferait d'un sejour a cheval.

**6. Pourquoi supprimer la ligne (`DELETE`) serait une erreur pour la gerante ? Deux informations perdues.**

L'annulation est une suppression **logique** : la ligne reste, son `statut` passe a `ANNULEE`. Un
vrai `DELETE` ferait disparaitre deux chose que la gerante ne peut pas ce permettre de perdre.

1. **La trace de l'argent.** Les colonnes `verse`, `penalite` et `remboursement` disent exactement
   combien le client avait paye en ligne, combien elle a garde et combien elle a rendu. Sans elles,
   impossible de justifier un remboursement partiel ni de reclamer un reste du. Dans l'essai du
   5 janvier, le client doit encore 182 200 Ar : si la ligne disparait, cette creance disparait avec.

2. **L'historique des annulations.** La colonne `annulee_le` et le simple fait que la reservation ait
   existe lui permettent de savoir qui annule, combien de fois et surtout **a quel moment**. Une
   periode annulee trois jours avant n'est pas la meme chose qu'une periode jamais reservee : dans le
   premier cas elle a perdu une vente qu'elle croyait acquise. Avec des `DELETE`, son taux
   d'annulation vaut zero et elle ne peut rien en tirer.

J'ajoute un troisieme effet, technique celui la : les numeros de reservation servent de reference
sur les documents deja envoyes au client. Supprimer la ligne n3 laisse un trou, et la facture qui
porte se numero ne renvoie plus a rien.

Le prix a payer pour ce choix est qu'il faut penser a filtrer partout : `Disponibilite` et
`Client::sejoursTermines` ajoutent toutes les deux `statut = 'CONFIRMEE'`. C'est justement ce qui
fait qu'une reservation annulee ne bloque plus le bungalow, et qu'un sejour annule ne compte pas
dans la fidelite.

**7. La sequence qui produit une double reservation, et en quoi `BEGIN IMMEDIATE` l'empeche.**

Sans transaction, le probleme vient de l'intervalle entre le moment ou on **decide** et le moment
ou on **ecrit** :

```
t1   ALICE   SELECT COUNT(*) ... -> 0 conflit, "libre"
t2   BOB     SELECT COUNT(*) ... -> 0 conflit, "libre"     <- Alice n'a pas encore insere
t3   ALICE   INSERT -> reservation n11
t4   BOB     INSERT -> reservation n12                     <- decide a t2, sur une info perimee
```

A t4, Bob insere en s'appuyant sur une verification faite a t2, qui n'est plus vraie depuis t3.
Les deux ont raisonner juste, chacun de son cote, et le resultat est faux. Mon `concurrence.php`
rejoue exactement cette sequence et affiche bien **2 reservations confirmees** sur le meme bungalow
et les memes nuits.

`BEGIN IMMEDIATE` prend le verrou d'ecriture **des la premiere instruction**, avant meme la lecture,
et SQLite n'accepte qu'un seul ecrivain a la fois :

```
t1   ALICE   BEGIN IMMEDIATE  -> verrou pris
t2   ALICE   SELECT           -> "libre"
t3   BOB     BEGIN IMMEDIATE  -> REFUSE : "database is locked"   <- il ne peut pas entrer
t4   ALICE   INSERT ; COMMIT  -> verrou rendu
t5   BOB     BEGIN IMMEDIATE  -> accepte maintenant
t6   BOB     SELECT           -> "occupe", il voit la reservation d'Alice
t7   BOB     ROLLBACK         -> refus, rien n'est ecrit
```

L'intervalle t2 -> t3 n'existe plus pour Bob : la verification et l'ecriture d'Alice forment un
bloc que personne ne peut traverser. Resultat du script : **1 seule reservation**.

Le piege, et c'est pour ca que j'ecris `BEGIN IMMEDIATE` a la main au lieu d'utiliser
`PDO::beginTransaction()` : PDO envoie un `BEGIN` tout court, qui est **differe**. Avec un `BEGIN`
simple, SQLite ne prend le verrou qu'au premier `INSERT`, donc les deux transactions peuvent tres
bien faire leur `SELECT` en meme temps et on retombe exactement sur la sequence du debut.

**Question bonus. Le declencheur rend il `BEGIN IMMEDIATE` inutile ?**

Non, les deux ne repondent pas a la meme question, et je garde les deux.

Ce que le declencheur apporte vraiment, c'est une garantie sur **les donnees** : il est impossible
que la base contienne deux reservations CONFIRMEE qui se chevauchent sur le meme bungalow, quoi
qu'il arrive. Je l'ai verifie en tapant un INSERT a la main dans `sqlite3`, en dehors de toute
application : il ressort `CHEVAUCHEMENT (19)`. Le controle PHP, lui, ne protege que ce qui passe par
l'application. C'est exactement le titre du 6 : la defense en profondeur.

Mais il ne remplace pas le verrou, pour quatre raisons.

**1. Il ne ferme pas la fenetre entre la lecture et l'ecriture, il change juste le symptome.** Sans
`BEGIN IMMEDIATE`, le `SELECT` du second client repond toujours "libre". Le client croit sa
reservation faite, et c'est l'`INSERT` qui explose. La base reste juste, mais l'application recoit
une exception la ou elle attendait un refus metier propre : l'utilisateur voit une erreur technique
au lieu de "bungalow occupe sur cette periode". Avec le verrou, le conflit est vu **avant** de
decider.

**2. Une operation fait souvent plus d'une ecriture.** Ici l'enregistrement tient en un seul
`INSERT`, donc le declencheur le couvre. Des qu'on ajoutera une deuxieme ecriture (une ligne de
paiement, un journal, la modification d'un sejour existant), le declencheur ne protegera que la
ligne qu'il surveille. Rendre l'ensemble atomique, ca reste le travail de la transaction.

**3. Il ne sait que ce qui s'exprime en SQL sur la ligne inseree.** La capacite, le sejour minimal,
le calcul des nuits et de l'acompte demandent de lire la base puis de raisonner en PHP. Ces
decisions la ont besoin d'une lecture coherente, que seul le verrou garantit.

**4. Mon declencheur a un trou que le verrou n'a pas.** Il est `BEFORE INSERT` : un `UPDATE` qui
ferait repasser une reservation de `ANNULEE` a `CONFIRMEE`, ou qui deplacerait ses dates, passerait
au travers. Il faudrait un second declencheur `BEFORE UPDATE`. Et il ne regarde pas non plus les
fermetures. Un verrou, lui, n'a pas besoin qu'on enumere les operations a surveiller.

Dans l'autre sens, `BEGIN IMMEDIATE` ne rend pas le declencheur inutile non plus : le verrou ne
protege que le code qui prend le verrou.

En resume :

| | Question a laquelle il repond |
|---|---|
| Declencheur | "La base peut elle contenir deux sejours confirmes qui se chevauchent ?" Non, jamais, quelle que soit la facon d'ecrire dedans |
| `BEGIN IMMEDIATE` | "Deux clients peuvent ils s'entendre repondre oui tous les deux ?" Non, parce que le second ne peut pas lire pendant que le premier decide |

Le declencheur est la derniere ligne de defense, le verrou est la premiere. Supprimer la premiere
parce que la derniere existe, ca revient a enlever les freins sous pretexte qu'il y a un airbag.

## Captures d'ecran

Elles sont dans le dossier `captures/`. La date du jour simulee est restee sur celle de la
machine au moment des captures, ce qui ne change rien aux montants : l'arrivee est de toute
facon loin devant, donc on est hors du delai de 7 jours de R12 et au dela du seuil de 14 jours
de R13.

| Fichier | Ce qu'elle montre |
|---|---|
| `1-devis.png` | Le devis du cas A du sujet : Vanille du 4 au 7 fevrier 2027, 3 nuits, sous-total 612 000, aucune remise, taxe 12 000, total 624 000, acompte 184 000 |
| `2-refus-depart-avant-arrivee.png` | Un refus R1 : arrivee le 07/02/2027 et depart le 04/02/2027, "Le depart doit etre strictement apres l'arrivee" |
| `3-refus-bungalow-occupe.png` | Un refus R2 : Ylang du 13 au 15 janvier 2027, une nuit en commun avec le sejour de Rakoto |
| `4-reservation.png` | La reservation enregistree, "Reservation n11 enregistree", avec le devis en dessous |
| `5-annulation.png` | La liste apres annulation : la ligne n3 est barree, `ANNULEE (penalite 0 Ar, remb. 137 000 Ar)`, elle reste en base |

La cinquieme est la meilleure preuve de la suppression logique : la reservation annulee est
toujours la, barree, avec sa penalite et son remboursement a cote.

## Bogue le plus instructif

**Symptome.** Au niveau 2, le cas G du sujet sortait un acompte de 2 339 000 Ar au lieu de
2 340 000, et le cas A sortait 183 600 au lieu de 184 000.

**Cause.** J'avais ecrit l'arrondi de l'acompte comme tous les autres arrondis du TP, c'est a dire
au plus proche avec `intdiv(x + moitie, diviseur)`. Or R12 ne demande pas un arrondi au plus proche
mais un arrondi **au millier superieur**. Les deux formule donnent le meme resultat une fois sur
deux, ce qui est le pire des cas : les premier essais passaient et je croyais la regle bonne.

**Correction.** Remplacement par `intdiv($net * 30 + $diviseur - 1, $diviseur) * 1000`, avec
`$diviseur = 100 * 1000`. Le `+ d - 1` est l'arrondi par exces en entier, et il a la bonne propriete
de ne rien ajouter quand la valeur tombe deja pile sur un millier, ce que le cas E verifie :
30 % de 1 350 000 vaut exactement 405 000 et doit rester a 405 000, pas monter a 406 000.

**Ce que j'en retiens.** Le mot "arrondi" ne suffit pas, il faut lire dans quel sens. Et un jeu
d'essai qui passe ne prouve rien tant qu'on a pas teste une valeur qui tombe pile sur la borne.
