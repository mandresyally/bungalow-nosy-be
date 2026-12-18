<?php
declare(strict_types=1);

/**
 * Preuve de concurrence (niveau 3, R15).
 *
 * A lancer : php concurrence.php
 *
 * Le script ouvre DEUX connexions SQLite sur le meme fichier et joue deux fois le meme
 * scenario : deux clients demandent le meme bungalow sur les memes nuits, en meme temps.
 *
 *   (a) sans verrou        : chacun verifie, chacun insere -> deux reservations pour un bungalow
 *   (b) avec BEGIN IMMEDIATE : le second ne peut meme pas commencer, puis voit la reservation
 *                              du premier et se fait refuser -> une seule reservation
 *
 * Le fichier de travail est separe de la base de l'application, pour ne rien abimer.
 */

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;

const FICHIER = __DIR__ . '/data/concurrence.sqlite';
const BUNGALOW = 2;                 // Vanille
const ARRIVEE = '2027-04-10';       // periode libre dans le seed : ni reservation ni fermeture
const DEPART = '2027-04-13';

/** Une connexion sur le fichier de travail. busy_timeout a 0 : on veut voir le refus tout de suite. */
function connexion(): PDO
{
    $db = new PDO('sqlite:' . FICHIER);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');

    return $db;
}

function baseNeuve(): void
{
    if (file_exists(FICHIER)) {
        unlink(FICHIER);
    }
    $db = connexion();
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
}

function inserer(PDO $db, string $client): void
{
    $req = $db->prepare(
        'INSERT INTO reservation
             (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
              statut, net, taxe, verse, cree_le)
         VALUES (:b, :nom, :mail, :a, :d, 2, 0, \'CONFIRMEE\', 540000, 12000, 162000, \'2026-12-18\')'
    );
    $req->execute([
        'b' => BUNGALOW,
        'nom' => $client,
        'mail' => strtolower($client) . '@exemple.mg',
        'a' => ARRIVEE,
        'd' => DEPART,
    ]);
}

function combien(PDO $db): int
{
    $req = $db->prepare(
        'SELECT COUNT(*) FROM reservation
          WHERE id_bungalow = :b AND statut = \'CONFIRMEE\' AND arrivee = :a AND depart = :d'
    );
    $req->execute(['b' => BUNGALOW, 'a' => ARRIVEE, 'd' => DEPART]);

    return (int) $req->fetchColumn();
}

function titre(string $t): void
{
    echo PHP_EOL, $t, PHP_EOL, str_repeat('-', strlen($t)), PHP_EOL;
}

function etape(string $qui, string $quoi): void
{
    printf("  %-8s %s%s", $qui, $quoi, PHP_EOL);
}

echo 'Deux clients veulent Vanille du ', ARRIVEE, ' au ', DEPART, ', en meme temps.', PHP_EOL;

// ---------------------------------------------------------------- (a) sans verrou
titre('(a) Sans verrou : la double reservation passe');
baseNeuve();
$a = connexion();
$b = connexion();

etape('ALICE', 'verifie la disponibilite : ' . (Disponibilite::estLibre($a, BUNGALOW, ARRIVEE, DEPART) ? 'LIBRE' : 'occupe'));
etape('BOB', 'verifie la disponibilite : ' . (Disponibilite::estLibre($b, BUNGALOW, ARRIVEE, DEPART) ? 'LIBRE' : 'occupe'));
etape('', '(les deux ont vu "libre", personne n\'a encore ecrit)');
inserer($a, 'Alice');
etape('ALICE', 'insere sa reservation');
inserer($b, 'Bob');
etape('BOB', 'insere sa reservation');

$n = combien($a);
echo PHP_EOL, '  Resultat : ', $n, ' reservation(s) confirmee(s) sur le meme bungalow et les memes nuits.', PHP_EOL;
echo '  ', $n > 1 ? 'DOUBLE RESERVATION : le cauchemar de Mme Voahangy.' : 'pas de doublon', PHP_EOL;

// ---------------------------------------------------------------- (b) avec BEGIN IMMEDIATE
titre('(b) Avec BEGIN IMMEDIATE : le second est refuse');
baseNeuve();
$a = connexion();
$b = connexion();

$a->exec('BEGIN IMMEDIATE');
etape('ALICE', 'BEGIN IMMEDIATE : elle prend le verrou d\'ecriture tout de suite');
etape('ALICE', 'verifie la disponibilite : ' . (Disponibilite::estLibre($a, BUNGALOW, ARRIVEE, DEPART) ? 'LIBRE' : 'occupe'));

try {
    $b->exec('BEGIN IMMEDIATE');
    etape('BOB', 'BEGIN IMMEDIATE : accepte (ce n\'est pas ce qu\'on attend)');
} catch (PDOException $e) {
    etape('BOB', 'BEGIN IMMEDIATE : REFUSE -> ' . trim(explode(':', $e->getMessage(), 2)[1] ?? $e->getMessage()));
    etape('', '(Bob ne peut meme pas commencer sa verification, il doit attendre)');
}

inserer($a, 'Alice');
$a->exec('COMMIT');
etape('ALICE', 'insere puis COMMIT : le verrou est rendu');

$b->exec('BEGIN IMMEDIATE');
etape('BOB', 'BEGIN IMMEDIATE : accepte maintenant');
$libre = Disponibilite::estLibre($b, BUNGALOW, ARRIVEE, DEPART);
etape('BOB', 'verifie la disponibilite : ' . ($libre ? 'LIBRE' : 'OCCUPE, il voit la reservation d\'Alice'));
if ($libre) {
    inserer($b, 'Bob');
    $b->exec('COMMIT');
    etape('BOB', 'insere puis COMMIT');
} else {
    $b->exec('ROLLBACK');
    etape('BOB', 'ROLLBACK : sa demande est refusee, rien n\'est ecrit');
}

$n = combien($a);
echo PHP_EOL, '  Resultat : ', $n, ' reservation(s) confirmee(s).', PHP_EOL;
echo '  ', $n === 1 ? 'Une seule : le verrou a fait son travail.' : 'PROBLEME, il y en a ' . $n, PHP_EOL;

unlink(FICHIER);
echo PHP_EOL, 'Fichier de travail supprime.', PHP_EOL;
