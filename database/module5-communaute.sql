USE vivora_db;

CREATE TABLE IF NOT EXISTS article (
    id INT AUTO_INCREMENT PRIMARY KEY,
    auteur_id INT NULL,
    titre VARCHAR(150) NOT NULL,
    contenu TEXT NOT NULL,
    date_publication DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME NULL,
    CONSTRAINT fk_article_auteur FOREIGN KEY (auteur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commentaire (
    id INT AUTO_INCREMENT PRIMARY KEY,
    article_id INT NOT NULL,
    utilisateur_id INT NULL,
    contenu TEXT NOT NULL,
    date_commentaire DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    signale TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('visible','masque') NOT NULL DEFAULT 'visible',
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

