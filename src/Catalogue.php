<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Lecture des bungalows dans la base. */
final class Catalogue
{
    /** Le bungalow, ou null si le numero n'existe pas (le 2.4 dit qu'on le refuse). */
    public static function bungalow(PDO $db, int $id): ?array
    {
        $req = $db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $req->execute(['id' => $id]);
        $ligne = $req->fetch();
        return $ligne === false ? null : $ligne;
    }
}
