# Guide de soutenance - Module 2 : Activités adaptées

Ce guide t'aide à **comprendre ton code** et à **l'expliquer à ta prof**.

## 1. L'idée du module en une phrase

> « Mon module permet à l'administrateur de gérer des **activités de bien-être** classées par **catégorie**,
> et aux utilisateurs de les consulter, avec une mise en avant des activités **adaptées à leur profil d'accessibilité**. »

## 2. Ce que la prof demande, et où le trouver

| Exigence | Réponse dans mon module |
|----------|-------------------------|
| CRUD de **deux entités liées par une jointure** | `Categorie` 1 - n `Activite` (clé étrangère `categorie_id`). CRUD complet des deux dans le Back office. La jointure `INNER JOIN` est dans `ActiviteController::readActivites()` |
| Back Office **et** Front Office | Back : 12 pages AdminLTE. Front : 3 pages Medilab |
| Validation JavaScript **et** PHP | `validation.js` + `activites-form.js` côté navigateur ; `valider()` côté serveur (les deux vérifient les mêmes règles) |
| Règles métier simples | R1 à R7 (voir `module2-activites.md`) |
| Règles métier avancées | Recommandations selon le profil, couverture des besoins, programme de la semaine |
| MVC | `models/` (données), `controllers/` (logique + SQL), `views/` (affichage) |
| POO | Classes `Activite`, `Categorie`, `ActiviteController`, `CategorieController` (attributs privés, getters/setters) |
| PDO | `config::getConnexion()` + requêtes préparées partout |
| Git + Project Board | Voir section 7 |

## 3. Comment marche une page (le circuit MVC)

Exemple : l'admin ouvre `activites-liste.php`.

1. La page inclut `session.php` puis `requireRole('admin')` : un non-admin est bloqué (erreur 403).
2. Elle crée `new ActiviteController()` et appelle `readActivites($filtres, $tri)`.
3. Le **contrôleur** construit la requête SQL (jointure), l'exécute avec PDO et renvoie un tableau.
4. La **vue** (le HTML de la page) affiche ce tableau avec `htmlspecialchars()`. Elle ne fait jamais de SQL.

Exemple d'écriture : `activite-ajout.php` reçoit le formulaire, appelle `valider($_POST)`. S'il y a des
erreurs, on réaffiche le formulaire avec les messages. Sinon on crée un objet `Activite`
(le **modèle**), puis `Create($activite)` l'enregistre.

## 4. Les deux entités et la jointure

```sql
SELECT a.*, c.nom AS categorie_nom, c.icone AS categorie_icone
FROM activite a
INNER JOIN categorie_activite c ON c.id = a.categorie_id
```

- **INNER JOIN** : chaque activité est affichée avec le nom de sa catégorie.
- **LEFT JOIN + GROUP BY** (`statistiquesParCategorie()`) : on compte les activités de chaque catégorie, même celles qui en ont 0.

## 5. Les règles métier à citer

1. Le nom d'une catégorie est unique.
2. On ne supprime pas une catégorie qui contient des activités (bouton grisé + refus du serveur).
3. Une activité commence entre 07:00 et 21:00.
4. La durée est de 15 à 240 minutes.
5. Une activité adaptée doit l'être à au moins un besoin.
6. **Pas de chevauchement** dans une même catégorie le même jour (on compare début et fin de chaque séance).
7. Seules les activités actives sont visibles sur le site.
8. **Avancée** : une activité est « recommandée » si elle couvre **tous** les besoins du profil de l'utilisateur (visuel, auditif, moteur).

## 6. Démonstration conseillée (5 minutes)

1. **Front, sans connexion** : `activites.php`. Montrer les cartes, la recherche « yoga », le filtre « Moteur ». Ouvrir une fiche. Montrer le programme de la semaine.
2. **Front, avec profil** : se connecter avec `amira.trabelsi@vivora.tn` (besoin moteur). Cliquer « Activités adaptées à mon profil » : les badges « Pour vous » apparaissent.
3. **Back, admin** (`admin@vivora.tn` / `Admin123!`) : liste des activités, filtres, statistiques.
4. **Ajouter une activité** : envoyer le formulaire vide (erreurs JavaScript sous chaque champ).
5. **Règle 6** : créer une activité « Bien-être corporel », lundi 10:30. Refus : chevauchement avec « Yoga adapté sur chaise » (10:00 - 11:00).
6. **Règle 3** : mettre l'heure 23:00. Refus : une activité commence entre 07:00 et 21:00.
7. **Règle 2** : essayer de supprimer la catégorie « Santé mentale » : le bouton est grisé.
8. **Masquer** une activité : elle disparaît du site mais reste dans le back office.
9. Page « Activités par catégorie » : jointure et couverture des besoins.

## 7. Git et GitHub Projects (obligatoires)

Travaille sur ta propre branche et fais des commits réguliers, par exemple :

```bash
git checkout main
git pull
git checkout -b module2-zeineb

git add database/module2_activites.sql models/Categorie.php models/Activite.php
git commit -m "Module 2 : base de données et modèles Categorie et Activite"

git add controllers/CategorieController.php
git commit -m "Module 2 : CategorieController (CRUD, règles métier, validation)"

git add controllers/ActiviteController.php
git commit -m "Module 2 : ActiviteController (CRUD, jointure, filtres, chevauchement)"

git add views/BackOffice
git commit -m "Module 2 : pages Back office des catégories et des activités"

git add views/FrontOffice
git commit -m "Module 2 : pages Front office, recommandations selon le profil"

git add docs README.md
git commit -m "Module 2 : documentation et diagrammes"

git push origin module2-zeineb
```

Ensuite ouvre une **Pull Request** vers `main`. Dans le **Project Board**, crée une carte par tâche et
déplace-la en « Done » au fur et à mesure : base de données, modèles, contrôleurs, CRUD catégories,
CRUD activités, pages Front, validation, règles métier, tests, documentation.

## 8. Questions probables de la prof

**Pourquoi seulement deux entités ?** Consigne de la prof : le CRUD porte sur deux entités liées. Une
réservation de séance demanderait une troisième table : à valider avec elle avant de l'ajouter.

**Comment évites-tu l'injection SQL ?** Requêtes préparées PDO avec `EMULATE_PREPARES` à false. Les noms de colonnes
(filtres, tri) viennent de listes blanches. Test : saisir `' OR '1'='1` dans la recherche renvoie 0 résultat.

**Pourquoi valider en JavaScript ET en PHP ?** Le JavaScript améliore le confort (réponse immédiate) mais peut être
contourné. PHP est la vraie barrière de sécurité.

**C'est quoi le CSRF ?** Une attaque qui force le navigateur d'un admin connecté à envoyer une requête à son insu.
Chaque formulaire contient un jeton secret vérifié par `verifierPost()`.

**Pourquoi `htmlspecialchars` ?** Pour qu'un texte saisi comme `<script>` s'affiche comme du texte et ne s'exécute pas (faille XSS).

**Pourquoi `ON DELETE RESTRICT` ?** Pour qu'on ne perde jamais d'activités par accident en supprimant une catégorie.

**Comment le module s'intègre-t-il au Module 1 ?** Il réutilise `session.php`, `config.php`, les `includes` et `validation.js`.
Il lit seulement `profil_accessibilite` pour les recommandations. Les 4 fichiers partagés modifiés (headers et footers)
ne contiennent que quelques lignes ajoutées.

**Ce qu'un élève peut améliorer ensuite** : réservation de séance avec nombre de places, notation des activités,
export du programme en PDF.
