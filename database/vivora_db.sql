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
