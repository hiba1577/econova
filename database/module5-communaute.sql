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
