<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * R6 - le prix d'une nuit, et R7 - le sejour minimal.
 *
 * Tout est en entier, il n'y a aucun flottant la dedans. Le prix d'une nuit c'est
 * base x saison% x weekend% / 10000, arrondi a l'ariary le plus proche avec le 0,5 qui
 * monte. L'astuce de l'annexe : intdiv(valeur + moitie_du_diviseur, diviseur).
 */
final class Tarif
{
    public const MAJORE = 120;      // vendredi et samedi
    public const NORMAL = 100;
    private const DIVISEUR = 10000; // saison% x weekend%

    /** R6 - le prix d'une seule nuit. */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = Saison::coefficient($nuit);
        $weekEnd = self::estWeekEnd($nuit) ? self::MAJORE : self::NORMAL;

        return intdiv($prixBase * $saison * $weekEnd + intdiv(self::DIVISEUR, 2), self::DIVISEUR);
    }

    /** R6 - les nuits du vendredi et du samedi sont majorees de 20 %. */
    public static function estWeekEnd(string $nuit): bool
    {
        $numero = (int) Dates::lire($nuit)->format('N'); // 1 = lundi ... 7 = dimanche

        return $numero === 5 || $numero === 6;
    }

    /**
     * Le detail nuit par nuit, dans le format attendu par la vue : [[nuit, prix], ...].
     *
     * @param string[] $nuits
     * @return array<int, array{0: string, 1: int}>
     */
    public static function detail(int $prixBase, array $nuits): array
    {
        $detail = [];
        foreach ($nuits as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }

    /** La somme des prix des nuits, c'est ce que le sujet appelle le sous-total. */
    public static function sousTotal(array $detail): int
    {
        $somme = 0;
        foreach ($detail as [, $prix]) {
            $somme += $prix;
        }
        return $somme;
    }

    /**
     * R7 - combien de nuits il faut au minimum pour ce sejour la.
     * C'est l'exigence la plus forte qui gagne, donc on teste dans l'ordre decroissant.
     *
     * @param string[] $nuits
     */
    public static function nuitsMinimales(array $nuits): int
    {
        foreach ($nuits as $nuit) {
            if (self::autourDuNouvelAn($nuit)) {
                return 5;
            }
        }
        if (Saison::auMoinsUneHaute($nuits)) {
            return 3;
        }
        return 1;
    }

    /** Une nuit entre le 24 decembre et le 1er janvier, les deux inclus. */
    private static function autourDuNouvelAn(string $nuit): bool
    {
        $jour = substr($nuit, 5);

        return $jour >= '12-24' || $jour === '01-01';
    }
}
