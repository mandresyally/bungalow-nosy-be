<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Demande;
use Bungalows\Etude;
use Bungalows\Recherche;
use Bungalows\Reservation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 *   recherche : ['nuits' => n, 'depuis' => date, 'resultats' => [[nom, date|null], ...]]  (bonus A)
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    $bungalows = $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll();
    Flight::render('accueil', $extra + [
        'bungalows' => $bungalows,
        'recherche' => prochainesArrivees($db, $bungalows),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/**
 * Bonus A - pour chaque bungalow, la premiere arrivee libre pour le nombre de nuits demande,
 * cherchee a partir de la date du jour. Le nombre de nuits se regle dans la page.
 */
function prochainesArrivees(PDO $db, array $bungalows): array
{
    $nuits = (int) (Flight::request()->query->nuits_libres ?: Flight::request()->data->nuits_libres ?: 3);
    $nuits = max(1, min($nuits, 30));
    $depuis = jourDuFormulaire();

    $resultats = [];
    foreach ($bungalows as $b) {
        $resultats[] = [
            $b['nom'],
            Recherche::prochaineArrivee($db, (int) $b['id'], $nuits, $depuis),
        ];
    }

    return ['nuits' => $nuits, 'depuis' => $depuis, 'resultats' => $resultats];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

/**
 * POST /devis - controle la demande (R1 a R4, R7, R2) puis calcule le devis (R5 a R12).
 * Toutes les regles sont dans src/, ici on ne fait que lire le formulaire et passer a la vue.
 */
Flight::route('POST /devis', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $etude = Etude::etudier(Base::ouvrir(), Demande::depuisFormulaire($saisie), $jour);
    $devis = $etude['devis'];

    page([
        'saisie' => $saisie,
        'resultat' => [
            'erreurs' => $etude['refus'],
            'lignes' => $devis === null ? [] : $devis->lignes(),
            'detail' => $devis === null ? [] : $devis->detail,
            'reservable' => $devis !== null,
        ],
        'message' => $devis === null
            ? null
            : ['type' => 'ok', 'texte' => 'Demande acceptable, voici le devis.'],
    ]);
});

/**
 * POST /reserver - refait tous les controles et tout le calcul, puis enregistre.
 * La verification de dispo et l'insertion sont dans la meme transaction (R15).
 */
Flight::route('POST /reserver', function () {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $etude = Etude::etudier($db, Demande::depuisFormulaire($saisie), $jour);
    $devis = $etude['devis'];

    if ($devis === null) {
        page(['saisie' => $saisie, 'resultat' => ['erreurs' => $etude['refus']]]);

        return;
    }

    $fait = Reservation::enregistrer($db, Demande::depuisFormulaire($saisie), $devis, $jour);
    if ($fait['refus'] !== null) {
        page(['saisie' => $saisie, 'resultat' => ['erreurs' => [$fait['refus']]]]);

        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => 'Reservation n' . $fait['id'] . ' enregistree.'],
        'resultat' => ['lignes' => $devis->lignes(), 'detail' => $devis->detail],
    ]);
});

/**
 * POST /annuler/@id - annulation logique, avec la penalite (R13, R14).
 * La date du jour du formulaire sert de date d'annulation.
 */
Flight::route('POST /annuler/@id', function (string $id) {
    $jour = jourDuFormulaire();
    $fait = Reservation::annuler(Base::ouvrir(), (int) $id, $jour);

    if ($fait['refus'] !== null) {
        page(['message' => ['type' => 'erreur', 'texte' => $fait['refus']]]);

        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => 'Reservation n' . (int) $id . ' annulee le ' . $jour . '.'],
        'resultat' => ['lignes' => $fait['annulation']->lignes()],
    ]);
});

Flight::start();
