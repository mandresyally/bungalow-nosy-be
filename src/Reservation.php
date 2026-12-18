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

    /**
     * Annulation logique : la ligne reste en base, son statut passe a ANNULEE et on y ecrit
     * la penalite, le remboursement et la date d'annulation. Une reservation annulee ne
     * bloque plus le bungalow, parce que Disponibilite ne compte que les CONFIRMEE.
     *
     * @return array{refus: ?string, annulation: ?Annulation, reservation: ?array}
     */
    public static function annuler(PDO $db, int $id, string $jour): array
    {
        $db->exec('BEGIN IMMEDIATE');
        try {
            $req = $db->prepare('SELECT * FROM reservation WHERE id = :id');
            $req->execute(['id' => $id]);
            $r = $req->fetch();

            $refus = self::refusDAnnulation($r, $jour);
            if ($refus !== null) {
                $db->exec('ROLLBACK');

                return ['refus' => $refus, 'annulation' => null, 'reservation' => null];
            }

            $annulation = Annulation::calculer(
                (int) $r['net'],
                (int) $r['verse'],
                (string) $r['arrivee'],
                $jour,
            );

            $maj = $db->prepare(
                'UPDATE reservation
                    SET statut = \'ANNULEE\',
                        penalite = :penalite,
                        remboursement = :remboursement,
                        annulee_le = :jour
                  WHERE id = :id
                    AND statut = \'CONFIRMEE\''
            );
            $maj->execute([
                'penalite' => $annulation->penalite,
                'remboursement' => $annulation->remboursement,
                'jour' => $jour,
                'id' => $id,
            ]);

            $db->exec('COMMIT');

            return ['refus' => null, 'annulation' => $annulation, 'reservation' => $r];
        } catch (Throwable $e) {
            self::annulerLaTransaction($db);
            throw $e;
        }
    }

    /** Les trois refus d'annulation prevus au 2.4 du sujet. */
    private static function refusDAnnulation(array|false $r, string $jour): ?string
    {
        if ($r === false) {
            return 'Reservation inconnue.';
        }
        if ($r['statut'] === 'ANNULEE') {
            return 'Cette reservation est deja annulee.';
        }
        if ($jour >= $r['depart']) {
            return 'Sejour termine : on ne peut plus annuler a la date de depart ni apres (depart le '
                . $r['depart'] . ').';
        }
        return null;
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
