-- ============================================================
-- Vivora - Module 2 : Activités adaptées (Zeineb Chebbi)
-- À importer APRES database/vivora_db.sql (même base : vivora_db)
-- 2 entités liées par une jointure : categorie_activite 1 --- n activite
-- Ce script ne touche à aucune table des autres modules.
-- ============================================================
SET NAMES utf8mb4;
USE vivora_db;

DROP TABLE IF EXISTS activite;
DROP TABLE IF EXISTS categorie_activite;

CREATE TABLE categorie_activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(60) NOT NULL UNIQUE,
    description VARCHAR(300) NOT NULL,
    icone VARCHAR(40) NOT NULL DEFAULT 'bi-activity'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE activite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    description VARCHAR(500) NOT NULL,
    jour ENUM('lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche') NOT NULL,
    heure TIME NOT NULL,
    duree_minutes INT NOT NULL DEFAULT 60,
    niveau ENUM('debutant','intermediaire','avance') NOT NULL DEFAULT 'debutant',
    adapte_visuel TINYINT(1) NOT NULL DEFAULT 0,
    adapte_auditif TINYINT(1) NOT NULL DEFAULT 0,
    adapte_moteur TINYINT(1) NOT NULL DEFAULT 0,
    adapte_cognitif TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('active','inactive') NOT NULL DEFAULT 'active',
    CONSTRAINT fk_activite_categorie FOREIGN KEY (categorie_id)
        REFERENCES categorie_activite(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categorie_activite (id, nom, description, icone) VALUES
(1, 'Bien-être corporel', 'Yoga, étirements et mouvements doux pour prendre soin du corps.', 'bi-person-arms-up'),
(2, 'Santé mentale', 'Méditation, respiration et gestion du stress.', 'bi-heart-pulse'),
(3, 'Sport adapté', 'Activités physiques adaptées aux capacités de chacun.', 'bi-bicycle'),
(4, 'Créativité et expression', 'Art, musique et ateliers pour s''exprimer librement.', 'bi-palette');

INSERT INTO activite (categorie_id, nom, description, jour, heure, duree_minutes, niveau, adapte_visuel, adapte_auditif, adapte_moteur, adapte_cognitif, statut) VALUES
(1, 'Yoga adapté sur chaise', 'Postures douces pratiquées assis ou debout avec appui, guidées pas à pas par une instructrice formée au handicap moteur.', 'lundi', '10:00:00', 60, 'debutant', 1, 1, 1, 1, 'active'),
(1, 'Étirements du matin', 'Séance courte d''étirements pour assouplir le corps en douceur, avec des consignes très claires.', 'jeudi', '08:30:00', 30, 'debutant', 1, 1, 1, 1, 'active'),
(2, 'Méditation guidée audio', 'Séance de pleine conscience entièrement guidée à la voix, sans support visuel, avec des consignes courtes et claires.', 'mardi', '18:00:00', 45, 'debutant', 1, 0, 1, 1, 'active'),
(2, 'Respiration et gestion du stress', 'Techniques de respiration et de relaxation simples, utiles au quotidien, expliquées avec des supports en lecture facile.', 'vendredi', '17:00:00', 45, 'debutant', 1, 1, 1, 1, 'active'),
(2, 'Groupe de parole bienveillant', 'Échanges en petit groupe animés par une psychologue, dans un cadre calme et sécurisant.', 'mercredi', '16:00:00', 90, 'intermediaire', 1, 0, 1, 1, 'active'),
(3, 'Gymnastique douce seniors', 'Exercices d''équilibre, de souplesse et de renforcement musculaire à un rythme confortable, en petit groupe.', 'mercredi', '09:30:00', 60, 'debutant', 0, 1, 1, 1, 'active'),
(3, 'Marche accompagnée en groupe', 'Balade sur un parcours plat et sécurisé, avec un accompagnateur par participant pour les personnes malvoyantes.', 'samedi', '08:30:00', 90, 'intermediaire', 1, 1, 0, 1, 'active'),
(3, 'Natation adaptée', 'Séances en bassin chauffé avec maîtres-nageurs formés, accès par rampe et mise à l''eau assistée.', 'dimanche', '10:00:00', 60, 'intermediaire', 1, 1, 1, 0, 'active'),
(4, 'Atelier d''art-thérapie en langue des signes', 'Dessin, peinture et modelage pour s''exprimer librement, animé en langue des signes avec un interprète présent.', 'jeudi', '15:00:00', 120, 'debutant', 1, 1, 0, 1, 'active'),
(4, 'Chorale inclusive', 'Chant collectif avec partitions en gros caractères et en braille, et traduction en langue des signes.', 'samedi', '15:00:00', 90, 'avance', 1, 1, 0, 1, 'inactive');
