-- ════════════════════════════════════════════════════════════════════
-- VIVORA – Ajout Module Avis + données de test
-- Importez ce fichier dans phpMyAdmin : vivora_db → onglet SQL
-- Ce script est SAFE : il ne supprime aucune table existante.
-- ════════════════════════════════════════════════════════════════════

USE vivora_db;

-- ════════════════════════════════════════════════════════════════════
-- TABLE avis
-- ════════════════════════════════════════════════════════════════════
CREATE TABLE IF NOT EXISTS avis (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    evenement_id    INT UNSIGNED NOT NULL,
    utilisateur_id  INT UNSIGNED NOT NULL,
    note            TINYINT      NOT NULL CHECK (note BETWEEN 1 AND 5),
    commentaire     TEXT         NOT NULL,
    statut          ENUM('visible','masque') NOT NULL DEFAULT 'visible',
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_avis_user_event (evenement_id, utilisateur_id),
    INDEX idx_avis_evenement   (evenement_id),
    INDEX idx_avis_utilisateur (utilisateur_id),
    INDEX idx_avis_statut      (statut),
    CONSTRAINT fk_avis_evenement
        FOREIGN KEY (evenement_id)   REFERENCES evenement   (id) ON DELETE CASCADE,
    CONSTRAINT fk_avis_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════════
-- Événements passés supplémentaires pour les tests
-- ════════════════════════════════════════════════════════════════════
INSERT IGNORE INTO evenement (lieu_id, titre, description, date_evenement, heure, capacite_max) VALUES
(1, 'Atelier Accessibilité Numérique',
 'Initiation aux technologies d''assistance : lecteurs d''écran, agrandissement, claviers adaptés.',
 '2026-11-10', '10:00:00', 30),
(3, 'Journée PMR en Ville',
 'Visite guidée de Sousse en fauteuil roulant pour sensibiliser à l''accessibilité urbaine.',
 '2026-10-05', '09:00:00', 50),
(2, 'Conférence Handicap et Emploi',
 'Témoignages et ateliers pratiques sur l''insertion professionnelle des personnes handicapées.',
 '2026-09-15', '09:30:00', 80),
(6, 'Stage Natation Adaptée',
 'Cinq séances de natation adaptée pour adultes en situation de handicap moteur.',
 '2026-08-20', '10:00:00', 15);

-- Inscriptions de test pour les nouveaux événements passés
INSERT IGNORE INTO inscription_evenement
    (evenement_id, prenom, nom, email, telephone, besoin_accessibilite, date_inscription)
SELECT e.id, 'Rim',   'Boussaid', 'rim.boussaid@test.tn',   '+216 22 100 200', 'Fauteuil roulant',    '2026-11-01 09:00:00'
FROM evenement e WHERE e.titre = 'Atelier Accessibilité Numérique' LIMIT 1;

INSERT IGNORE INTO inscription_evenement
    (evenement_id, prenom, nom, email, telephone, besoin_accessibilite, date_inscription)
SELECT e.id, 'Tarek', 'Mansour',  'tarek.mansour@test.tn',  '+216 55 200 300', NULL,                  '2026-09-20 10:00:00'
FROM evenement e WHERE e.titre = 'Journée PMR en Ville' LIMIT 1;

INSERT IGNORE INTO inscription_evenement
    (evenement_id, prenom, nom, email, telephone, besoin_accessibilite, date_inscription)
SELECT e.id, 'Leila', 'Hamdi',    'leila.hamdi@test.tn',    '+216 98 300 400', 'Interprète LSF',      '2026-08-25 11:00:00'
FROM evenement e WHERE e.titre = 'Conférence Handicap et Emploi' LIMIT 1;

INSERT IGNORE INTO inscription_evenement
    (evenement_id, prenom, nom, email, telephone, besoin_accessibilite, date_inscription)
SELECT e.id, 'Nour',  'Ziadi',    'nour.ziadi@test.tn',     '+216 20 400 500', NULL,                  '2026-07-10 08:30:00'
FROM evenement e WHERE e.titre = 'Stage Natation Adaptée' LIMIT 1;

-- ════════════════════════════════════════════════════════════════════
-- Avis de test
-- ════════════════════════════════════════════════════════════════════

-- Événements id 8 et 9 (passés dans le jeu de données original)
INSERT IGNORE INTO avis (evenement_id, utilisateur_id, note, commentaire, statut, created_at) VALUES
(8, 2, 5, 'Superbe séance de cinéma audio-décrite ! L''ambiance était excellente et l''accessibilité parfaite. Je recommande vivement cet événement.', 'visible', '2026-11-22 10:30:00'),
(8, 3, 4, 'Très bien organisé. Le système audio-description fonctionnait parfaitement. Petit bémol : le parking était un peu loin de l''entrée.', 'visible', '2026-11-23 14:15:00'),
(9, 2, 3, 'Atelier intéressant mais trop court. Les formateurs étaient compétents, mais on aurait aimé plus de temps pour pratiquer.', 'visible', '2026-11-01 09:45:00');

-- Avis sur les nouveaux événements (via sous-requête)
INSERT IGNORE INTO avis (evenement_id, utilisateur_id, note, commentaire, statut, created_at)
SELECT e.id, 2, 5,
  'Atelier très enrichissant ! J''ai découvert des outils que je ne connaissais pas. Animateurs patients et pédagogues.',
  'visible', '2026-11-12 11:00:00'
FROM evenement e WHERE e.titre = 'Atelier Accessibilité Numérique' LIMIT 1;

INSERT IGNORE INTO avis (evenement_id, utilisateur_id, note, commentaire, statut, created_at)
SELECT e.id, 3, 4,
  'Journée très instructive. Parcourir la ville en fauteuil roulant ouvre vraiment les yeux sur les obstacles du quotidien.',
  'visible', '2026-10-07 16:20:00'
FROM evenement e WHERE e.titre = 'Journée PMR en Ville' LIMIT 1;

INSERT IGNORE INTO avis (evenement_id, utilisateur_id, note, commentaire, statut, created_at)
SELECT e.id, 2, 4,
  'Conférence très bien animée avec des témoignages touchants. Les ateliers pratiques étaient concrets et utiles.',
  'visible', '2026-09-16 10:00:00'
FROM evenement e WHERE e.titre = 'Conférence Handicap et Emploi' LIMIT 1;

INSERT IGNORE INTO avis (evenement_id, utilisateur_id, note, commentaire, statut, created_at)
SELECT e.id, 3, 5,
  'Stage exceptionnel ! Les moniteurs étaient très attentionnés et les équipements de qualité. Je reviendrai sans hésiter.',
  'visible', '2026-08-22 14:00:00'
FROM evenement e WHERE e.titre = 'Stage Natation Adaptée' LIMIT 1;

-- Un avis masqué pour tester la modération
INSERT IGNORE INTO avis (evenement_id, utilisateur_id, note, commentaire, statut, created_at)
SELECT e.id, 3, 1,
  'Je suis déçu par cet atelier. Les équipements promis n''étaient pas disponibles et l''organisation laissait à désirer.',
  'masque', '2026-11-03 08:00:00'
FROM evenement e WHERE e.titre = 'Atelier CV & Entretien Adapté' LIMIT 1;
