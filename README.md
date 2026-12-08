# Vivora - Module Utilisateur

Groupe Econova - 2A9 - Esprit 2026-2027
Thème : Santé et bien-être inclusif

Vivora (vie + vitalité) est une plateforme de santé et de bien-être accessible à tous.
Ce module est **commun à tout le groupe** : il gère les comptes, la connexion, les rôles,
les sessions et la sécurité. Chaque membre construit son propre module par-dessus.

Le projet est écrit en PHP 8 avec PDO et MySQL, en architecture MVC simple, sans framework.

- Front office : template **Medilab** (`views/FrontOffice/`)
- Back office : template **AdminLTE 4** (`views/BackOffice/`)

## Membres

| Membre | Partie |
|--------|--------|
| Hiba Sakka | Module utilisateur (ce dépôt), accessibilité, partenariats et dons |
| *à compléter* | *autres modules du groupe* |

## Fonctionnalités

### Front office

| Page | Rôle |
|------|------|
| `index.php` | Accueil |
| `inscription.php` | Création d'un compte (rôle toujours `utilisateur`), indicateur de force du mot de passe, puis envoi du lien d'activation |
| `verifier-email.php` | Lien d'activation reçu par e-mail (valable 24 h, une seule fois) |
| `renvoyer-verification.php` | Bouton « Renvoyer le lien » (POST + jeton) |
| `connexion.php` | Connexion : compte bloqué ou e-mail non vérifié refusé, protection contre la force brute (captcha après 3 échecs, blocage après 5), case « Se souvenir de moi ». L'admin va au Back office |
| `mot-de-passe-oublie.php` | Demande d'un lien de réinitialisation (message toujours identique) |
| `reinitialiser-mdp.php` | Nouveau mot de passe avec le lien reçu (valable 1 h, une seule fois) |
| `deconnexion.php` | Déconnexion (avec jeton) : supprime aussi le jeton « se souvenir de moi » de l'appareil |
| `mon-profil.php` | Onglet « Mon compte » : photo de profil, informations, mot de passe, suppression du compte. Onglet « Sécurité du compte » : 10 dernières connexions et « Déconnecter mes autres appareils » |

### Back office (rôle admin)

| Page | Rôle |
|------|------|
| `dashboard.php` | Nombre d'utilisateurs, comptes actifs, bloqués et non vérifiés, graphique des inscriptions par mois (6 mois) et de la répartition des comptes, derniers inscrits |
| `utilisateurs-liste.php` | Liste avec recherche en direct (AJAX), filtres (rôle, statut, e-mail non vérifié), tri, pagination de 10, actions groupées, export CSV |
| `utilisateurs-recherche.php` | Répond en JSON à la recherche en direct (lignes du tableau et pagination) |
| `utilisateurs-groupe.php` | Actions groupées : bloquer, débloquer ou supprimer plusieurs comptes (POST + CSRF) |
| `utilisateurs-export.php` | Export CSV avec les filtres appliqués (sans les mots de passe) |
| `journal.php` | Journal d'audit des actions des admins, filtre par action et par période |
| `utilisateur-ajout.php` | Ajouter un utilisateur (déjà vérifié) |
| `utilisateur-modifier.php` | Modifier un utilisateur (mot de passe facultatif) |
| `utilisateur-detail.php` | Fiche d'un utilisateur avec sa photo et son historique de connexion |
| `utilisateur-supprimer.php` | Supprimer (POST + CSRF) |
| `utilisateur-statut.php` | Bloquer / débloquer (POST + CSRF) |
| `utilisateur-role.php` | Rendre admin / retirer le rôle admin (POST + CSRF) |

Chaque action affiche un message de succès (vert) ou d'erreur (rouge). Chaque action d'un admin sur un compte
(ajout, modification, suppression, blocage, déblocage, rôle, export) est inscrite dans le journal d'audit.

## Sécurité du compte (fonctionnalités avancées)

| Fonctionnalité | Fonctionnement |
|----------------|----------------|
| Mot de passe oublié | Table `reinitialisation_mdp`. Le jeton est créé avec `bin2hex(random_bytes(32))` ; la base ne garde que `hash('sha256', $jeton)`. Valable 1 heure, une seule fois ; une nouvelle demande annule l'ancienne. Le message est toujours le même, que l'adresse ait un compte ou non. Le changement supprime aussi les jetons « se souvenir de moi ». |
| Vérification de l'e-mail | Colonne `email_verifie` et table `verification_email` (même système, 24 h). Tant que l'adresse n'est pas vérifiée, la connexion est refusée avec un bouton « Renvoyer le lien ». Les comptes de test et ceux créés par l'admin sont déjà vérifiés. |
| Force brute | Table `tentative_connexion`. Après 5 échecs en 15 minutes pour un même e-mail **ou** une même IP, la connexion est bloquée 15 minutes (« Trop de tentatives, réessayez dans X minutes »). Dès 3 échecs, une addition aléatoire (gardée en session, utilisable une seule fois) est demandée et vérifiée en PHP. |
| Se souvenir de moi | Table `jeton_connexion`, méthode sélecteur:validateur (seul le hash du validateur est en base). Cookie `HttpOnly`, `SameSite=Lax`, 30 jours. Si la session a expiré, `session.php` reconnecte l'utilisateur avec `session_regenerate_id` et remplace le jeton. La déconnexion supprime le jeton et le cookie ; changer son mot de passe supprime tous ses jetons. |
| Historique des connexions | Table `historique_connexion` : date, IP et navigateur simplifié (« Edge sur Windows », « Chrome sur Android »...). Visible dans Mon profil (10 dernières) et sur le détail admin. |
| Force du mot de passe | `assets/js/mot-de-passe.js` : barre de rouge à vert (faible, moyen, fort, très fort), règles cochées au fur et à mesure, bouton 👁 pour afficher ou masquer. |
| Photo de profil | Colonne `photo`, dossier `uploads/profils/` (un `.htaccess` y interdit l'exécution de scripts). PHP : type réel avec `finfo` (jpg, png, webp), `getimagesize`, 2 Mo max, nom généré, ancienne photo supprimée. JS : extension, taille et aperçu. Sans photo : avatar avec les initiales. |
| Gestion admin | Recherche en direct (fetch + JSON), pagination de 10, actions groupées (jamais son propre compte ni le dernier admin), export CSV, journal d'audit `journal_admin`. |

## Envoi des e-mails (PHPMailer) et mode démo

- PHPMailer 7.2.0 est copié dans `lib/PHPMailer` (Composer n'était pas disponible) et utilisé par `controllers/EmailController.php`.
- Les réglages SMTP sont dans `config-mail.php`, qui est dans `.gitignore` : les identifiants ne vont jamais sur GitHub.
  `config-mail.exemple.php` sert de modèle.
- **Mode démo** : tant que `config-mail.php` n'existe pas (ou que `'actif'` vaut `false`), aucun e-mail n'est envoyé
  et le lien (activation ou réinitialisation) s'affiche dans une alerte jaune « Mode démo ». Pratique pour tester et pour la démonstration.
  En mode démo, l'alerte n'apparaît que si le compte existe : à ne pas utiliser en production.
- Les liens des e-mails utilisent `url_site` de la configuration, jamais l'en-tête `Host` de la requête (sinon un attaquant
  pourrait faire envoyer un lien vers son propre site).

### Configurer Gmail pour envoyer de vrais e-mails

1. Sur le compte Google qui enverra les e-mails, activer la **validation en deux étapes**.
2. Ouvrir https://myaccount.google.com/apppasswords, créer un mot de passe d'application (nom : « Vivora ») et copier les 16 lettres.
3. Copier `config-mail.exemple.php` en `config-mail.php` et remplir : `'actif' => true`, `'utilisateur'` et `'expediteur'` = l'adresse Gmail,
   `'mot_de_passe'` = le mot de passe d'application (sans espaces). Garder `smtp.gmail.com`, le port `587` et `'tls'`.
4. Vérifier que l'extension `openssl` est activée dans `C:\xampp\php\php.ini` (c'est le cas par défaut dans XAMPP).
5. Tester « Mot de passe oublié » avec un compte dont l'adresse est réelle.

## Rôles et règles métier

- `utilisateur` : Front office et son profil.
- `admin` : en plus, le Back office.
- Un compte `bloque` ne peut plus se connecter. S'il est bloqué pendant qu'il est connecté, il est déconnecté à la page suivante.
- Si le rôle d'un compte change pendant qu'il est connecté, le changement s'applique à la page suivante.
- Un admin ne peut pas se supprimer, se bloquer ni changer son propre rôle.
- Il reste toujours au moins un admin actif : supprimer, bloquer ou rétrograder le dernier est refusé.

## Sécurité

- `session.php` est inclus en premier dans chaque page :
  - `use_strict_mode`, `cookie_httponly`, `cookie_samesite=Lax` avant `session_start()` ;
  - expiration après 30 minutes d'inactivité ;
  - `session_regenerate_id(true)` à la connexion et au changement de mot de passe ;
  - en-têtes `X-Frame-Options: DENY` et `X-Content-Type-Options: nosniff`.
- Mots de passe hachés avec `password_hash` et vérifiés avec `password_verify`.
- Requêtes préparées PDO partout. Le tri passe par une liste blanche. Les `id` sont convertis en entier.
- `htmlspecialchars` à chaque affichage (protection XSS).
- Un jeton CSRF dans tous les formulaires POST. Suppression, blocage et changement de rôle se font uniquement en POST.
- Jetons des e-mails et validateur « se souvenir de moi » : seulement leur hash SHA-256 en base, comparaison avec `hash_equals`.
- Pages avec un jeton dans l'adresse : en-tête `Referrer-Policy: no-referrer`.
- Recherche AJAX réservée à l'admin ; le HTML renvoyé passe par `htmlspecialchars` comme la page.
- Export CSV sans mots de passe ; les cellules qui commencent par `=`, `+`, `-` ou `@` sont neutralisées.
- Chart.js est chargé depuis cdnjs avec `integrity` (SRI).

### Fonctions de `session.php`

| Fonction | Rôle |
|----------|------|
| `estConnecte()` | `true` si un utilisateur est connecté |
| `estAdmin()` | `true` si l'utilisateur connecté est admin |
| `exigerConnexion()` | Redirige vers la connexion si personne n'est connecté, ou si le compte a été bloqué ou supprimé |
| `exigerAdmin()` | Exige le rôle admin, sinon erreur 403 (`views/erreur-403.php`) |
| `creerJeton()`, `verifierJeton($jeton)` | Créer et vérifier le jeton CSRF (avec `hash_equals`) |
| `champJeton()` | Affiche le champ caché du jeton dans un formulaire |
| `verifierFormulaire()` | Refuse la requête (403) si ce n'est pas un POST avec un jeton valide |
| `fermerSession()` | Vide et détruit la session |
| `ouvrirSession($utilisateur)` | Après une connexion réussie (formulaire ou cookie) : `session_regenerate_id`, remplit `$_SESSION['user']` et enregistre la connexion dans l'historique |

L'utilisateur connecté est dans `$_SESSION['user']` : `id`, `nom`, `prenom`, `email`, `role`, `photo`.

## Validation des saisies

- PHP : `UtilisateurController::validerUtilisateur()`. Les messages s'affichent en rouge sous chaque champ,
  un message général s'affiche en haut du formulaire, et les valeurs saisies sont gardées (sauf les mots de passe).
- JavaScript : `assets/js/validation.js` (Front et Back) vérifie les mêmes règles avant l'envoi.
  Tous les formulaires ont l'attribut `novalidate` : pas de validation HTML5.

| Champ | Règle |
|-------|-------|
| Nom, prénom | 2 à 50 lettres |
| E-mail | format valide et unique |
| Téléphone | 8 chiffres |
| Mot de passe | au moins 8 caractères, une majuscule et un chiffre, confirmation identique |
| Rôle, statut | valeurs autorisées seulement |
| Captcha | nombre entier, égal à l'addition affichée |
| Photo de profil | jpg, png ou webp (type réel vérifié), 2 Mo maximum |
| Actions groupées | action en liste blanche, au moins une case cochée |
| Journal (filtre) | dates valides, date de fin après la date de début |

## Installation avec XAMPP

1. Cloner le dépôt dans `C:\xampp\htdocs\vivora` :
   `git clone https://github.com/hiba1577/econova.git C:\xampp\htdocs\vivora` puis `git checkout module-utilisateur`.
2. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.
3. Ouvrir http://localhost/phpmyadmin, onglet **Importer**, choisir `database/vivora_db.sql` puis **Exécuter**.
   Attention : le script commence par `DROP DATABASE vivora_db` et efface les tables des autres modules.
   En ligne de commande : `mysql -u root --default-character-set=utf8mb4 < database/vivora_db.sql`
   (sans `--default-character-set`, les accents sont abîmés sous Windows). Les dates des données de test
   sont calculées par rapport au jour de l'import (inscriptions sur 6 mois, historique, journal).
4. Ouvrir http://localhost/vivora/ (sans configuration des e-mails, le site est en mode démo).

La connexion à la base est dans `config.php` (hôte `localhost`, base `vivora_db`, utilisateur `root`, sans mot de passe).

## Comptes de test

| Rôle | E-mail | Mot de passe | Remarque |
|------|--------|--------------|----------|
| Admin | admin@vivora.tn | Admin123! | accès au Back office |
| Utilisateur | sami.benali@vivora.tn | Vivora123 | historique de connexion rempli (Firefox, Android, iPhone) |
| Utilisateur | amira.trabelsi@vivora.tn | Vivora123 | |
| Utilisateur | youssef.gharbi@vivora.tn | Vivora123 | **compte bloqué** |
| Utilisateur | nour.mansouri@vivora.tn | Vivora123 | |
| Utilisateur | karim.jaziri@exemple.tn | Vivora123 | **e-mail non vérifié** (connexion refusée, « Renvoyer le lien ») |

Ces comptes sont vérifiés, sauf Karim Jaziri et Fares Belhaj. La base contient aussi 11 autres comptes
`...@exemple.tn` (mot de passe `Vivora123`) inscrits sur les 6 derniers mois, pour la pagination et le graphique.

## Tests réalisés

Tests faits sur http://localhost/vivora/ (49 vérifications, toutes réussies) :

- inscription valide, mot de passe haché `$2y$...` vérifié dans phpMyAdmin, mot de passe `abc` et e-mail déjà pris refusés ;
- connexion utilisateur, admin, compte bloqué, mauvais mot de passe ;
- CRUD admin : ajout, modification avec et sans mot de passe, suppression ;
- bloquer, débloquer, changer le rôle, y compris pendant que le compte est connecté ;
- règles : l'admin ne peut pas se bloquer, se supprimer ni retirer son rôle ;
- recherche, filtre et tri ;
- routes protégées sans connexion, et Back office refusé (403) à un utilisateur simple ;
- CSRF : POST sans jeton, avec un faux jeton ou en GET refusé (403) ;
- injection SQL (`' OR '1'='1` dans la connexion, la recherche, le tri et l'`id`) sans effet ;
- XSS (`<script>` dans le nom et la recherche) refusé ou affiché échappé ;
- expiration de la session après 30 minutes ;
- aucune erreur PHP dans `C:\xampp\apache\logs\error.log` ni dans les pages.

Fonctionnalités avancées (requêtes `curl` et tests dans Edge sans interface, piloté par script) :

- mot de passe oublié de bout en bout, message identique pour une adresse inconnue, lien réutilisé ou expiré refusé ;
- vérification de l'e-mail : connexion refusée avant, « Renvoyer le lien », lien expiré (24 h) ;
- force brute : captcha au 3e échec, blocage au 5e (par e-mail et par IP), décompte des minutes, déblocage après 15 minutes ;
- « se souvenir de moi » après une vraie expiration de session (fichier de session vieilli), cookie falsifié, compte bloqué,
  déconnexion, changement de mot de passe ;
- historique des connexions et « Déconnecter mes autres appareils » ;
- photo : `.php`, faux PNG, double extension, plus de 2 Mo refusés ; jpg, png et webp acceptés ; `.php` jamais exécuté dans `uploads/profils/` ;
- recherche AJAX, pagination, actions groupées (son compte ignoré même avec une requête forgée), export CSV, journal et ses filtres ;
- CSRF (sans jeton ou faux jeton : 403) et XSS (`<script>` et `<img onerror>` échappés, y compris dans le JSON).

## Organisation Git

| Branche | Contenu |
|---------|---------|
| `main` | initialisation du dépôt |
| `module-utilisateur` | ce module (partie commune) |
| `module-hiba-accessibilite-dons` | module de Hiba, construit sur `module-utilisateur` |
| `module1-hiba` | ancienne version du module de Hiba |

- Un commit par partie (base et session, CRUD, connexion et rôles, validation, liste…).
- `module-utilisateur` est fusionné dans `module-hiba-accessibilite-dons` avec `git merge` (sans `--force`).
- Le tag `sauvegarde-module1-complet` garde une sauvegarde de l'ancien module.

## Structure des dossiers

```
vivora/
├── config.php                  classe config, getConnexion()
├── config-mail.exemple.php     modèle des réglages SMTP (copier en config-mail.php, ignoré par Git)
├── session.php                 sessions, CSRF, rôles, « se souvenir de moi », en-têtes de sécurité
├── index.php                   redirige vers le Front office
├── controllers/
│   ├── UtilisateurController.php
│   ├── ConnexionController.php     tentatives, « se souvenir de moi », historique
│   ├── JetonController.php         jetons des e-mails (réinitialisation, vérification)
│   ├── EmailController.php         envoi avec PHPMailer, mode démo
│   └── JournalController.php       journal d'audit
├── models/
│   ├── Utilisateur.php
│   └── JournalAdmin.php
├── lib/PHPMailer/              bibliothèque PHPMailer (src, licence, traduction française)
├── views/
│   ├── erreur-403.php
│   ├── avatar.php              photo de profil ou avatar avec les initiales
│   ├── FrontOffice/
│   │   ├── includes/header.php, footer.php, verification-email.php
│   │   ├── assets/             template Medilab + css/vivora.css + js/validation.js, mot-de-passe.js, photo.js
│   │   └── index.php, inscription.php, connexion.php, mot-de-passe-oublie.php, reinitialiser-mdp.php, ...
│   └── BackOffice/
│       ├── includes/header.php, footer.php, filtres-utilisateurs.php, lignes-utilisateurs.php, ...
│       ├── assets/             template AdminLTE + css/vivora-admin.css + js/validation.js, recherche-utilisateurs.js,
│       │                       actions-groupees.js, mot-de-passe.js, graphiques.js
│       └── dashboard.php, utilisateurs-liste.php, journal.php, utilisateur-*.php, utilisateurs-*.php
├── docs/explication-code.md    explication de chaque fichier et questions de tuteur
├── uploads/profils/            photos de profil (un .htaccess bloque les scripts)
└── database/vivora_db.sql      base de données et comptes de test
```

## Utiliser ce module dans votre partie

Une page du Front office (utilisateur connecté) :

```php
<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/MonController.php';

exigerConnexion();
$utilisateurId = $_SESSION['user']['id'];

$titre = 'Ma page';
include __DIR__ . '/includes/header.php';
?>
    ...
<?php include __DIR__ . '/includes/footer.php'; ?>
```

Une page du Back office : remplacer `exigerConnexion()` par `exigerAdmin()`.

Un formulaire en POST :

```php
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
}
?>
<form method="post" action="ma-page.php" novalidate>
  <?= champJeton() ?>
  ...
</form>
```

Dans vos tables, ajoutez une clé étrangère `utilisateur_id` vers `utilisateur(id)`
(`ON DELETE CASCADE` ou `ON DELETE SET NULL`). L'identifiant vient toujours de la session, jamais du formulaire.

## Usage de l'IA

Ce module a été réalisé avec l'aide de **Claude** (Claude Code, modèle Claude Opus 5.5, Anthropic).

**Ce que Claude a fait**

- Claude a écrit le code de ce module : la base de données, `config.php`, `session.php`, le modèle,
  le contrôleur (CRUD, connexion, validation, recherche, rôles), les vues Front et Back office
  et `validation.js`.
- Au départ, Hiba devait écrire elle-même le CRUD, la connexion, la validation et la liste, avec Claude comme guide.
  Faute de temps avant la validation, elle a demandé à Claude d'écrire aussi ces parties.
- Claude a écrit et lancé les tests (49 vérifications sur http://localhost/vivora/) et a corrigé les bugs trouvés :
  l'inscription qui échouait sans message, et le message d'expiration de session remplacé par un autre.
- Claude a rédigé ce README et `docs/explication-code.md`.

**Ce que Hiba a fait**

- Elle a défini le besoin : les fonctionnalités, les rôles, les règles métier, le style du cours
  (MVC de l'atelier « Club Sportif », noms en français, code court) et les règles Git.
- Elle a testé chaque fonctionnalité dans le navigateur et vérifié les données dans phpMyAdmin.
  C'est elle qui a trouvé le bug de l'inscription sans message.
- Elle a relu le code fichier par fichier avec `docs/explication-code.md`.

**Ce qu'elle a appris**

- Le schéma MVC : le contrôleur parle à la base, la vue affiche, le modèle transporte les données.
- Pourquoi utiliser des requêtes préparées (injection SQL), `htmlspecialchars` (XSS), un jeton CSRF,
  `password_hash` et `session_regenerate_id`.
- Pourquoi valider deux fois : en JavaScript pour le confort, et en PHP pour la sécurité.
- Qu'un code généré doit être testé et relu : une méthode vide ne produit aucune erreur visible.

### Fonctionnalités avancées (sécurité du compte et gestion admin)

Les fonctionnalités avancées (mot de passe oublié, vérification de l'e-mail, protection contre la force brute,
« se souvenir de moi », historique des connexions, force du mot de passe, photo de profil, recherche AJAX, pagination,
actions groupées, export CSV, journal d'audit, graphiques) ont aussi été réalisées avec **Claude** (Claude Code, Claude Opus 5.5).

- **Hiba** a écrit le cahier des charges : la liste des fonctionnalités, les règles (jeton haché, 1 h et 24 h de validité,
  5 échecs en 15 minutes, captcha à 3 échecs, cookie de 30 jours, 2 Mo pour la photo, 10 utilisateurs par page),
  les contraintes de sécurité, le style MVC du cours et les règles Git.
- **Claude** a écrit tout le code de ces fonctionnalités, les données de test, ce README et `docs/explication-code.md`.
  PHPMailer n'a pas été écrit par Claude : c'est la bibliothèque officielle (version 7.2.0), copiée dans `lib/PHPMailer`.
  Claude a écrit et lancé les tests (`curl` et un navigateur Edge sans interface piloté par script) et corrigé les bugs trouvés,
  par exemple la recherche AJAX qui plantait parce que la fonction d'avatar n'était pas chargée, ou le bouton 👁 décalé
  quand un message d'erreur s'affichait.
- **Ce qui reste à faire par Hiba** : tester elle-même chaque fonctionnalité, configurer un vrai compte Gmail si elle veut
  montrer l'envoi réel, relire le code avec `docs/explication-code.md` et s'entraîner avec les questions de tuteur.

## Module 5 – Communauté (Article – Commentaire)

Responsable : **Skander Ben Maiz**, groupe Econova **2A9**.

### Installation

Après l'installation de la base commune, importer `database/module5-communaute.sql` dans `vivora_db`,
après `database/vivora_db.sql`.

### Tables et relations

| Table | Colonnes |
|---|---|
| `article` | `id`, `auteur_id`, `titre`, `contenu`, `date_publication`, `date_modification` |
| `commentaire` | `id`, `article_id`, `utilisateur_id`, `contenu`, `date_commentaire`, `signale`, `statut` |

Un article possède plusieurs commentaires (relation 1-N via `commentaire.article_id`).
`article.auteur_id` et `commentaire.utilisateur_id` référencent `utilisateur.id`.

### Front office

| Page | Rôle |
|---|---|
| `articles.php` | Consulter, rechercher et parcourir les articles |
| `article-detail.php` | Lire un article et ses commentaires visibles |
| `article-ajout.php` | Publier un article (tout utilisateur connecté pour l’instant) |
| `article-modifier.php` | Modifier son article, ou un article en tant qu’administrateur |
| `article-supprimer.php` | Supprimer son article depuis le Front office |
| `mes-articles.php` | Consulter et gérer ses articles |
| `commentaire-ajout.php` | Ajouter un commentaire (limite anti-spam de 10 secondes) |
| `commentaire-signaler.php` | Signaler le commentaire d’un autre utilisateur |
| `commentaire-supprimer.php` | Supprimer son propre commentaire |

### Back office

| Page | Rôle |
|---|---|
| `articles-liste.php` | Rechercher, trier et gérer les articles |
| `article-supprimer.php` | Supprimer un article |
| `commentaires-liste.php` | Modérer les commentaires avec les filtres Tous / Signalés / Masqués |
| `commentaire-statut.php` | Masquer, rendre visible, ignorer le signalement ou supprimer un commentaire |

### Règles

- La publication est actuellement ouverte à tout utilisateur connecté (`ROLES_PUBLICATION = null`), dans l’attente de la validation de l’équipe pour le rôle professionnel.
- Seul l’auteur ou un administrateur peut modifier ou supprimer un article.
- La suppression publique d’un commentaire est réservée à son propriétaire ; la modération est réservée à l’administrateur dans le Back office.
- Un commentaire ne peut pas être signalé par son propre auteur.
- Un utilisateur doit attendre 10 secondes entre deux commentaires.
- Supprimer un article supprime ses commentaires (`ON DELETE CASCADE`).
- Tous les formulaires POST sont protégés par un jeton CSRF.

### Comptes de démonstration

Utiliser les comptes déjà présents dans `database/vivora_db.sql`, par exemple `admin@vivora.tn`,
`sami.benali@vivora.tn` et `amira.trabelsi@vivora.tn`. Aucun nouveau mot de passe n’est défini pour
ce module ; les comptes utilisateurs connectés peuvent publier tant que le rôle professionnel n’est
pas validé par l’équipe.
