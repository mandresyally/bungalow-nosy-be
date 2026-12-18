<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Les controles de validite d'une demande : R1 (les dates), R3 (capacite), R4 (duree et adulte).
 * La date du jour arrive toujours en parametre, il n'y a aucun date() la dedans.
 */
final class Validation
{
    public const NUITS_MAX = 30;

    /**
     * R1 - les refus qui portent sur les dates.
     * D'apres le 2.4 du sujet, si il y en a un c'est le seul qu'on affiche : tant que les
     * dates ne tiennent pas debout on ne peut rien calculer d'autre (ni les nuits ni les prix).
     */
    public static function erreursDeDate(Demande $d, string $jour): array
    {
        if (!$d->datesLisibles()) {
            return ['Date invalide : l\'arrivee et le depart doivent etre des vraies dates au format AAAA-MM-JJ.'];
        }
        $erreurs = [];
        if ($d->depart <= $d->arrivee) {
            $erreurs[] = 'Le depart doit etre strictement apres l\'arrivee.';
        }
        if ($d->arrivee < $jour) {
            $erreurs[] = 'L\'arrivee ne peut pas etre dans le passe (date du jour : ' . $jour . ').';
        }
        return $erreurs;
    }

    /**
     * R3 et R4 - les refus qui se cumulent : duree, au moins un adulte, capacite.
     * Le 2.4 dit que ceux la s'affichent ensemble quand ils tombent en meme temps.
     * A appeler seulement apres erreursDeDate(), sinon les nuits ne veulent rien dire.
     */
    public static function erreursDeSejour(Demande $d, int $capacite): array
    {
        $erreurs = [];
        $nuits = $d->nombreNuits();
        if ($nuits > self::NUITS_MAX) {
            $erreurs[] = 'Un sejour dure au plus ' . self::NUITS_MAX . ' nuits (la demande en fait ' . $nuits . ').';
        }
        if ($d->adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($d->placesOccupees() > $capacite) {
            $erreurs[] = 'Capacite depassee : ' . $d->placesOccupees() . ' places occupees pour ' . $capacite . ' dispo.';
        }
        return $erreurs;
    }
}
