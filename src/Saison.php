<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * R5 - la saison d'une nuit, donnee en pourcentage du prix de base.
 *
 * On ne regarde que le jour et le mois, jamais l'annee, du coup on compare des bouts de
 * chaine "MM-JJ" entre eux. Les bornes du sujet sont toutes incluses.
 *
 *   haute   150 %  : 15 juillet -> 15 septembre, et 15 decembre -> 5 janvier
 *   moyenne 120 %  : 1er mai -> 14 juillet, et 16 septembre -> 30 novembre
 *   basse   100 %  : tout le reste, c'est a dire 6 janvier -> 30 avril et 1er -> 14 decembre
 */
final class Saison
{
    public const HAUTE = 150;
    public const MOYENNE = 120;
    public const BASSE = 100;

    /** Le coefficient de la nuit, en pourcentage. */
    public static function coefficient(string $nuit): int
    {
        $jour = substr($nuit, 5); // on garde "MM-JJ"

        // La haute saison de fin d'annee est a cheval sur deux annees, d'ou les deux tests separes.
        if (self::entre($jour, '07-15', '09-15') || $jour >= '12-15' || $jour <= '01-05') {
            return self::HAUTE;
        }
        if (self::entre($jour, '05-01', '07-14') || self::entre($jour, '09-16', '11-30')) {
            return self::MOYENNE;
        }
        return self::BASSE;
    }

    /** Est ce que cette nuit est en haute saison ? Sert a R9 et a R14. */
    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }

    /** Y a t il au moins une nuit de haute saison dans la liste ? (R7 et R9) */
    public static function auMoinsUneHaute(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            if (self::estHaute($nuit)) {
                return true;
            }
        }
        return false;
    }

    /** Bornes incluses des deux cotes. */
    private static function entre(string $jour, string $debut, string $fin): bool
    {
        return $jour >= $debut && $jour <= $fin;
    }
}
