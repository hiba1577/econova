DROP DATABASE IF EXISTS vivora_db;
CREATE DATABASE vivora_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vivora_db;

CREATE TABLE utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    telephone VARCHAR(8) NOT NULL,
    role ENUM('utilisateur','admin') NOT NULL DEFAULT 'utilisateur',
    statut ENUM('actif','bloque') NOT NULL DEFAULT 'actif',
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    email_verifie TINYINT(1) NOT NULL DEFAULT 0,
    photo VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reinitialisation_mdp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    utilise TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_reinitialisation_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE verification_email (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expire_le DATETIME NOT NULL,
    utilise TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_verification_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE tentative_connexion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    date_tentative DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reussie TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_tentative_email (email, date_tentative),
    INDEX idx_tentative_ip (ip, date_tentative)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE jeton_connexion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    selecteur CHAR(24) NOT NULL UNIQUE,
    validateur_hash CHAR(64) NOT NULL,
    expire_le DATETIME NOT NULL,
    CONSTRAINT fk_jeton_connexion_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE historique_connexion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    date_connexion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ip VARCHAR(45) NOT NULL,
    navigateur VARCHAR(100) NOT NULL,
    CONSTRAINT fk_historique_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE journal_admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT DEFAULT NULL,
    action VARCHAR(30) NOT NULL,
    cible_id INT DEFAULT NULL,
    details VARCHAR(255) NOT NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_journal_date (date_action),
    CONSTRAINT fk_journal_admin FOREIGN KEY (admin_id) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, telephone, role, statut, date_inscription, email_verifie) VALUES
(1, 'Vivora', 'Admin', 'admin@vivora.tn', '$2y$10$ZvGRbDH504zs4fj.mCfk7.lq4qpzmNbG5o5ZfciQRJf9R2qqmDfNe', '71000000', 'admin', 'actif', DATE_SUB(NOW(), INTERVAL 175 DAY), 1),
(2, 'Ben Ali', 'Sami', 'sami.benali@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '22123456', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 160 DAY), 1),
(3, 'Trabelsi', 'Amira', 'amira.trabelsi@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '55234567', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 130 DAY), 1),
(4, 'Gharbi', 'Youssef', 'youssef.gharbi@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '98345678', 'utilisateur', 'bloque', DATE_SUB(NOW(), INTERVAL 120 DAY), 1),
(5, 'Mansouri', 'Nour', 'nour.mansouri@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '29456789', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 95 DAY), 1),
(6, 'Jaziri', 'Karim', 'karim.jaziri@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '20111222', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 2 DAY), 0),
(7, 'Hammami', 'Leila', 'leila.hammami@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '23456123', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 150 DAY), 1),
(8, 'Bouazizi', 'Mehdi', 'mehdi.bouazizi@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '50998877', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 110 DAY), 1),
(9, 'Chaabane', 'Ines', 'ines.chaabane@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '97112233', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 85 DAY), 1),
(10, 'Dridi', 'Walid', 'walid.dridi@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '21334455', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 70 DAY), 1),
(11, 'Ferchichi', 'Salma', 'salma.ferchichi@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '52667788', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 60 DAY), 1),
(12, 'Khelifi', 'Anis', 'anis.khelifi@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '98221100', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 45 DAY), 1),
(13, 'Mejri', 'Rania', 'rania.mejri@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '24557799', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 30 DAY), 1),
(14, 'Saidi', 'Omar', 'omar.saidi@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '55880011', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 20 DAY), 1),
(15, 'Zouari', 'Yasmine', 'yasmine.zouari@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '29003344', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 12 DAY), 1),
(16, 'Belhaj', 'Fares', 'fares.belhaj@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '93445566', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 6 DAY), 0),
(17, 'Ayari', 'Hela', 'hela.ayari@exemple.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '26778899', 'utilisateur', 'actif', DATE_SUB(NOW(), INTERVAL 1 DAY), 1);

INSERT INTO historique_connexion (utilisateur_id, date_connexion, ip, navigateur) VALUES
(1, DATE_SUB(NOW(), INTERVAL 20 DAY), '197.14.52.10', 'Chrome sur Windows'),
(1, DATE_SUB(NOW(), INTERVAL 6 DAY), '197.14.52.10', 'Chrome sur Windows'),
(1, DATE_SUB(NOW(), INTERVAL 2 DAY), '197.14.52.10', 'Edge sur Windows'),
(1, DATE_SUB(NOW(), INTERVAL 3 HOUR), '41.226.11.80', 'Chrome sur Android'),
(2, DATE_SUB(NOW(), INTERVAL 30 DAY), '196.203.7.44', 'Firefox sur Windows'),
(2, DATE_SUB(NOW(), INTERVAL 18 DAY), '196.203.7.44', 'Firefox sur Windows'),
(2, DATE_SUB(NOW(), INTERVAL 9 DAY), '41.62.180.3', 'Chrome sur Android'),
(2, DATE_SUB(NOW(), INTERVAL 5 DAY), '196.203.7.44', 'Firefox sur Windows'),
(2, DATE_SUB(NOW(), INTERVAL 2 DAY), '102.157.9.21', 'Safari sur iPhone'),
(2, DATE_SUB(NOW(), INTERVAL 1 DAY), '196.203.7.44', 'Firefox sur Windows'),
(3, DATE_SUB(NOW(), INTERVAL 12 DAY), '197.0.33.150', 'Edge sur Windows'),
(3, DATE_SUB(NOW(), INTERVAL 4 DAY), '197.0.33.150', 'Edge sur Windows'),
(5, DATE_SUB(NOW(), INTERVAL 7 DAY), '41.230.88.12', 'Chrome sur Android'),
(5, DATE_SUB(NOW(), INTERVAL 1 DAY), '41.230.88.12', 'Chrome sur Mac');

INSERT INTO journal_admin (admin_id, action, cible_id, details, date_action) VALUES
(1, 'ajout', 7, 'Compte créé : Leila Hammami (leila.hammami@exemple.tn), rôle utilisateur', DATE_SUB(NOW(), INTERVAL 150 DAY)),
(1, 'modification', 3, 'Compte modifié : Amira Trabelsi (amira.trabelsi@vivora.tn)', DATE_SUB(NOW(), INTERVAL 90 DAY)),
(1, 'blocage', 4, 'Compte bloqué : Youssef Gharbi (youssef.gharbi@vivora.tn)', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(1, 'role', 9, 'Rendu administrateur : Ines Chaabane (ines.chaabane@exemple.tn)', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(1, 'role', 9, 'Rôle admin retiré : Ines Chaabane (ines.chaabane@exemple.tn)', DATE_SUB(NOW(), INTERVAL 24 DAY)),
(1, 'blocage', 10, 'Compte bloqué : Walid Dridi (walid.dridi@exemple.tn)', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(1, 'deblocage', 10, 'Compte réactivé : Walid Dridi (walid.dridi@exemple.tn)', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(1, 'suppression', NULL, 'Compte supprimé : Test Doublon (doublon@exemple.tn)', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(1, 'modification', 2, 'Compte modifié : Sami Ben Ali (sami.benali@vivora.tn)', DATE_SUB(NOW(), INTERVAL 3 DAY));
