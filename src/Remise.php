<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * R8, R9, R10 - les remises sur le total des nuits.
 *
 * Attention a bien faire la difference entre les deux :
 *  - R9 "non applicable" : des qu'une nuit est en haute saison la fidelite n'existe pas,
 *    on ne la calcule meme pas ;
 *  - R10 "non cumulable" : les deux remises existent toutes les deux mais on ne garde que
 *    la plus forte. A pourcentage egal, c'est la longue duree qui passe devant.
 */
final class Remise
{
    public const AUCUNE = 'aucune';
    public const DUREE = 'longue duree';
    public const FIDELITE = 'fidelite';

    public function __construct(
        public readonly string $type,
        public readonly int $pourcentage,
        public readonly int $montant,
    ) {
    }

    /** R8 - la remise de longue duree, selon le nombre de nuits. */
    public static function pourcentageDuree(int $nombreNuits): int
    {
        if ($nombreNuits >= 14) {
            return 15;
        }
        if ($nombreNuits >= 7) {
            return 10;
        }
        return 0;
    }

    /** R9 - la fidelite, mise a zero des qu'il y a une nuit de haute saison. */
    public static function pourcentageFidelite(int $sejoursTermines, bool $auMoinsUneNuitHaute): int
    {
        if ($auMoinsUneNuitHaute) {
            return 0; // non applicable, ce n'est pas la meme chose que non cumulable
        }
        if ($sejoursTermines >= 5) {
            return 8;
        }
        if ($sejoursTermines >= 2) {
            return 5;
        }
        return 0;
    }

    /** R10 - on garde la plus forte, et la longue duree gagne en cas d'egalite. */
    public static function meilleure(int $sousTotal, int $pourcentageDuree, int $pourcentageFidelite): self
    {
        if ($pourcentageDuree === 0 && $pourcentageFidelite === 0) {
            return new self(self::AUCUNE, 0, 0);
        }
        if ($pourcentageDuree >= $pourcentageFidelite) {
            return new self(self::DUREE, $pourcentageDuree, self::montant($sousTotal, $pourcentageDuree));
        }
        return new self(self::FIDELITE, $pourcentageFidelite, self::montant($sousTotal, $pourcentageFidelite));
    }

    /** R10 - sous_total x pourcentage / 100, arrondi a l'ariary le plus proche, 0,5 vers le haut. */
    public static function montant(int $sousTotal, int $pourcentage): int
    {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }

    /** Pour l'affichage, par exemple "longue duree 10 %". */
    public function libelle(): string
    {
        return $this->pourcentage === 0 ? self::AUCUNE : $this->type . ' ' . $this->pourcentage . ' %';
    }
}
