-- Basic data: priorities, status values, sections and recipients
BEGIN;
INSERT INTO prioritaet(name,bedeutung,sortierung) VALUES
 ('muss','zwingend erforderlich',1),('soll','sehr wichtig, sollte nach Möglichkeit umgesetzt werden',2),('kann','nice-to-have, optional',3);
INSERT INTO status(name,sortierung) VALUES ('neu',1),('offen',2),('ja',3),('nein',4);
INSERT INTO abschnitt(name,kuerzel,sortierung) VALUES
 ('Architektur und Grundriss','AG',1),
 ('Außenanlagen und Stellplätze','AA',2),
 ('Besondere Wünsche / Optionen','BW',3),
 ('Elektro, Netzwerk und Smart Home','EL',4),
 ('Energie und Haustechnik','EH',5),
 ('Grundstück und Lage','GL',6),
 ('Innenausbau und Oberflächen','IA',7),
 ('Tragwerk und Bauweise','TB',8),
 ('Möbel und Küche','MK',9);
INSERT INTO adressat(name) VALUES ('Architekt'),('Elektriker'),('Energieberater'),('Fensterbauer'),('Fliesenleger'),('Galabauer'),('Heizungsbauer'),('Küchenstudio'),('Maler'),('Rohbauer'),('Sanitär'),('Schreiner'),('Zimmerer');
COMMIT;
