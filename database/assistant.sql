-- Table de logs pour l'assistant IA Vivora
-- À exécuter une fois après avoir importé vivora_db.sql

USE vivora_db;

CREATE TABLE IF NOT EXISTS assistant_log (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id  INT DEFAULT NULL,
    question        VARCHAR(1000) NOT NULL,
    reponse         TEXT NOT NULL,
    date_message    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assistant_utilisateur
        FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
