-- ════════════════════════════════════════════════════════════════════
-- VIVORA – Module 4 : Lieux & Événements
-- Base de données : vivora_db (MySQL 5.7+ / MariaDB, XAMPP)
-- Exécution : phpMyAdmin > onglet "SQL" > coller ce fichier, ou
--             mysql -u root vivora_db < vivora_db.sql
-- ════════════════════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS vivora_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE vivora_db;

-- ════════════════════════════════════════════════════════════════════
-- TABLE utilisateur
-- Comptes du site. role = 'admin' → accès au Back Office (administration).
-- role = 'utilisateur' → Front Office uniquement.
-- Comptes de test : admin@vivora.tn / Admin123!  et  sami.benali@vivora.tn / Vivora123
-- ════════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS utilisateur;

CREATE TABLE utilisateur (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom              VARCHAR(50)  NOT NULL,
    prenom           VARCHAR(50)  NOT NULL,
    email            VARCHAR(150) NOT NULL,
    mot_de_passe     VARCHAR(255) NOT NULL,
    role             ENUM('utilisateur','admin') NOT NULL DEFAULT 'utilisateur',
    statut           ENUM('actif','bloque')      NOT NULL DEFAULT 'actif',
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_utilisateur_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, role, statut) VALUES
('Vivora', 'Admin', 'admin@vivora.tn', '$2y$10$ZvGRbDH504zs4fj.mCfk7.lq4qpzmNbG5o5ZfciQRJf9R2qqmDfNe', 'admin', 'actif'),
('Ben Ali', 'Sami', 'sami.benali@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', 'utilisateur', 'actif'),
('Gharbi', 'Youssef', 'youssef.gharbi@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', 'utilisateur', 'bloque');

-- ════════════════════════════════════════════════════════════════════
-- TABLE lieu
-- Un lieu accessible (relation 1 → N avec evenement)
-- ════════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS lieu;

CREATE TABLE lieu (
    id                 INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    nom                VARCHAR(150)     NOT NULL,
    ville              VARCHAR(60)      NOT NULL,
    adresse            VARCHAR(255)    NOT NULL,
    description        TEXT             NULL,
    -- Critères d'accessibilité PMR (règle métier : filtre des lieux)
    rampe_acces        TINYINT(1)       NOT NULL DEFAULT 0,
    ascenseur          TINYINT(1)       NOT NULL DEFAULT 0,
    toilettes_adaptees TINYINT(1)       NOT NULL DEFAULT 0,
    parking_pmr        TINYINT(1)       NOT NULL DEFAULT 0,
    image              VARCHAR(255)     NULL,
    created_at         TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_lieu_ville (ville)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════
-- TABLE evenement
-- Relation N → 1 : un événement se déroule DANS un lieu (FK lieu_id)
-- Règle métier : date_evenement ne peut pas être dans le passé
-- (vérifiée en PHP ; en base, pas de contrainte pour permettre les
--  données de test "passées" et l'affichage de l'historique)
-- ════════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS evenement;

CREATE TABLE evenement (
    id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    lieu_id        INT UNSIGNED     NOT NULL,               -- FK → lieu.id
    titre          VARCHAR(200)     NOT NULL,
    description    TEXT             NULL,
    date_evenement DATE             NOT NULL,
    heure          TIME             NOT NULL DEFAULT '09:00:00',
    capacite_max   INT UNSIGNED     NOT NULL DEFAULT 50,    -- capacité maximale (règle métier)
    image          VARCHAR(255)     NULL,
    created_at     TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_evenement_date (date_evenement),
    INDEX idx_evenement_lieu (lieu_id),
    CONSTRAINT fk_evenement_lieu
        FOREIGN KEY (lieu_id) REFERENCES lieu (id)
        ON DELETE CASCADE                                -- suppression du lieu = suppression de ses événements
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════
-- TABLE inscription_evenement
-- Inscription d'une personne à un événement (Front Office)
-- Règles métier :
--   • UNIQUE(evenement_id, email) : une personne (email) ne peut pas
--     s'inscrire deux fois au même événement
--   • le contrôleur vérifie places restantes (capacité max) et
--     date non passée avant chaque INSERT
-- ════════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS inscription_evenement;

CREATE TABLE inscription_evenement (
    id                    INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    evenement_id          INT UNSIGNED     NOT NULL,        -- FK → evenement.id
    prenom                VARCHAR(100)     NOT NULL,
    nom                   VARCHAR(100)     NOT NULL,
    email                 VARCHAR(150)     NOT NULL,
    telephone             VARCHAR(20)      NULL,
    besoin_accessibilite  VARCHAR(500)     NULL,
    date_inscription      TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at            TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_inscription_evenement_email (evenement_id, email),
    CONSTRAINT fk_inscription_evenement
        FOREIGN KEY (evenement_id) REFERENCES evenement (id)
        ON DELETE CASCADE                                -- suppression de l'événement = suppression des inscriptions
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════
-- JEUX DE DONNÉES DE TEST (lieux tunisiens, événements inclusifs)
-- Dates cohérentes avec une validation en décembre 2026 :
-- événements à venir (> 2026-12-02) et quelques événements passés
-- ════════════════════════════════════════════════════════════════════

INSERT INTO lieu (nom, ville, adresse, description, rampe_acces, ascenseur, toilettes_adaptees, parking_pmr, image) VALUES
('Centre Culturel Ibn Rachiq', 'Tunis', '14, Rue Ibn Rachiq, Lafayette', 'Maison de la culture au cœur de Tunis : expositions, théâtre et conférences. Entièrement rénové en 2024 pour l''accessibilité PMR.', 1, 1, 1, 1, NULL),
('Espace Capacités Ariana', 'Ariana', '7, Avenue Hédi Nouira, Ariana', 'Centre de formation et d''insertion professionnelle des personnes en situation de handicap. Salles spacieuses et accueil adapté.', 1, 0, 1, 1, NULL),
('Palais des Congrès', 'Sousse', 'Route de Tunis Km 3, Sousse Jawahra', 'Grand complexe de congrès au Sahel : auditorium de 800 places, salles modulables, toutes accessibles en fauteuil roulant.', 1, 1, 1, 1, NULL),
('Maison de la Culture de Sfax', 'Sfax', '54, Avenue Habib Bourguiba, Sfax', 'Programmation culturelle variée (théâtre, cinéma, expositions). Ascenseur en cours d''installation.', 1, 0, 0, 1, NULL),
('Parc du Belvédère', 'Tunis', 'Boulevard du 9 Avril 1938, Tunis', 'Plus grand parc urbain de Tunis : allées stabilisées accessibles, aires de repos ombragées, sanitaires adaptés à l''entrée principale.', 1, 0, 1, 0, NULL),
('Centre Sportif El Menzah', 'Tunis', 'Complexe Sportif El Menzah VI, Tunis', 'Complexe olympique : piscine adaptée avec winch de mise à l''eau, gymnase et pistes d''athlétisme accessibles.', 1, 1, 1, 1, NULL),
('Médina Community Hall', 'Nabeul', 'Route de la Corniche, Nabeul', 'Salle polyvalente communautaire : ateliers, rencontres associatives et événements de proximité.', 0, 0, 0, 0, NULL);

INSERT INTO evenement (lieu_id, titre, description, date_evenement, heure, capacite_max, image) VALUES
(1, 'Exposition : Art Inclusif', 'Vernissage et exposition d''œuvres réalisées par des artistes en situation de handicap. Guidage sonore et maquettes tactiles prévus.', '2026-12-18', '10:00:00', 80, NULL),
(2, 'Forum Emploi & Handicap 2027', 'Rencontres entre recruteurs inclusifs et candidats en situation de handicap. CV anonymisés, ateliers de simulation d''entretien.', '2027-01-15', '09:00:00', 120, NULL),
(3, 'Conférence : Villes Inclusives', 'Conférence nationale sur l''accessibilité urbaine : témoignages, retours d''expérience des collectivités et ateliers participatifs.', '2027-02-10', '09:30:00', 300, NULL),
(1, 'Atelier Théâtre Adapté', 'Atelier d''initiation au théâtre pour personnes en fauteuil roulant et déficients visuels. Encadré par la troupe El Teatro.', '2027-01-08', '14:00:00', 25, NULL),
(5, 'Marche Santé au Parc du Belvédère', 'Marche douce et accessible (boucle de 2 km, piste stabilisée), encadrée par des coachs adaptés. Prêt de fauteuils possible.', '2026-12-27', '09:00:00', 60, NULL),
(6, 'Baptême de Natation Adapté', 'Séances découverte en piscine adaptée, encadrement par des moniteurs formés. Winch de mise à l''eau disponible sur place.', '2027-01-20', '11:00:00', 20, NULL),
(3, 'Soirée Caritative Sahel', 'Gala de soutien au financement d''équipements d''accessibilité pour les écoles publiques du Sahel.', '2026-12-31', '19:30:00', 200, NULL),
(4, 'Séance Cinéma Audio-Décrite', 'Projection du film « L''Ombre de Tunis » en audio-description pour déficients visuels, sous-titres pour malentendants.', '2026-11-21', '18:00:00', 90, NULL),
(2, 'Atelier CV & Entretien Adapté', 'Événement passé : accompagnement à la rédaction de CV accessibles et simulations d''entretien.', '2026-10-30', '10:00:00', 40, NULL);

-- Quelques inscriptions de démonstration (un email unique par événement)
INSERT INTO inscription_evenement (evenement_id, prenom, nom, email, telephone, besoin_accessibilite, date_inscription) VALUES
(1, 'Amine', 'Ben Salah', 'amine.bensalah@gmail.com',   '+216 22 111 222', 'Place en premier rang, fauteuil roulant', '2026-11-25 09:12:00'),
(1, 'Salma', 'Trabelsi',  'salma.trabelsi@gmail.com',  '+216 98 333 444', 'Interprète en langue des signes tunisienne', '2026-11-26 14:40:00'),
(1, 'Youssef', 'Karoui',  'youssef.karoui@gmail.com', '+216 55 555 666', NULL, '2026-11-28 08:05:00'),
(2, 'Rania', 'Mabrouk',   'rania.mabrouk@gmail.com',   '+216 20 777 888', 'Document en braille pour le stand d''accueil', '2026-11-20 11:30:00'),
(2, 'Karim', 'Jelassi',   'karim.jelassi@gmail.com',  '+216 29 999 000', NULL, '2026-11-22 16:20:00'),
(3, 'Ines', 'Chaouch',    'ines.chaouch@gmail.com',   NULL,              'Boucle magnétique pour appareil auditif', '2026-11-15 10:00:00'),
(4, 'Mohamed', 'Ali',     'mohamed.ali@gmail.com',   '+216 52 121 212', 'Fauteuil roulant, place de plain-pied', '2026-11-29 09:45:00'),
(5, 'Fatma', 'Zouari',    'fatma.zouari@gmail.com',   '+216 24 343 434', NULL, '2026-11-30 17:10:00'),
(6, 'Nizar', 'Haddad',    'nizar.haddad@gmail.com',  '+216 21 565 656', 'Accompagnateur pour transfert piscine', '2026-12-01 12:00:00');
