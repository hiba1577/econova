# Intégration finale des modules Vivora

Groupe Econova - 2A9 - Esprit 2026-2027

Ce document décrit comment les modules ont été fusionnés en un seul site, ce qui a été corrigé
pendant la fusion, comment installer le projet et comment ajouter le module Rendez-vous.

## 1. Installation (XAMPP)

1. Copier le dossier du projet dans `C:\xampp\htdocs\vivora`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Dans phpMyAdmin, onglet **Importer**, choisir `database/vivora_complet.sql`.
   Ce fichier unique crée la base `vivora_db` avec toutes les tables et des données d'exemple
   (modules 1, 3, 5, FaceID, 2 et 4). Attention : il efface et recrée `vivora_db`.
4. Copier chaque fichier `config-*.exemple.php` vers `config-*.php` (mail, SMS, FaceID, application)
   et y mettre vos propres identifiants. Sans cela, le site fonctionne mais l'envoi d'e-mails,
   de SMS et la reconnaissance faciale sont désactivés.
5. Ouvrir `http://localhost/vivora/views/FrontOffice/index.php`
   (back office : `http://localhost/vivora/views/BackOffice/dashboard.php`).

Versions : le code est vérifié compatible **PHP 7.2 et plus** (testé avec PHP 8.3) et MySQL / MariaDB.
Les graphiques du tableau de bord, la reconnaissance faciale et les polices demandent une connexion Internet
(bibliothèques chargées depuis des CDN).

### Comptes de test

| Rôle | E-mail | Mot de passe |
|------|--------|--------------|
| Administrateur | `admin@vivora.tn` | `Admin123!` |
| Utilisateur (besoin moteur) | `amira.trabelsi@vivora.tn` | `Vivora123` |
| Autres utilisateurs | voir `database/vivora_db.sql` | `Vivora123` |

## 2. Organisation du code

```
config.php, session.php      connexion PDO et sécurité (partagés par tous les modules)
controllers/                 logique métier et SQL (un contrôleur par entité)
models/                      objets (Activite, Categorie, Lieu, Evenement, Article...)
views/FrontOffice/           pages visiteurs (template Medilab) + includes/header.php et footer.php
views/BackOffice/            pages admin (template AdminLTE 4) + includes/header.php et footer.php
database/                    scripts SQL (vivora_complet.sql = tout en un)
docs/                        diagrammes, guides, ce document
```

Chaque page est un fichier PHP qui inclut `session.php`, appelle un contrôleur, puis inclut le header et le footer
communs. Un seul menu (Front et Back) regroupe tous les modules.

Fonctions de sécurité communes (`session.php`) : `exigerConnexion()`, `exigerAdmin()`, `champJeton()` et
`verifierFormulaire()` (jeton CSRF sur tous les formulaires qui modifient des données).

## 3. Ce qui a été fait pour chaque module

### Module 1 et 3 (Hiba) : base du projet
Repris tel quel (branche `integration-finale`). Corrections : 2 appels à `array_key_first()` (PHP 7.3) remplacés par
`key()`, et la colonne `lien` ajoutée à la table `notification` (utilisée par la communauté).

### Module 2 : Activités adaptées (Zeineb)
Ajouté avec ses 2 tables (`categorie_activite`, `activite`), ses 2 contrôleurs et 15 pages.
Adapté à l'API de sécurité actuelle (`exigerAdmin`, `champJeton`, `verifierFormulaire`). Les recommandations lisent
`profil_accessibilite` (Module 1) en lecture seule.

### Module 4 : Lieux et événements
Ce module avait sa propre architecture (routeur `index.php?controller=...`, sa propre connexion, ses propres templates).
Il a été converti au format du projet :
- une page = un fichier (`evenements.php`, `evenement-detail.php`, `lieux-liste.php`...), 18 pages d'entrée ;
- ses modèles et contrôleurs sont dans `models/` et `controllers/` ; ses vues sont dans
  `views/FrontOffice/lieux-evenements/` et `views/BackOffice/lieux-evenements/` ;
- il utilise la connexion PDO commune (`models/Database.php` fait le lien) et le header, le menu et le footer communs ;
- son authentification a été supprimée : on utilise celle du Module 1 ;
- DataTables (jQuery) a été remplacé par un petit script de recherche et de tri sans dépendance ;
- code adapté pour PHP 7.2 (propriétés typées et fonctions fléchées retirées) ;
- formulaire d'inscription pré-rempli avec le compte connecté.

### Module 5 : Communauté (Skander)
La version avancée (réactions, hashtags, signalements, brouillons, modération automatique, mots interdits) remplace la
première version déjà fusionnée. Le modèle `Notification` a été unifié avec celui du Module 3 (champ `lien` ajouté en
dernier argument) et le contrôleur reprend les méthodes des deux modules.

## 4. Failles trouvées et corrigées pendant la fusion

| Problème | Correction |
|----------|-----------|
| **Mot de passe Gmail réel** dans `config-mail.php` du zip envoyé | Retiré du projet final. **À révoquer** dans le compte Google (mot de passe d'application) et à remplacer par un nouveau, uniquement dans le `config-mail.php` local |
| Module 4 : pages d'administration accessibles sans connexion | `exigerAdmin()` sur les 13 pages d'administration |
| Module 4 : suppressions par simple lien (GET, sans jeton) | Suppressions en POST avec jeton CSRF |
| Module 4 : formulaires sans jeton CSRF | `champJeton()` et `verifierFormulaire()` ajoutés |
| Module 5 : `id="contenu"` en double (zone principale et champ de l'article) | Champ renommé `contenu-saisie` |

## 5. Tests réalisés sur le site fusionné

- 71 pages visitées avec 3 profils (visiteur, utilisateur, administrateur) : aucune erreur PHP, aucun identifiant HTML en double.
- Module 2 : création, modification, masquage, suppression, 3 règles métier (heure, adaptation, chevauchement), catégorie non supprimable.
- Module 4 : création de lieu et d'événement, modification, suppression en POST, export CSV, inscription publique, doublon refusé, accès admin refusé.
- Module 5 : publication d'un article, mot interdit refusé, commentaire, réaction avec et sans jeton, pages de modération.
- Sécurité : POST sans jeton refusé (403), utilisateur simple refusé en back office (403), injection SQL neutralisée.
- Analyse automatique du code (197 fichiers) : syntaxe compatible PHP 7.2.

## 6. Ajouter le module Rendez-vous

1. Créer `database/module3-rendez-vous.sql` (ou le nom choisi) avec `USE vivora_db;` et des tables dont le nom ne
   rentre pas en conflit avec les autres (préfixer si besoin). Ne pas recréer `utilisateur`.
2. Ajouter ce fichier à la fin de `database/vivora_complet.sql`.
3. Mettre les contrôleurs dans `controllers/`, les modèles dans `models/`, les pages dans `views/FrontOffice/` et
   `views/BackOffice/` (une page = un fichier, `require_once '../../session.php'`).
4. Protéger chaque page admin avec `exigerAdmin()`, chaque page connectée avec `exigerConnexion()`, et chaque formulaire
   avec `champJeton()` + `verifierFormulaire()`.
5. Menu Front : dans `views/FrontOffice/includes/header.php`, remplacer le commentaire
   `<!-- Module Rendez-vous : à ajouter ici -->` par le lien. Menu Back : dans `views/BackOffice/includes/header.php`,
   copier un bloc `<li class="nav-header">` existant.
6. Pour charger un CSS ou un JS propre à la page, définir `$cssPage = ['assets/css/xxx.css'];` et
   `$jsPage = ['assets/js/xxx.js'];` avant d'inclure le header.
7. Éviter les écritures PHP 7.4+ (`fn(...) =>`, propriétés typées) si le XAMPP du groupe est ancien.

## 7. Conseils pour le Git de l'intégration

Créer une branche `integration-finale-v2` à partir de `integration-finale`, puis un commit par module pour que chaque
contribution soit visible, par exemple :

```
git commit -m "Integration : module 2 Activites adaptees (Zeineb)"
git commit -m "Integration : module 4 Lieux et evenements, conversion au format du projet"
git commit -m "Integration : module 5 Communaute avance (reactions, hashtags, moderation)"
git commit -m "Integration : menus communs, tableau de bord, SQL unique, documentation"
```
