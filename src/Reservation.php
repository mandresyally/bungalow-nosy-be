<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use Throwable;

/**
 * Enregistrement et annulation d'une reservation.
 *
 * R15 - le point important : la verification de disponibilite et l'insertion doivent etre
 * dans LA MEME transaction, verrouillee des le debut. On ecrit donc BEGIN IMMEDIATE a la
 * main au lieu d'utiliser PDO::beginTransaction(), parce que PDO envoie un simple BEGIN,
 * qui est differe : avec un BEGIN tout court, SQLite ne prend le verrou d'ecriture qu'au
 * moment du premier INSERT, et deux clients peuvent donc faire leur SELECT de verification
 * en meme temps avant que l'un des deux n'ecrive.
 *
 * Toute sortie de la methode doit fermer la transaction, y compris sur exception, d'ou le
 * try/catch avec le ROLLBACK.
 */
final class Reservation
{
    /**
     * Enregistre la reservation. L'acompte est considere comme verse.
     *
     * @return array{id: ?int, refus: ?string}
     */
    public static function enregistrer(PDO $db, Demande $d, Devis $devis, string $jour): array
    {
        $db->exec('BEGIN IMMEDIATE');
        try {
            // Le verrou est deja pris : personne d'autre ne peut ecrire entre ce SELECT et l'INSERT.
            if (!Disponibilite::estLibre($db, $d->idBungalow, $d->arrivee, $d->depart)) {
                $db->exec('ROLLBACK');

                return ['id' => null, 'refus' => 'Bungalow occupe sur cette periode, quelqu\'un vient de le prendre.'];
            }

            $req = $db->prepare(
                'INSERT INTO reservation
                     (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                      statut, net, taxe, verse, cree_le)
                 VALUES
                     (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                      \'CONFIRMEE\', :net, :taxe, :verse, :cree_le)'
            );
            $req->execute([
                'id_bungalow' => $d->idBungalow,
                'nom_client' => $d->nomClient,
                'email' => $d->email,
                'arrivee' => $d->arrivee,
                'depart' => $d->depart,
                'adultes' => $d->adultes,
                'enfants' => $d->enfants,
                'net' => $devis->net,
                'taxe' => $devis->taxe,
                'verse' => $devis->acompte,
                'cree_le' => $jour,
            ]);
            $id = (int) $db->lastInsertId();

            $db->exec('COMMIT');

            return ['id' => $id, 'refus' => null];
        } catch (Throwable $e) {
            self::annulerLaTransaction($db);
            throw $e;
        }
    }

    /** Un ROLLBACK qui ne masque pas l'erreur d'origine s'il n'y a plus de transaction ouverte. */
    private static function annulerLaTransaction(PDO $db): void
    {
        try {
            $db->exec('ROLLBACK');
        } catch (Throwable) {
            // il n'y avait deja plus de transaction active, il n'y a rien a defaire
        }
    }
}
