USE vivora_db;

CREATE TABLE IF NOT EXISTS professionnel (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    specialite VARCHAR(60) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telephone VARCHAR(8) NOT NULL,
    ville VARCHAR(60) NOT NULL,
    adresse VARCHAR(150) NOT NULL,
    tarif DECIMAL(6,2) NOT NULL DEFAULT 0,
    cabinet_accessible TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pro_specialite (specialite),
    INDEX idx_pro_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rendez_vous (
    id INT AUTO_INCREMENT PRIMARY KEY,
    professionnel_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    date_rdv DATETIME NOT NULL,
    motif VARCHAR(255) NOT NULL,
    statut ENUM('en_attente','confirme','refuse','annule','expire') NOT NULL DEFAULT 'en_attente',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rdv_pro FOREIGN KEY (professionnel_id) REFERENCES professionnel(id) ON DELETE RESTRICT,
    CONSTRAINT fk_rdv_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    INDEX idx_rdv_date (date_rdv),
    INDEX idx_rdv_pro_date (professionnel_id, date_rdv),
    INDEX idx_rdv_user_date (utilisateur_id, date_rdv)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
