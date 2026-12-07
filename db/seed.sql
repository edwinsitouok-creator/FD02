-- TaxiP Yaoundé: sample data (14 places, 30 fare reports).
-- Coordinates are APPROXIMATE (good enough for the straight-line estimation): verify them before submitting.
-- Report dates are relative to NOW() so they always stay inside the 90-day window.

INSERT INTO places (id, name, neighbourhood, latitude, longitude) VALUES
 (1,  'Poste Centrale',   'Centre-ville', 3.866700, 11.517000),
 (2,  'Mvan',             'Mvan',         3.823600, 11.518500),
 (3,  'Ngoa-Ekellé',      'Ngoa-Ekellé',  3.858500, 11.500500),
 (4,  'Bastos',           'Bastos',       3.895000, 11.510500),
 (5,  'Mokolo',           'Mokolo',       3.874500, 11.511500),
 (6,  'Nsimalen Airport', 'Nsimalen',     3.722600, 11.553300),
 (7,  'Mvog-Mbi',         'Mvog-Mbi',     3.833700, 11.520000),
 (8,  'Biyem-Assi',       'Biyem-Assi',   3.830000, 11.490500),
 (9,  'Melen',            'Melen',        3.862000, 11.496000),
 (10, 'Essos',            'Essos',        3.870000, 11.533000),
 (11, 'Obili',            'Obili',        3.853100, 11.502600),
 (12, 'Etoudi',           'Etoudi',       3.901900, 11.519500),
 (13, 'Nlongkak',         'Nlongkak',     3.878500, 11.517000),
 (14, 'Omnisport',        'Omnisport',    3.888000, 11.526000);

-- ids: 1 Poste Centrale, 2 Mvan, 3 Ngoa-Ekellé, 4 Bastos, 5 Mokolo, 6 Nsimalen, 7 Mvog-Mbi, 8 Biyem-Assi, 9 Melen, 10 Essos
INSERT INTO fare_reports (origin_id, destination_id, price, ride_type, period, reported_at) VALUES
 -- Poste Centrale -> Mvan, shared seat, day (5 reports)
 (1, 2,  300, 'place',  'day',   NOW() - INTERVAL 3  DAY),
 (1, 2,  300, 'place',  'day',   NOW() - INTERVAL 9  DAY),
 (1, 2,  350, 'place',  'day',   NOW() - INTERVAL 15 DAY),
 (1, 2,  300, 'place',  'day',   NOW() - INTERVAL 30 DAY),
 (1, 2,  300, 'place',  'day',   NOW() - INTERVAL 52 DAY),
 -- Poste Centrale -> Mvan, private ride, day (3 reports)
 (1, 2, 1500, 'course', 'day',   NOW() - INTERVAL 4  DAY),
 (1, 2, 1800, 'course', 'day',   NOW() - INTERVAL 20 DAY),
 (1, 2, 1500, 'course', 'day',   NOW() - INTERVAL 41 DAY),
 -- Poste Centrale -> Mvan, shared seat, night (2 reports: fallback formula applies)
 (1, 2,  400, 'place',  'night', NOW() - INTERVAL 6  DAY),
 (1, 2,  400, 'place',  'night', NOW() - INTERVAL 25 DAY),
 -- Ngoa-Ekellé -> Bastos, shared seat, day (4 reports)
 (3, 4,  300, 'place',  'day',   NOW() - INTERVAL 2  DAY),
 (3, 4,  350, 'place',  'day',   NOW() - INTERVAL 11 DAY),
 (3, 4,  300, 'place',  'day',   NOW() - INTERVAL 33 DAY),
 (3, 4,  350, 'place',  'day',   NOW() - INTERVAL 60 DAY),
 -- Ngoa-Ekellé -> Bastos, private ride, day (3 reports)
 (3, 4, 1500, 'course', 'day',   NOW() - INTERVAL 5  DAY),
 (3, 4, 1500, 'course', 'day',   NOW() - INTERVAL 18 DAY),
 (3, 4, 2000, 'course', 'day',   NOW() - INTERVAL 47 DAY),
 -- Mokolo -> Nsimalen Airport, private ride, day (3 reports)
 (5, 6, 5000, 'course', 'day',   NOW() - INTERVAL 7  DAY),
 (5, 6, 5500, 'course', 'day',   NOW() - INTERVAL 22 DAY),
 (5, 6, 6000, 'course', 'day',   NOW() - INTERVAL 70 DAY),
 -- Mokolo -> Nsimalen Airport, private ride, night (2 reports: fallback formula applies)
 (5, 6, 6500, 'course', 'night', NOW() - INTERVAL 12 DAY),
 (5, 6, 7000, 'course', 'night', NOW() - INTERVAL 38 DAY),
 -- Melen -> Essos, shared seat, day (3 reports)
 (9, 10, 300, 'place',  'day',   NOW() - INTERVAL 1  DAY),
 (9, 10, 350, 'place',  'day',   NOW() - INTERVAL 14 DAY),
 (9, 10, 300, 'place',  'day',   NOW() - INTERVAL 44 DAY),
 -- Biyem-Assi -> Poste Centrale, shared seat, day (4 reports)
 (8, 1,  350, 'place',  'day',   NOW() - INTERVAL 8  DAY),
 (8, 1,  400, 'place',  'day',   NOW() - INTERVAL 19 DAY),
 (8, 1,  350, 'place',  'day',   NOW() - INTERVAL 36 DAY),
 (8, 1,  300, 'place',  'day',   NOW() - INTERVAL 80 DAY),
 -- Mvog-Mbi -> Mvan, shared seat, day (1 report: fallback formula applies)
 (7, 2,  250, 'place',  'day',   NOW() - INTERVAL 10 DAY);
