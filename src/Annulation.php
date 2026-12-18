<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * R13 et R14 - la penalite d'annulation.
 *
 * La penalite est un pourcentage du NET (jamais de la taxe, qui se paie sur place et n'est
 * pas remisee). Elle depend du nombre de jours entre la date d'annulation et l'arrivee :
 * plus on annule tard, plus on paie.
 *
 *   14 jours ou plus avant  ->   0 %
 *   7 a 13                  ->  30 %
 *   2 a 6                   ->  70 %
 *   0 ou 1, ou deja passee  -> 100 %
 *
 * R14 : si la NUIT D'ARRIVEE est en haute saison, tous les seuils sont doubles (28, 14, 4),
 * parce que la gerante ne reussira pas a relouer le bungalow. Attention, seule la nuit
 * d'arrivee compte, pas le reste du sejour : un sejour qui commence le 14 juillet (saison
 * moyenne) et un qui commence le 15 juillet (haute saison) ne sont pas traites pareil.
 */
final class Annulation
{
    /** Les seuils en jours, du plus genereux au plus severe. */
    private const SEUILS = [14 => 0, 7 => 30, 2 => 70];
    private const PENALITE_MAX = 100;

    public function __construct(
        public readonly int $joursAvant,
        public readonly bool $arriveeHauteSaison,
        public readonly int $pourcentage,
        public readonly int $penalite,
        public readonly int $remboursement,
        public readonly int $resteDu,
    ) {
    }

    /**
     * @param int    $net      le net de la reservation (hors taxe)
     * @param int    $verse    ce que le client a deja paye en ligne
     * @param string $arrivee  la date d'arrivee, qui donne aussi la nuit d'arrivee
     * @param string $jour     la date d'annulation
     */
    public static function calculer(int $net, int $verse, string $arrivee, string $jour): self
    {
        $joursAvant = Dates::ecartJours($jour, $arrivee);
        $haute = Saison::estHaute($arrivee);
        $pourcentage = self::pourcentage($joursAvant, $haute);
        $penalite = self::montant($net, $pourcentage);

        return new self(
            $joursAvant,
            $haute,
            $pourcentage,
            $penalite,
            max(0, $verse - $penalite),   // remboursement
            max(0, $penalite - $verse),   // reste du
        );
    }

    /** R13 et R14 - le palier, avec les seuils doubles si la nuit d'arrivee est en haute saison. */
    public static function pourcentage(int $joursAvant, bool $arriveeHauteSaison): int
    {
        $facteur = $arriveeHauteSaison ? 2 : 1;
        foreach (self::SEUILS as $seuil => $pourcentage) {
            if ($joursAvant >= $seuil * $facteur) {
                return $pourcentage;
            }
        }
        return self::PENALITE_MAX;
    }

    /** Arrondi a l'ariary le plus proche, le 0,5 monte, et toujours en entier. */
    public static function montant(int $net, int $pourcentage): int
    {
        return intdiv($net * $pourcentage + 50, 100);
    }

    /** Les lignes a afficher dans la page. */
    public function lignes(): array
    {
        return [
            ['Jours avant l arrivee', (string) $this->joursAvant],
            ['Nuit d arrivee en haute saison', $this->arriveeHauteSaison ? 'oui, seuils doubles' : 'non'],
            ['Palier applique', $this->pourcentage . ' % du net'],
            ['Penalite', $this->penalite],
            ['Remboursement', $this->remboursement],
            ['Reste du', $this->resteDu],
        ];
    }
}
