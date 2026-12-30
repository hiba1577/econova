-- ============================================================
-- VIVORA - Base de données complète (tous les modules)
-- Import unique dans phpMyAdmin : onglet Importer > ce fichier.
-- Contenu, dans l'ordre : Module 1 (utilisateurs, profils), Module 3 (partenaires, dons),
-- Module 5 (communauté), FaceID, Module 2 (activités), Module 4 (lieux et événements).
-- ATTENTION : recrée la base vivora_db (les données existantes sont effacées).
-- ============================================================
SET NAMES utf8mb4;

-- ───────────── vivora_db.sql ─────────────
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

CREATE TABLE profil_accessibilite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    besoin_visuel TINYINT(1) NOT NULL DEFAULT 0,
    besoin_moteur TINYINT(1) NOT NULL DEFAULT 0,
    besoin_auditif TINYINT(1) NOT NULL DEFAULT 0,
    taille_texte ENUM('normal','grand','tres-grand') NOT NULL DEFAULT 'normal',
    contraste_fort TINYINT(1) NOT NULL DEFAULT 0,
    lecture_facile TINYINT(1) NOT NULL DEFAULT 0,
    police_dyslexie TINYINT(1) NOT NULL DEFAULT 0,
    surligner_liens TINYINT(1) NOT NULL DEFAULT 0,
    grand_curseur TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_profil_utilisateur FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE partenaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    type ENUM('association','clinique','pharmacie','sponsor') NOT NULL,
    email VARCHAR(150) NOT NULL,
    telephone VARCHAR(8) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    description TEXT,
    logo VARCHAR(255) DEFAULT NULL,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    date_debut DATE NOT NULL,
    rampe_acces TINYINT(1) NOT NULL DEFAULT 0,
    ascenseur TINYINT(1) NOT NULL DEFAULT 0,
    parking_handicap TINYINT(1) NOT NULL DEFAULT 0,
    toilettes_adaptees TINYINT(1) NOT NULL DEFAULT 0,
    langue_des_signes TINYINT(1) NOT NULL DEFAULT 0,
    niveau_sponsor ENUM('aucun','bronze','argent','or') NOT NULL DEFAULT 'aucun'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE publicite (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partenaire_id INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    lien VARCHAR(255) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    statut ENUM('active','inactive') NOT NULL DEFAULT 'active',
    vues INT NOT NULL DEFAULT 0,
    clics INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_publicite_partenaire FOREIGN KEY (partenaire_id) REFERENCES partenaire(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE campagne (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partenaire_id INT NOT NULL,
    titre VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    objectif_montant DECIMAL(10,2) NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    statut ENUM('active','inactive') NOT NULL DEFAULT 'active',
    urgence TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_campagne_partenaire FOREIGN KEY (partenaire_id) REFERENCES partenaire(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE don (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT DEFAULT NULL,
    partenaire_id INT NOT NULL,
    campagne_id INT DEFAULT NULL,
    type_don ENUM('financier','physique') NOT NULL DEFAULT 'financier',
    montant DECIMAL(10,2) DEFAULT NULL,
    date_don DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    moyen_paiement ENUM('carte','virement','especes') DEFAULT NULL,
    message TEXT,
    statut ENUM('en_attente','valide','refuse','recu') NOT NULL DEFAULT 'en_attente',
    CONSTRAINT fk_don_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL,
    CONSTRAINT fk_don_partenaire FOREIGN KEY (partenaire_id) REFERENCES partenaire(id) ON DELETE CASCADE,
    CONSTRAINT fk_don_campagne FOREIGN KEY (campagne_id) REFERENCES campagne(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE don_physique (
    id INT AUTO_INCREMENT PRIMARY KEY,
    don_id INT NOT NULL UNIQUE,
    categorie ENUM('sang','equipement','medicament','service','autre') NOT NULL,
    groupe_sanguin ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') DEFAULT NULL,
    date_disponibilite DATE DEFAULT NULL,
    type_equipement ENUM('fauteuil_roulant','bequilles','deambulateur','lit_medicalise','appareil_auditif','lunettes','autre') DEFAULT NULL,
    etat ENUM('neuf','bon','usage') DEFAULT NULL,
    quantite INT DEFAULT NULL,
    nom_medicament VARCHAR(100) DEFAULT NULL,
    date_expiration DATE DEFAULT NULL,
    emballage_ferme TINYINT(1) DEFAULT NULL,
    domaine_service ENUM('medecin','infirmier','kinesitherapeute','psychologue','aide_domicile','accompagnement','transport','autre') DEFAULT NULL,
    disponibilites VARCHAR(100) DEFAULT NULL,
    heures_par_mois INT DEFAULT NULL,
    mode_remise ENUM('depot','recuperation') DEFAULT NULL,
    adresse_recuperation VARCHAR(200) DEFAULT NULL,
    description TEXT,
    autre_article TEXT,
    CONSTRAINT fk_don_physique_don FOREIGN KEY (don_id) REFERENCES don(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE notification (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lien VARCHAR(255) NULL,
    CONSTRAINT fk_notification_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE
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

INSERT INTO profil_accessibilite (user_id, besoin_visuel, besoin_moteur, besoin_auditif, taille_texte, contraste_fort, lecture_facile) VALUES
(1, 0, 0, 0, 'normal', 0, 0),
(2, 1, 0, 0, 'grand', 1, 0),
(3, 0, 1, 0, 'normal', 0, 0),
(4, 0, 0, 1, 'normal', 0, 1),
(5, 1, 0, 1, 'tres-grand', 0, 1);

INSERT INTO partenaire (id, nom, type, email, telephone, adresse, description, logo, statut, date_debut, rampe_acces, ascenseur, parking_handicap, toilettes_adaptees, langue_des_signes, niveau_sponsor) VALUES
(1, 'Association Pas à Pas', 'association', 'contact@pasapas.tn', '71111222', '12 rue de la Liberté, Tunis', 'Association qui accompagne les personnes à mobilité réduite dans leurs activités sportives.', NULL, 'actif', '2026-09-01', 1, 1, 1, 1, 0, 'argent'),
(2, 'Clinique Horizon Santé', 'clinique', 'accueil@horizon-sante.tn', '71333444', 'Avenue Habib Bourguiba, Ariana', 'Clinique avec des cabinets accessibles et un accueil en langue des signes.', NULL, 'actif', '2026-09-10', 1, 1, 1, 1, 1, 'or'),
(3, 'Pharmacie du Lac Vert', 'pharmacie', 'pharmacie@lacvert.tn', '71555666', '5 rue du Lac, Les Berges du Lac', 'Pharmacie de garde avec livraison à domicile pour les personnes âgées.', NULL, 'actif', '2026-10-01', 1, 0, 0, 0, 0, 'bronze'),
(4, 'BienEtre Sport', 'sponsor', 'sponsor@bienetresport.tn', '71777888', 'Zone industrielle, La Marsa', 'Marque de matériel de sport adapté, sponsor des événements Vivora.', NULL, 'inactif', '2026-10-15', 1, 1, 0, 1, 0, 'argent'),
(5, 'OrthoPlus Tunisie', 'sponsor', 'contact@orthoplus.tn', '71999000', '18 avenue de la République, Sfax', 'Fabricant de fauteuils roulants et d''aides techniques, sponsor Or de Vivora.', NULL, 'actif', '2026-09-20', 1, 1, 1, 0, 0, 'or');

INSERT INTO publicite (partenaire_id, titre, description, image, lien, date_debut, date_fin, statut, vues, clics) VALUES
(1, 'Marche solidaire du dimanche', 'Une marche adaptée de 3 km ouverte à tous, avec accompagnateurs.', 'pub1.jpg', 'https://www.example.com/marche', DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', 420, 37),
(2, 'Bilan de santé à prix réduit', 'Un bilan complet dans un cabinet accessible, sur rendez-vous.', 'pub2.jpg', 'https://www.example.com/bilan', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 60 DAY), 'active', 610, 58),
(3, 'Livraison gratuite de médicaments', 'Livraison gratuite pour les personnes de plus de 65 ans.', 'pub3.jpg', 'https://www.example.com/livraison', DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'active', 350, 12),
(4, 'Nouveau fauteuil de sport', 'Découvrez le fauteuil de sport léger de BienEtre Sport.', 'pub4.jpg', 'https://www.example.com/fauteuil', DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'inactive', 900, 45),
(5, 'Fauteuil électrique à l''essai', 'Essayez gratuitement pendant une semaine un fauteuil électrique OrthoPlus.', 'pub5.jpg', 'https://www.example.com/essai-fauteuil', DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 45 DAY), 'active', 280, 31);

INSERT INTO campagne (id, partenaire_id, titre, description, objectif_montant, date_debut, date_fin, statut, urgence) VALUES
(1, 2, 'Sang O− recherché à la Clinique Horizon', 'Les réserves de sang O− de la Clinique Horizon Santé sont presque vides. Venez donner votre sang ou financez la collecte : poches, analyses et transport des donneurs.', 2000.00, DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 8 DAY), 'active', 1),
(2, 1, 'Des fauteuils de sport pour l''équipe de handibasket', 'L''Association Pas à Pas veut acheter trois fauteuils de sport pour que les jeunes de son équipe de handibasket puissent participer au championnat régional.', 1000.00, DATE_SUB(CURDATE(), INTERVAL 130 DAY), DATE_ADD(CURDATE(), INTERVAL 40 DAY), 'active', 0),
(3, 3, 'Médicaments pour les familles en difficulté', 'La Pharmacie du Lac Vert distribue chaque mois des médicaments de première nécessité aux familles qui n''ont pas les moyens de les acheter.', 150.00, DATE_SUB(CURDATE(), INTERVAL 100 DAY), DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'active', 0);

INSERT INTO don (id, utilisateur_id, partenaire_id, campagne_id, type_don, montant, date_don, moyen_paiement, message, statut) VALUES
(1, 2, 1, NULL, 'financier', 50.00, DATE_SUB(NOW(), INTERVAL 150 DAY), 'carte', 'Bon courage pour la marche !', 'valide'),
(2, 3, 1, NULL, 'financier', 20.00, DATE_SUB(NOW(), INTERVAL 140 DAY), 'especes', NULL, 'valide'),
(3, 2, 2, NULL, 'financier', 100.00, DATE_SUB(NOW(), INTERVAL 9 DAY), 'virement', 'Pour le matériel accessible.', 'en_attente'),
(4, 5, 3, NULL, 'financier', 30.00, DATE_SUB(NOW(), INTERVAL 60 DAY), 'carte', 'Merci pour la livraison.', 'valide'),
(5, 3, 2, NULL, 'financier', 15.00, DATE_SUB(NOW(), INTERVAL 45 DAY), 'carte', NULL, 'refuse'),
(6, 5, 1, NULL, 'financier', 75.00, DATE_SUB(NOW(), INTERVAL 3 DAY), 'virement', 'Continuez comme ça.', 'en_attente'),
(7, 2, 2, NULL, 'physique', NULL, DATE_SUB(NOW(), INTERVAL 40 DAY), NULL, NULL, 'recu'),
(8, 5, 2, NULL, 'physique', NULL, DATE_SUB(NOW(), INTERVAL 125 DAY), NULL, NULL, 'recu'),
(9, 3, 1, NULL, 'physique', NULL, DATE_SUB(NOW(), INTERVAL 80 DAY), NULL, NULL, 'valide'),
(10, 2, 1, NULL, 'physique', NULL, DATE_SUB(NOW(), INTERVAL 6 DAY), NULL, NULL, 'en_attente'),
(11, 5, 3, NULL, 'physique', NULL, DATE_SUB(NOW(), INTERVAL 55 DAY), NULL, NULL, 'recu'),
(12, 3, 2, NULL, 'physique', NULL, DATE_SUB(NOW(), INTERVAL 50 DAY), NULL, NULL, 'valide'),
(13, 2, 1, NULL, 'physique', NULL, DATE_SUB(NOW(), INTERVAL 5 DAY), NULL, NULL, 'en_attente'),
(14, 2, 2, NULL, 'financier', 120.00, DATE_SUB(NOW(), INTERVAL 170 DAY), 'carte', NULL, 'valide'),
(15, 2, 1, 2, 'financier', 80.00, DATE_SUB(NOW(), INTERVAL 120 DAY), 'virement', 'Allez l''équipe !', 'valide'),
(16, 2, 3, 3, 'financier', 40.00, DATE_SUB(NOW(), INTERVAL 95 DAY), 'carte', NULL, 'valide'),
(17, 2, 5, NULL, 'financier', 60.00, DATE_SUB(NOW(), INTERVAL 70 DAY), 'carte', NULL, 'valide'),
(18, 2, 2, 1, 'financier', 100.00, DATE_SUB(NOW(), INTERVAL 4 DAY), 'virement', 'Pour la collecte de sang.', 'valide'),
(19, 3, 2, NULL, 'financier', 200.00, DATE_SUB(NOW(), INTERVAL 35 DAY), 'carte', NULL, 'valide'),
(20, 3, 1, 2, 'financier', 100.00, DATE_SUB(NOW(), INTERVAL 25 DAY), 'carte', NULL, 'valide'),
(21, 5, 3, 3, 'financier', 50.00, DATE_SUB(NOW(), INTERVAL 15 DAY), 'especes', NULL, 'valide'),
(22, 5, 1, 2, 'financier', 250.00, DATE_SUB(NOW(), INTERVAL 10 DAY), 'virement', 'Bonne chance pour le championnat.', 'valide'),
(23, 3, 2, 1, 'financier', 300.00, DATE_SUB(NOW(), INTERVAL 2 DAY), 'virement', NULL, 'valide'),
(24, 5, 2, 1, 'financier', 80.00, DATE_SUB(NOW(), INTERVAL 1 DAY), 'carte', 'Courage à l''équipe de la clinique.', 'en_attente');

INSERT INTO don_physique (don_id, categorie, groupe_sanguin, date_disponibilite, type_equipement, etat, quantite, nom_medicament, date_expiration, emballage_ferme, domaine_service, disponibilites, heures_par_mois, mode_remise, adresse_recuperation, description, autre_article) VALUES
(7, 'sang', 'O+', DATE_SUB(CURDATE(), INTERVAL 38 DAY), NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(8, 'sang', 'A-', DATE_SUB(CURDATE(), INTERVAL 123 DAY), NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(9, 'equipement', NULL, NULL, 'fauteuil_roulant', 'bon', 1, NULL, NULL, NULL, NULL, NULL, NULL, 'recuperation', '8 rue des Roses, Ariana', NULL, 'Un coussin anti-escarres avec le fauteuil.'),
(10, 'equipement', NULL, NULL, 'bequilles', 'neuf', 2, NULL, NULL, NULL, NULL, NULL, NULL, 'depot', NULL, NULL, NULL),
(11, 'medicament', NULL, NULL, NULL, NULL, 3, 'Doliprane 1000 mg', DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 1, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(12, 'service', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'infirmier', 'lundi,mercredi,samedi', 10, NULL, NULL, 'Infirmière diplômée, 5 ans en soins à domicile.', NULL),
(13, 'autre', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Un lot de livres en braille et de jeux de société adaptés.', 'Une loupe électronique de lecture.');

INSERT INTO notification (utilisateur_id, message, lu, date_creation) VALUES
(2, CONCAT('Votre don « 60,00 DT » du ', DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 70 DAY), '%d/%m/%Y'), ' à OrthoPlus Tunisie a été validé. Merci pour votre générosité !'), 1, DATE_SUB(NOW(), INTERVAL 68 DAY)),
(2, CONCAT('Votre don « Sang O+ » du ', DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 40 DAY), '%d/%m/%Y'), ' à Clinique Horizon Santé a été reçu par le partenaire. Merci pour votre générosité !'), 1, DATE_SUB(NOW(), INTERVAL 38 DAY)),
(2, CONCAT('Votre don « 100,00 DT » du ', DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 4 DAY), '%d/%m/%Y'), ' à Clinique Horizon Santé a été validé. Merci pour votre générosité !'), 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, CONCAT('Votre don « 15,00 DT » du ', DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 45 DAY), '%d/%m/%Y'), ' à Clinique Horizon Santé a été refusé.'), 1, DATE_SUB(NOW(), INTERVAL 44 DAY)),
(3, CONCAT('Votre don « 300,00 DT » du ', DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 2 DAY), '%d/%m/%Y'), ' à Clinique Horizon Santé a été validé. Merci pour votre générosité !'), 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, CONCAT('Votre don « Doliprane 1000 mg × 3 boîtes » du ', DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 55 DAY), '%d/%m/%Y'), ' à Pharmacie du Lac Vert a été reçu par le partenaire. Merci pour votre générosité !'), 1, DATE_SUB(NOW(), INTERVAL 52 DAY)),
(5, CONCAT('Votre don « 250,00 DT » du ', DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 10 DAY), '%d/%m/%Y'), ' à Association Pas à Pas a été validé. Merci pour votre générosité !'), 0, DATE_SUB(NOW(), INTERVAL 9 DAY));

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

USE vivora_db;

-- ───────────── module5-communaute.sql ─────────────
USE vivora_db;

CREATE TABLE IF NOT EXISTS article (
    id INT AUTO_INCREMENT PRIMARY KEY,
    auteur_id INT NULL,
    titre VARCHAR(150) NOT NULL,
    contenu TEXT NOT NULL,
    date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME NULL,
    statut ENUM('visible','brouillon','en_attente','masque','programme') NOT NULL DEFAULT 'visible',
    date_programmee DATETIME NULL,
    categorie VARCHAR(50) NOT NULL DEFAULT 'General',
    score_spam SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    motif_detection VARCHAR(255) NULL,
    CONSTRAINT fk_article_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commentaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    utilisateur_id INT NULL,
    contenu TEXT NOT NULL,
    date_commentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    signale TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('visible','en_attente','masque') NOT NULL DEFAULT 'visible',
    score_spam SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    motif_detection VARCHAR(255) NULL,
    CONSTRAINT fk_commentaire_article FOREIGN KEY (article_id) REFERENCES article(id) ON DELETE CASCADE,
    CONSTRAINT fk_commentaire_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO article (id, auteur_id, titre, contenu) VALUES
(1, 2, 'Bien-être au quotidien : reprendre le mouvement', 'Bouger régulièrement, même doucement, aide à préserver la mobilité et la confiance. Commencez par des séances courtes adaptées à votre forme, puis augmentez progressivement avec l’accord de votre professionnel de santé.'),
(2, 3, 'L’accès aux soins pour toutes et tous', 'L’accès aux soins doit être simple, inclusif et accompagné. Cette rubrique présente les démarches utiles, les structures accessibles et les questions à poser à votre établissement de santé.'),
(3, 2, 'Préparer une marche adaptée en famille', 'Une marche adaptée peut devenir un moment convivial. Vérifiez le parcours, les zones de repos, l’orientation, les sanitaires accessibles et les besoins spécifiques de chacun avant le départ.'),
(4, 1, 'Alimentation équilibrée : les bons réflexes', 'Une alimentation équilibrée repose sur la variété, la quantité adaptée et les habitudes simples. Hydratation, légumineuses, fruits, légumes et repas réguliers peuvent soutenir durablement le bien-être.'),
(5, 5, 'L’accompagnement psychologique sans tabou', 'Demander de l’aide est une démarche positive. Un professionnel peut écouter, accompagner et proposer des outils adaptés selon les besoins de chacun.')
ON DUPLICATE KEY UPDATE auteur_id = VALUES(auteur_id), titre = VALUES(titre), contenu = VALUES(contenu);

INSERT INTO commentaire (id, article_id, utilisateur_id, contenu, signale, statut) VALUES
(1, 1, 3, 'Merci pour ces conseils simples et réalistes.', 0, 'visible'),
(2, 1, 5, 'Des exercices adaptés seraient utiles dans un prochain article.', 0, 'visible'),
(3, 2, 2, 'Les informations sur l’accès en fauteuil sont particulièrement importantes.', 1, 'visible'),
(4, 2, 7, 'J’ai trouvé une clinique accessible grâce à cette page.', 0, 'visible'),
(5, 3, 1, 'N’oublions pas les points de repos et l’ombre en été.', 0, 'visible'),
(6, 3, 8, 'Je partagerai cette checklist avec mon association.', 1, 'visible'),
(7, 4, 9, 'Petit à petit, les changements sont plus faciles à tenir.', 0, 'visible'),
(8, 4, 10, 'Merci pour ce rappel sur l’hydratation.', 0, 'masque'),
(9, 5, 11, 'Cet article aide à déstigmatiser la démarche.', 0, 'visible'),
(10, 5, 12, 'Comment choisir le bon professionnel ?', 0, 'visible'),
(11, 2, 13, 'Une information claire aide chacun à préparer son rendez-vous médical.', 0, 'visible'),
(12, 4, 14, 'Serait-il possible de proposer des recettes accessibles et faciles à préparer ?', 0, 'visible')
ON DUPLICATE KEY UPDATE article_id = VALUES(article_id), utilisateur_id = VALUES(utilisateur_id), contenu = VALUES(contenu), signale = VALUES(signale), statut = VALUES(statut);

-- ============================================================
-- Module 5 : fonctionnalités avancées (réactions, signalements, hashtags, modération)
-- ============================================================
CREATE TABLE IF NOT EXISTS reaction_article (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    type_reaction ENUM('jaime','jadore','interessant','soutien') NOT NULL,
    date_reaction DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_reaction_article UNIQUE (article_id, utilisateur_id),
    CONSTRAINT fk_reaction_article_article FOREIGN KEY (article_id) REFERENCES article(id) ON DELETE CASCADE,
    CONSTRAINT fk_reaction_article_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    INDEX idx_reaction_article_type (type_reaction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reaction_commentaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commentaire_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    type_reaction ENUM('jaime','jadore','bravo','utile') NOT NULL,
    date_reaction DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_reaction_commentaire UNIQUE (commentaire_id, utilisateur_id),
    CONSTRAINT fk_reaction_commentaire_commentaire FOREIGN KEY (commentaire_id) REFERENCES commentaire(id) ON DELETE CASCADE,
    CONSTRAINT fk_reaction_commentaire_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    INDEX idx_reaction_commentaire_type (type_reaction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS signalement_article (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    motif VARCHAR(255) NOT NULL,
    date_signalement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('nouveau','traite','ignore') NOT NULL DEFAULT 'nouveau',
    CONSTRAINT uq_signalement_article UNIQUE (article_id, utilisateur_id),
    CONSTRAINT fk_signalement_article_article FOREIGN KEY (article_id) REFERENCES article(id) ON DELETE CASCADE,
    CONSTRAINT fk_signalement_article_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE CASCADE,
    INDEX idx_signalement_article_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hashtag (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    nom_normalise VARCHAR(80) NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_hashtag_normalise UNIQUE (nom_normalise)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS article_hashtag (
    article_id INT NOT NULL,
    hashtag_id INT NOT NULL,
    PRIMARY KEY (article_id, hashtag_id),
    CONSTRAINT fk_article_hashtag_article FOREIGN KEY (article_id) REFERENCES article(id) ON DELETE CASCADE,
    CONSTRAINT fk_article_hashtag_hashtag FOREIGN KEY (hashtag_id) REFERENCES hashtag(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mots_interdits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mot VARCHAR(100) NOT NULL,
    points SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_mot_interdit UNIQUE (mot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS historique_moderation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cible_type ENUM('article','commentaire') NOT NULL,
    cible_id INT NOT NULL,
    ancien_statut VARCHAR(20) NULL,
    nouveau_statut VARCHAR(20) NOT NULL,
    admin_id INT NULL,
    motif VARCHAR(255) NULL,
    date_action DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_historique_moderation_admin FOREIGN KEY (admin_id) REFERENCES utilisateur(id) ON DELETE SET NULL,
    INDEX idx_historique_moderation_cible (cible_type, cible_id),
    INDEX idx_historique_moderation_date (date_action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO mots_interdits (mot, points) VALUES
('arnaque',30),('spam',30),('insulte',30);

USE vivora_db;

-- ───────────── faceid.sql ─────────────
ALTER TABLE utilisateur
    ADD COLUMN face_token VARCHAR(64) DEFAULT NULL,
    ADD COLUMN face_actif TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN face_date_enregistrement DATETIME DEFAULT NULL;

USE vivora_db;

-- ───────────── faceid-local.sql ─────────────
ALTER TABLE utilisateur
    ADD COLUMN face_descripteurs TEXT DEFAULT NULL;

USE vivora_db;

-- ───────────── module2_activites.sql ─────────────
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

USE vivora_db;

-- ───────────── module4-lieux-evenements.sql ─────────────
-- ════════════════════════════════════════════════════════════════════
-- Vivora - Module 4 : Lieux et événements
-- À importer APRES vivora_db.sql (même base : vivora_db)
-- Tables : lieu (1) --- (n) evenement (1) --- (n) inscription_evenement
-- ════════════════════════════════════════════════════════════════════
SET NAMES utf8mb4;
USE vivora_db;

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

-- ───────────── module3-rendez-vous.sql ─────────────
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

-- Avis des utilisateurs sur les partenaires
CREATE TABLE IF NOT EXISTS avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    partenaire_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    note TINYINT NOT NULL,
    commentaire VARCHAR(1000) DEFAULT '',
    date_avis DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    signale TINYINT NOT NULL DEFAULT 0,
    statut VARCHAR(20) NOT NULL DEFAULT 'visible',
    CONSTRAINT fk_avis_partenaire FOREIGN KEY (partenaire_id) REFERENCES partenaire (id) ON DELETE CASCADE,
    CONSTRAINT fk_avis_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE CASCADE,
    CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
    UNIQUE KEY uniq_avis_partenaire_utilisateur (partenaire_id, utilisateur_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
