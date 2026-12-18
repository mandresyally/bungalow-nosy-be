<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Ce qu'on sait d'un client, reconnu par son courriel (R9). */
final class Client
{
    /**
     * R9 - le nombre de sejours termines : des reservations CONFIRMEE dont le depart
     * est a la date du jour ou avant. Un sejour annule ou encore a venir ne compte pas.
     * Le courriel est compare en minuscule et sans espace autour, des deux cotes.
     */
    public static function sejoursTermines(PDO $db, string $courriel, string $jour): int
    {
        $req = $db->prepare(
            'SELECT COUNT(*)
               FROM reservation
              WHERE lower(trim(email)) = :courriel
                AND statut = \'CONFIRMEE\'
                AND depart <= :jour'
        );
        $req->execute([
            'courriel' => mb_strtolower(trim($courriel)),
            'jour' => $jour,
        ]);

        return (int) $req->fetchColumn();
    }
}
