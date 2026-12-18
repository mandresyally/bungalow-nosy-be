<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * L'etude d'une demande : elle enchaine les controles dans l'ordre impose par le 2.4,
 * comme ca la route reste courte. La date du jour est un parametre.
 *
 * L'ordre :
 *   1. bungalow qui n'existe pas            -> refus tout seul
 *   2. R1 les dates                         -> refus tout seul, rien d'autre n'est calculable
 *   3. R3 + R4 capacite, adulte, duree      -> ces refus la se cumulent entre eux
 *   4. la demande est valide, donc on peut regarder R7 le sejour minimal et R2 la dispo.
 *      Ces deux refus la peuvent sortir ensemble eux aussi.
 *   5. plus aucun refus -> on calcule le devis (R5 a R12)
 */
final class Etude
{
    /**
     * @return array{refus: string[], devis: ?Devis, bungalow: ?array}
     */
    public static function etudier(PDO $db, Demande $d, string $jour, ?int $exclure = null): array
    {
        $bungalow = Catalogue::bungalow($db, $d->idBungalow);
        if ($bungalow === null) {
            return self::rate(['Bungalow inexistant (numero ' . $d->idBungalow . ').'], null);
        }

        $refus = Validation::erreursDeDate($d, $jour);
        if ($refus !== []) {
            return self::rate($refus, $bungalow);
        }

        $refus = Validation::erreursDeSejour($d, (int) $bungalow['capacite']);
        if ($refus !== []) {
            return self::rate($refus, $bungalow);
        }

        // La demande tient debout. Le sejour minimal et la dispo se controlent maintenant,
        // et le sujet dit bien que les deux refus peuvent s'afficher ensemble.
        $nuits = $d->nuits();
        $minimum = Tarif::nuitsMinimales($nuits);
        if (count($nuits) < $minimum) {
            $refus[] = 'Sejour trop court : il en faut au moins ' . $minimum
                . ' nuits sur cette periode, la demande n\'en fait que ' . count($nuits) . '.';
        }
        if (!Disponibilite::estLibre($db, $d->idBungalow, $d->arrivee, $d->depart, $exclure)) {
            $refus[] = 'Bungalow occupe sur cette periode (reservation confirmee ou fermeture).';
        }
        if ($refus !== []) {
            return self::rate($refus, $bungalow);
        }

        $termines = Client::sejoursTermines($db, $d->email, $jour);

        return [
            'refus' => [],
            'devis' => Devis::calculer($bungalow, $d, $jour, $termines),
            'bungalow' => $bungalow,
        ];
    }

    /** Juste la liste des refus, quand on n'a pas besoin du devis. */
    public static function refus(PDO $db, Demande $d, string $jour, ?int $exclure = null): array
    {
        return self::etudier($db, $d, $jour, $exclure)['refus'];
    }

    private static function rate(array $refus, ?array $bungalow): array
    {
        return ['refus' => $refus, 'devis' => null, 'bungalow' => $bungalow];
    }
}
