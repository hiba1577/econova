# Module 2 - Activités adaptées

Responsable : Zeineb Chebbi - Groupe Econova - 2A9 - Esprit 2026-2027

Ce module gère les activités de bien-être adaptées aux différents besoins (visuel, auditif, moteur,
cognitif) et leurs catégories. Il suit exactement les conventions du Module 1 (mêmes templates
Medilab et AdminLTE, même `session.php`, même `config.php`, même `validation.js`) pour faciliter
l'intégration finale.

## Entités (2 tables reliées par une jointure)

| Table | Champs |
|-------|--------|
| `categorie_activite` | id, nom (UNIQUE), description, icone |
| `activite` | id, categorie_id (FK), nom, description, jour, heure, duree_minutes, niveau (debutant, intermediaire, avance), adapte_visuel, adapte_auditif, adapte_moteur, adapte_cognitif, statut (active, inactive) |

- Catégorie **1 - n** Activité (`ON DELETE RESTRICT` : on ne peut pas supprimer une catégorie qui contient des activités).
- Les tables sont préfixées (`categorie_activite`) pour éviter tout conflit avec les tables des autres modules.

## Fonctionnalités

### Front office

| Page | Rôle |
|------|------|
| `activites.php` | Liste des activités actives (jointure avec la catégorie). Recherche, filtre par catégorie, niveau et besoin. Si l'utilisateur est connecté : bouton « Activités adaptées à mon profil » et badge « Pour vous » |
| `activite-detail.php` | Fiche complète : horaires, adaptations (oui / non), activités de la même catégorie |
| `programme-semaine.php` | Planning des séances regroupées par jour |

### Back office (rôle admin)

| Groupe | Pages |
|--------|-------|
| Activités | `activites-liste.php` (jointure, cartes de stats, recherche, filtres catégorie / besoin / statut, tri), `activite-ajout.php`, `activite-modifier.php`, `activite-detail.php`, `activite-supprimer.php`, `activite-statut.php` (masquer / rendre visible) |
| Catégories | `categories-liste.php`, `categorie-ajout.php`, `categorie-modifier.php`, `categorie-detail.php` (avec ses activités), `categorie-supprimer.php` |
| Statistiques | `activites-par-categorie.php` (jointure + regroupement, couverture de chaque besoin) |

## Règles métier

| # | Règle | Où |
|---|-------|----|
| R1 | Le nom d'une catégorie est unique | `CategorieController::valider()` |
| R2 | Une catégorie qui contient des activités ne peut pas être supprimée (bouton désactivé + refus côté serveur) | `CategorieController::peutSupprimer()`, `categorie-supprimer.php` |
| R3 | Une activité commence entre 07:00 et 21:00 | `ActiviteController::valider()` + `activites-form.js` |
| R4 | La durée est comprise entre 15 et 240 minutes | `valider()` + `validation.js` (règle `entier`) |
| R5 | Une activité « adaptée » doit l'être à au moins un besoin | `valider()` + `activites-form.js` |
| R6 | Deux activités d'une même catégorie, le même jour, ne peuvent pas se chevaucher (heure + durée) | `ActiviteController::trouverChevauchement()` |
| R7 | Le site n'affiche que les activités actives ; la fiche d'une activité masquée redirige vers la liste | `activites.php`, `activite-detail.php` |

### Règles avancées

- **Recommandations selon le profil d'accessibilité** : une activité est « recommandée » si elle est adaptée à
  **tous** les besoins du profil de l'utilisateur connecté (lecture seule de la table `profil_accessibilite`
  du Module 1). Méthodes `getBesoinsUtilisateur()` et `estRecommandee()`.
- **Couverture des besoins** : le back office compte les activités actives par besoin et signale
  quels besoins sont peu couverts (`compterParBesoin()`).
- **Programme de la semaine** : vue planning groupée par jour.

## Validation des saisies

- **PHP** : `valider()` dans chaque contrôleur ; les erreurs s'affichent sous chaque champ et les valeurs saisies sont conservées.
- **JavaScript** : `validation.js` du projet (attributs `data-regle`) + `assets/js/activites-form.js`
  (plage horaire, au moins une adaptation, calcul de l'heure de fin). Les formulaires ont `novalidate`.

| Champ | Règle |
|-------|-------|
| Nom de l'activité | 3 à 100 caractères |
| Description | 10 à 500 caractères (compteur) |
| Catégorie, jour, niveau, statut | valeurs de la liste (liste blanche) |
| Heure | HH:MM entre 07:00 et 21:00 |
| Durée | entier de 15 à 240 |
| Nom de la catégorie | 3 à 60 caractères, unique |
| Description de la catégorie | 10 à 300 caractères |
| Icône | valeur de la liste |

## Sécurité (mêmes mécanismes que le Module 1)

- `session.php` inclus en premier ; `requireRole('admin')` sur chaque page du back office.
- Jeton CSRF (`champCsrf()` / `verifierPost()`) sur tous les formulaires POST ; suppression et changement de statut en POST uniquement.
- Requêtes préparées PDO (`EMULATE_PREPARES` à false). Les colonnes de filtre et de tri viennent de listes blanches, jamais de la saisie.
  Attention : avec les requêtes préparées natives, un même paramètre nommé ne peut pas être réutilisé (`:q_nom` et `:q_description`).
- `htmlspecialchars` à chaque affichage.

## Installation

1. Importer `database/vivora_db.sql` (Module 1), puis `database/module2_activites.sql` dans phpMyAdmin (onglet Importer).
2. Placer le dossier dans `htdocs`, démarrer Apache et MySQL.
3. Front : http://localhost/vivora/views/FrontOffice/activites.php
4. Back : http://localhost/vivora/views/BackOffice/activites-liste.php (admin@vivora.tn / Admin123!)

Comptes utiles : `amira.trabelsi@vivora.tn` (besoin moteur) et `sami.benali@vivora.tn` / `nour.mansouri@vivora.tn`, mot de passe `Vivora123`.

## Fichiers du module

```
controllers/ActiviteController.php, CategorieController.php
models/Activite.php, Categorie.php
database/module2_activites.sql
docs/module2-cas-utilisation.puml, module2-diagramme-classes.puml
views/FrontOffice/ activites.php, activite-detail.php, programme-semaine.php,
                    includes/carte-activite.php, assets/css/activites.css
views/BackOffice/  activites-liste.php, activite-ajout.php, activite-modifier.php, activite-detail.php,
                    activite-supprimer.php, activite-statut.php, activites-par-categorie.php,
                    categories-liste.php, categorie-ajout.php, categorie-modifier.php, categorie-detail.php,
                    categorie-supprimer.php, includes/form-activite.php, includes/form-categorie.php,
                    assets/css/activites-admin.css, assets/js/activites-form.js
```

### Fichiers partagés modifiés (modifications minimales, faciles à fusionner)

- `views/FrontOffice/includes/header.php` : menu « Activités » + chargement de `$cssPage`.
- `views/FrontOffice/includes/footer.php` : lien « Activités adaptées » + chargement de `$jsPage`.
- `views/BackOffice/includes/header.php` : groupe « Activités adaptées » dans la sidebar + chargement de `$cssPage`.
- `views/BackOffice/includes/footer.php` : chargement de `$jsPage`.
