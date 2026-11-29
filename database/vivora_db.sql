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

INSERT INTO utilisateur (id, nom, prenom, email, mot_de_passe, telephone, role, statut, date_inscription, email_verifie) VALUES
(1, 'Vivora', 'Admin', 'admin@vivora.tn', '$2y$10$ZvGRbDH504zs4fj.mCfk7.lq4qpzmNbG5o5ZfciQRJf9R2qqmDfNe', '71000000', 'admin', 'actif', '2026-09-01 09:00:00', 1),
(2, 'Ben Ali', 'Sami', 'sami.benali@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '22123456', 'utilisateur', 'actif', '2026-09-15 10:30:00', 1),
(3, 'Trabelsi', 'Amira', 'amira.trabelsi@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '55234567', 'utilisateur', 'actif', '2026-10-02 14:00:00', 1),
(4, 'Gharbi', 'Youssef', 'youssef.gharbi@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '98345678', 'utilisateur', 'bloque', '2026-10-10 16:45:00', 1),
(5, 'Mansouri', 'Nour', 'nour.mansouri@vivora.tn', '$2y$10$9tyVviWMwH2oEoUia.BMCeMDIWbxf5C9Fl5ReP/GUlpSGnMihMrjK', '29456789', 'utilisateur', 'actif', '2026-11-05 11:15:00', 1);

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
