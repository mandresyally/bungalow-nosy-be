<?php
declare(strict_types=1);

namespace Bungalows;

/**
 * Une demande de sejour : les champs du formulaire, lus une bonne fois pour toute.
 * Pas de calcul d'argent ici, juste les dates et le compte des places.
 */
final class Demande
{
    public function __construct(
        public readonly int $idBungalow,
        public readonly string $nomClient,
        public readonly string $email,
        public readonly string $arrivee,
        public readonly string $depart,
        public readonly int $adultes,
        public readonly int $enfants,
    ) {
    }

    /** Construit la demande depuis le tableau de champs du formulaire. */
    public static function depuisFormulaire(array $champs): self
    {
        return new self(
            (int) ($champs['id_bungalow'] ?? 0),
            trim((string) ($champs['nom_client'] ?? '')),
            trim((string) ($champs['email'] ?? '')),
            (string) ($champs['arrivee'] ?? ''),
            (string) ($champs['depart'] ?? ''),
            (int) ($champs['adultes'] ?? 0),
            (int) ($champs['enfants'] ?? 0),
        );
    }

    /** R1 : est ce que les deux dates sont des vrai dates au format AAAA-MM-JJ ? */
    public function datesLisibles(): bool
    {
        return Dates::lire($this->arrivee) !== null && Dates::lire($this->depart) !== null;
    }

    /** Les nuits du sejour : arrivee incluse, depart exclu. */
    public function nuits(): array
    {
        return Dates::nuits($this->arrivee, $this->depart);
    }

    /** Nombre de nuits. Du 10 au 12 ca fait deux nuits, pas trois. */
    public function nombreNuits(): int
    {
        return Dates::ecartJours($this->arrivee, $this->depart);
    }

    /**
     * R3 : places occupees = adultes + enfants / 2 arrondi au dessus.
     * Tout en entier : intdiv($enfants + 1, 2) donne le meme resultat que ceil($enfants / 2),
     * mais sans passer par un flottant (voir l'annexe du sujet).
     */
    public function placesOccupees(): int
    {
        return $this->adultes + intdiv($this->enfants + 1, 2);
    }

    /** Le courriel sert a reconnaitre le client (R9) : minuscules, sans espace autour. */
    public function courrielNormalise(): string
    {
        return mb_strtolower(trim($this->email));
    }
}
