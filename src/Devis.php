<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Le devis complet d'un sejour (R5 a R12).
 *
 * Vocabulaire du sujet :
 *   sous-total = la somme des prix des nuits
 *   net        = sous-total - remise   (hors taxe)
 *   total      = net + taxe
 *
 * L'ordre de calcul, celui conseille au 4 :
 *   nuits -> prix de chaque nuit -> sous-total -> remises -> net -> taxe -> total -> acompte
 */
final class Devis
{
    public const TAXE_PAR_ADULTE = 2000;  // R11, par nuit
    public const NUITS_TAXEES = 7;        // R11, seulement les 7 premieres nuits
    public const ACOMPTE_POURCENT = 30;   // R12
    public const ACOMPTE_ARRONDI = 1000;  // R12, au millier superieur
    public const DELAI_PLEIN_TARIF = 7;   // R12, arrivee dans moins de 7 jours

    /**
     * @param array<int, array{0: string, 1: int}> $detail
     */
    public function __construct(
        public readonly array $detail,
        public readonly int $nombreNuits,
        public readonly int $sousTotal,
        public readonly Remise $remise,
        public readonly int $net,
        public readonly int $taxe,
        public readonly int $total,
        public readonly int $acompte,
    ) {
    }

    /** Monte le devis a partir du bungalow, de la demande, de la date du jour et de la fidelite. */
    public static function calculer(array $bungalow, Demande $d, string $jour, int $sejoursTermines): self
    {
        $nuits = $d->nuits();
        $detail = Tarif::detail((int) $bungalow['prix_base'], $nuits);
        $sousTotal = Tarif::sousTotal($detail);

        $remise = Remise::meilleure(
            $sousTotal,
            Remise::pourcentageDuree(count($nuits)),
            Remise::pourcentageFidelite($sejoursTermines, Saison::auMoinsUneHaute($nuits)),
        );

        $net = $sousTotal - $remise->montant;
        $taxe = self::taxe(count($nuits), $d->adultes);

        return new self(
            $detail,
            count($nuits),
            $sousTotal,
            $remise,
            $net,
            $taxe,
            $net + $taxe,
            self::acompte($net, $d->arrivee, $jour),
        );
    }

    /**
     * R11 - 2 000 Ar par adulte et par nuit, mais seulement sur les 7 premieres nuits.
     * Les enfants ne paient pas. Cette taxe n'est jamais remisee et se regle sur place.
     */
    public static function taxe(int $nombreNuits, int $adultes): int
    {
        return min($nombreNuits, self::NUITS_TAXEES) * $adultes * self::TAXE_PAR_ADULTE;
    }

    /**
     * R12 - 30 % du net arrondi au millier d'ariary SUPERIEUR (pas au plus proche), et
     * jamais plus que le net. Si l'arrivee est dans moins de 7 jours on demande tout le net.
     *
     * Le calcul reste entier : net x 30 / 100 puis arrondi au millier au dessus, ca revient
     * a diviser par 100 000 en arrondissant au dessus, puis a remultiplier par 1 000.
     */
    public static function acompte(int $net, string $arrivee, string $jour): int
    {
        if (Dates::ecartJours($jour, $arrivee) < self::DELAI_PLEIN_TARIF) {
            return $net;
        }

        // 30 % du net arrondi au millier au dessus = (net x 30) / 100 000 arrondi au dessus, x 1 000.
        $diviseur = 100 * self::ACOMPTE_ARRONDI;
        $brut = intdiv($net * self::ACOMPTE_POURCENT + $diviseur - 1, $diviseur) * self::ACOMPTE_ARRONDI;

        return min($brut, $net);
    }

    /** Les lignes du tableau affiche dans la page : [[libelle, valeur], ...]. */
    public function lignes(): array
    {
        $lignes = [
            ['Nombre de nuits', (string) $this->nombreNuits],
            ['Sous-total des nuits', $this->sousTotal],
        ];

        if ($this->remise->pourcentage > 0) {
            $lignes[] = ['Remise ' . $this->remise->libelle(), $this->remise->montant];
        } else {
            $lignes[] = ['Remise', 'aucune'];
        }

        $lignes[] = ['Net (nuits apres remise)', $this->net];
        $lignes[] = ['Taxe de sejour (a regler sur place)', $this->taxe];
        $lignes[] = ['Total', $this->total];
        $lignes[] = ['Acompte a verser en ligne', $this->acompte];

        return $lignes;
    }
}
