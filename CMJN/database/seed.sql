
INSERT INTO utilisateurs (id, name, email, password_hash, role, email_verified_at) VALUES
(1, 'Admin CMJN',        'admin@cmjn.test',        '$2y$10$H.8URjLv.v35hIEffv1wFO4bZ8ieWkz8JyyrWZANUiRyl7hQxg2r2', 'admin',        datetime('now')),
(2, 'Gestionnaire Demo', 'gestionnaire@cmjn.test', '$2y$10$PZ2OcTBQs3j7meYPt.nssOB5ql/bE2A7fZnqp9O2PkNg9op0Vn41G', 'gestionnaire', datetime('now')),
(3, 'Employé Demo',      'employe@cmjn.test',      '$2y$10$.ERhBaB1P2tmjzaWaugW5uXeSGU.5hyQkUzAiVY0AJgn9Ykz2D4RS', 'utilisateur',  datetime('now'));

INSERT INTO categories (id, name, description) VALUES
(1, 'Impression et photocopie', 'Pages A4 et A3, noir et blanc ou couleur'),
(2, 'Reliure',                  'Spirale, thermocollée'),
(3, 'Grand format',             'Affiches et banderoles');

INSERT INTO produits (id, category_id, name, unit, unit_price) VALUES
(1, 1, 'Photocopie A4 noir et blanc', 'page',       100),
(2, 1, 'Impression A4 couleur',       'page',       500),
(3, 2, 'Reliure spirale',             'exemplaire', 3000),
(4, 2, 'Reliure thermocollée',        'exemplaire', 5000),
(5, 3, 'Affiche grand format',        'm2',         25000),
(6, 3, 'Banderole',                   'm2',         20000);

INSERT INTO clients (id, name, type, phone, email, address) VALUES
(1, 'Rakoto Andry',         'etudiant',    '034 00 000 01', 'andry@example.com',  'Antananarivo'),
(2, 'Rasoa Voahangy',       'particulier', '034 00 000 02', NULL,                 'Antananarivo'),
(3, 'Mada Print Services',  'entreprise',  '020 00 000 03', 'contact@example.com','Antananarivo'),
(4, 'Association Tanjona',  'entreprise',  '033 00 000 04', NULL,                 'Antananarivo');

INSERT INTO commandes (id, customer_id, user_id, status, due_date, total, note) VALUES
(1, 1, 3, 'en_production', '2026-12-10', 23000, 'Mémoire de fin d''études'),
(2, 3, 3, 'en_attente',    '2026-12-12', 50000, 'Affiches pour un salon'),
(3, 2, 3, 'prete',         '2026-12-05', 2500,  'À récupérer');

INSERT INTO lignes_commande (order_id, product_id, quantity, unit_price, line_total, option_note) VALUES
(1, 1, 200, 100,   20000, 'A4 noir et blanc, recto-verso'),
(1, 3, 1,   3000,  3000,  'Spirale noire'),
(2, 5, 2,   25000, 50000, 'Format A0'),
(3, 2, 5,   500,   2500,  NULL);