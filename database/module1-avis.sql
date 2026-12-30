-- Avis des utilisateurs sur les partenaires ET les événements
-- À exécuter après les tables `partenaire`, `utilisateur` et `evenement` (voir vivora_db.sql).

USE vivora_db;

-- Table avis (partenaires + événements)
CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partenaire_id INT DEFAULT NULL,
    evenement_id INT UNSIGNED DEFAULT NULL,
    utilisateur_id INT NOT NULL,
    note TINYINT NOT NULL,
    commentaire VARCHAR(1000) DEFAULT '',
    date_avis DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    signale TINYINT NOT NULL DEFAULT 0,
    statut VARCHAR(20) NOT NULL DEFAULT 'visible',
    CONSTRAINT fk_avis_partenaire FOREIGN KEY (partenaire_id) REFERENCES partenaire (id) ON DELETE CASCADE,
    CONSTRAINT fk_avis_evenement FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE,
    CONSTRAINT fk_avis_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE,
    CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
    CONSTRAINT chk_avis_cible CHECK (
        (partenaire_id IS NOT NULL AND evenement_id IS NULL) OR
        (partenaire_id IS NULL AND evenement_id IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Si la table avis existe déjà sans la colonne evenement_id, l'ajouter :
ALTER TABLE avis ADD COLUMN IF NOT EXISTS evenement_id INT UNSIGNED DEFAULT NULL AFTER partenaire_id;
ALTER TABLE avis ADD CONSTRAINT IF NOT EXISTS fk_avis_evenement FOREIGN KEY (evenement_id) REFERENCES evenement (id) ON DELETE CASCADE;
-- Rendre partenaire_id nullable si nécessaire (ne fait rien s'il l'est déjà) :
ALTER TABLE avis MODIFY COLUMN partenaire_id INT DEFAULT NULL;
