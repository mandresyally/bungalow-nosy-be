<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/**
 * R2 - est ce qu'un bungalow est libre sur une periode.
 *
 * Deux sejours se chevauchent si ils ont au moins une nuit en commun. Comme une nuit porte
 * la date du soir et que le jour du depart n'en est pas une, un sejour occupe les nuits de
 * arrivee (incluse) a depart (exclu). Du coup la condition tient en deux comparaisons
 * STRICTES, c'est la reponse a la question 1 :
 *
 *     arrivee1 < depart2   ET   arrivee2 < depart1
 *
 * Si on met <= a la place, un depart le jour J et une arrivee le jour J passent pour un
 * conflit, et on ne peut plus enchainer deux clients sur le meme bungalow.
 *
 * Les fermetures bloquent avec les memes bornes : debut inclus, fin exclue.
 */
final class Disponibilite
{
    /**
     * Compte les lignes en conflit : les reservations CONFIRMEE et les periodes de fermeture.
     * Une seule requete SQL avec des parametres lies, pas de boucle PHP sur les reservations.
     *
     * @param int|null $exclure reservation a ignorer, ca servira pour modifier un sejour deja pris
     */
    public static function conflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $exclure = null,
    ): int {
        $req = $db->prepare(
            'SELECT COUNT(*) FROM (
                 SELECT r.id
                   FROM reservation r
                  WHERE r.id_bungalow = :bungalow_r
                    AND r.statut = \'CONFIRMEE\'
                    AND r.arrivee < :depart_r
                    AND r.depart  > :arrivee_r
                    AND (:exclure_test IS NULL OR r.id <> :exclure_valeur)
                 UNION ALL
                 SELECT f.id
                   FROM fermeture f
                  WHERE f.id_bungalow = :bungalow_f
                    AND f.debut < :depart_f
                    AND f.fin   > :arrivee_f
             )'
        );
        $req->execute([
            'bungalow_r' => $idBungalow,
            'depart_r' => $depart,
            'arrivee_r' => $arrivee,
            'exclure_test' => $exclure,
            'exclure_valeur' => $exclure,
            'bungalow_f' => $idBungalow,
            'depart_f' => $depart,
            'arrivee_f' => $arrivee,
        ]);
        return (int) $req->fetchColumn();
    }

    /** Le bungalow est il libre sur toute la periode demandee ? */
    public static function estLibre(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $exclure = null,
    ): bool {
        return self::conflits($db, $idBungalow, $arrivee, $depart, $exclure) === 0;
    }
}
