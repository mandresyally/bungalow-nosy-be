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
 *   4. demande valide : R2 la dispo (et R7 le sejour minimal au niveau 2)
 */
final class Etude
{
    /** La liste des refus. Un tableau vide veut dire que la demande est acceptable. */
    public static function refus(PDO $db, Demande $d, string $jour, ?int $exclure = null): array
    {
        $bungalow = Catalogue::bungalow($db, $d->idBungalow);
        if ($bungalow === null) {
            return ['Bungalow inexistant (numero ' . $d->idBungalow . ').'];
        }

        $erreurs = Validation::erreursDeDate($d, $jour);
        if ($erreurs !== []) {
            return $erreurs;
        }

        $erreurs = Validation::erreursDeSejour($d, (int) $bungalow['capacite']);
        if ($erreurs !== []) {
            return $erreurs;
        }

        // La demande tient debout, on peut aller voir la base.
        if (!Disponibilite::estLibre($db, $d->idBungalow, $d->arrivee, $d->depart, $exclure)) {
            $erreurs[] = 'Bungalow occupe sur cette periode (reservation confirmee ou fermeture).';
        }

        return $erreurs;
    }
}
