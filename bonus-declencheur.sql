CREATE TRIGGER IF NOT EXISTS reservation_confirmee_sans_chevauchement
BEFORE INSERT ON reservation
FOR EACH ROW
WHEN NEW.statut = 'CONFIRMEE'
 AND EXISTS (
    SELECT 1
    FROM reservation existante
    WHERE existante.id_bungalow = NEW.id_bungalow
      AND existante.statut = 'CONFIRMEE'
      AND NEW.arrivee < existante.depart
      AND existante.arrivee < NEW.depart
 )
BEGIN
    SELECT RAISE(ABORT, 'CHEVAUCHEMENT');
END;
