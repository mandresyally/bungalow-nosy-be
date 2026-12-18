-- ============================================================================
-- Bonus B : la base se defend elle meme
--
-- A lancer :  sqlite3 data/bungalows.sqlite < bonus-declencheur.sql
--
-- Le declencheur refuse l'insertion d'une reservation CONFIRMEE qui chevauche une autre
-- reservation CONFIRMEE du meme bungalow, avec le message CHEVAUCHEMENT. Il s'applique a
-- TOUT INSERT, meme ecrit a la main dans sqlite3 ou par un autre programme, alors que le
-- controle PHP ne protege que ce qui passe par l'application.
--
-- La condition est exactement la meme que celle de la classe Disponibilite, avec les deux
-- comparaisons strictes : un depart le jour J et une arrivee le jour J ne se chevauchent pas.
-- ============================================================================

DROP TRIGGER IF EXISTS reservation_sans_chevauchement;

CREATE TRIGGER reservation_sans_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT')
     WHERE EXISTS (
         SELECT 1
           FROM reservation r
          WHERE r.id_bungalow = NEW.id_bungalow
            AND r.statut = 'CONFIRMEE'
            AND r.arrivee < NEW.depart
            AND r.depart  > NEW.arrivee
     );
END;

-- ============================================================================
-- Demonstration : deux INSERT ecrits a la main, sans passer par PHP.
-- Le tout est dans une transaction annulee a la fin, pour ne rien laisser en base.
-- ============================================================================

BEGIN;

.print ''
.print '--- 1er INSERT : Vanille du 10 au 13 mai 2027, periode libre -> doit passer'
INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
VALUES
    (2, 'Premier Client', 'premier@exemple.mg', '2027-05-10', '2027-05-13', 2, 0,
     'CONFIRMEE', 648000, 12000, 195000, '2026-12-18');
.print '    insere, reservation acceptee'

.print ''
.print '--- 2e INSERT : Vanille du 12 au 15 mai 2027, une nuit en commun -> doit echouer'
INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
VALUES
    (2, 'Second Client', 'second@exemple.mg', '2027-05-12', '2027-05-15', 2, 0,
     'CONFIRMEE', 648000, 12000, 195000, '2026-12-18');
.print '    si cette ligne s affiche sans erreur au dessus, le declencheur n a pas marche'

.print ''
.print '--- 3e INSERT : Vanille du 13 au 16 mai 2027, arrivee le jour du depart -> doit passer'
INSERT INTO reservation
    (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
     statut, net, taxe, verse, cree_le)
VALUES
    (2, 'Troisieme Client', 'troisieme@exemple.mg', '2027-05-13', '2027-05-16', 2, 0,
     'CONFIRMEE', 648000, 12000, 195000, '2026-12-18');
.print '    insere, le declencheur laisse bien passer l enchainement de deux clients'

.print ''
.print '--- Etat avant annulation de la transaction :'
SELECT '    ' || COUNT(*) || ' reservation(s) en mai 2027 sur Vanille'
  FROM reservation
 WHERE id_bungalow = 2 AND statut = 'CONFIRMEE' AND arrivee LIKE '2027-05%';

ROLLBACK;

.print ''
.print '--- Transaction annulee, la base est revenue a son etat de depart.'
.print '--- Le declencheur, lui, reste en place.'
