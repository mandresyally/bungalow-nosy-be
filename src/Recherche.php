<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * Bonus A - la premiere date d'arrivee a partir de laquelle un nombre de nuits consecutives
 * est libre sur un bungalow.
 *
 * La methode bete serait d'essayer chaque jour un par un et d'appeler Disponibilite a chaque
 * fois : ca ferait jusqu'a 366 requetes SQL pour une seule recherche, et la page en lance une
 * par bungalow. Je prends donc toutes les periodes qui bloquent en UNE requete, je les trie,
 * et je les parcours une seule fois en avancant un candidat.
 */
final class Recherche
{
    public const HORIZON_JOURS = 365;

    /**
     * @param int    $nuits   nombre de nuits consecutives cherchees
     * @param string $depuis  date a partir de laquelle on cherche
     * @return string|null la date d'arrivee trouvee, ou null si rien dans l'horizon
     */
    public static function prochaineArrivee(
        PDO $db,
        int $idBungalow,
        int $nuits,
        string $depuis,
        int $horizon = self::HORIZON_JOURS,
    ): ?string {
        if ($nuits < 1) {
            return null;
        }
        $limite = Dates::ajouter($depuis, $horizon);

        $candidat = $depuis;
        foreach (self::periodesQuiBloquent($db, $idBungalow, $depuis, $limite) as [$debut, $fin]) {
            // Est ce que les nuits tiennent avant le debut de cette periode ?
            if (Dates::ajouter($candidat, $nuits) <= $debut) {
                return $candidat;
            }
            // Non : on pousse le candidat juste apres la periode. `fin` est exclue, donc une
            // arrivee le jour de la fin est deja permise.
            if ($fin > $candidat) {
                $candidat = $fin;
            }
        }

        // Plus rien ne bloque apres le dernier candidat : il ne reste qu'a tenir dans l'horizon.
        return Dates::ajouter($candidat, $nuits) <= $limite ? $candidat : null;
    }

    /**
     * Les reservations confirmees et les fermetures qui touchent la fenetre de recherche,
     * triees par date de debut. Memes bornes partout : debut inclus, fin exclue.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private static function periodesQuiBloquent(PDO $db, int $idBungalow, string $depuis, string $limite): array
    {
        $req = $db->prepare(
            'SELECT debut, fin FROM (
                 SELECT r.arrivee AS debut, r.depart AS fin
                   FROM reservation r
                  WHERE r.id_bungalow = :bungalow_r
                    AND r.statut = \'CONFIRMEE\'
                    AND r.depart  > :depuis_r
                    AND r.arrivee < :limite_r
                 UNION ALL
                 SELECT f.debut, f.fin
                   FROM fermeture f
                  WHERE f.id_bungalow = :bungalow_f
                    AND f.fin   > :depuis_f
                    AND f.debut < :limite_f
             )
             ORDER BY debut, fin'
        );
        $req->execute([
            'bungalow_r' => $idBungalow,
            'depuis_r' => $depuis,
            'limite_r' => $limite,
            'bungalow_f' => $idBungalow,
            'depuis_f' => $depuis,
            'limite_f' => $limite,
        ]);

        $periodes = [];
        foreach ($req->fetchAll() as $ligne) {
            $periodes[] = [(string) $ligne['debut'], (string) $ligne['fin']];
        }

        return $periodes;
    }
}
