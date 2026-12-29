# Explication du code - Vivora

## 1. Le rôle de chaque fichier

| Fichier | Rôle |
|---------|------|
| `config.php` | La classe `config` et sa méthode `getConnexion()` ouvrent **une seule** connexion PDO à `vivora_db` et la renvoient. Les erreurs SQL deviennent des exceptions, qu'on attrape avec `try / catch`. |
| `session.php` | Inclus en premier dans chaque page. Il démarre une session sécurisée, la ferme après 30 minutes d'inactivité, et contient les fonctions de rôle (`estConnecte`, `estAdmin`, `exigerConnexion`, `exigerAdmin`) et de jeton CSRF (`creerJeton`, `verifierJeton`, `champJeton`, `verifierFormulaire`). |
| `models/Utilisateur.php` | La classe `Utilisateur` : des attributs `private`, un constructeur, des getters et des setters. Elle transporte les données d'un utilisateur de la vue vers le contrôleur. |
| `controllers/UtilisateurController.php` | Toutes les requêtes SQL sur la table `utilisateur` : CRUD, connexion, recherche, comptages, validation. Les vues n'écrivent jamais de SQL. |
| `database/vivora_db.sql` | Crée la base, la table `utilisateur` et les 5 comptes de test (mots de passe déjà hachés). |
| `index.php` | Redirige simplement vers `views/FrontOffice/index.php`. |
| `views/erreur-403.php` | La page « Accès refusé », affichée par `exigerAdmin()`. |
| `FrontOffice/includes/header.php`, `footer.php` | Le haut et le bas du template Medilab. Le menu change selon `estConnecte()` et `estAdmin()`. Le header affiche les messages de succès et d'erreur gardés dans la session. |
| `FrontOffice/inscription.php` | Formulaire d'inscription. En POST : jeton, validation PHP, `password_hash`, `Create()`, puis redirection vers la connexion. |
| `FrontOffice/connexion.php` | Vérifie l'e-mail et le mot de passe (`password_verify`), refuse un compte bloqué, change l'identifiant de session, puis redirige selon le rôle. |
| `FrontOffice/deconnexion.php` | Vérifie le jeton du lien, ferme la session et renvoie vers la connexion. |
| `FrontOffice/mon-profil.php` | Trois formulaires : modifier ses informations, changer son mot de passe (l'ancien est demandé), supprimer son compte (refusé pour un admin). |
| `BackOffice/includes/header.php`, `footer.php` | Le haut et le bas du template AdminLTE : la barre du haut, la sidebar et les messages. |
| `BackOffice/dashboard.php` | Le tableau de bord : nombre d'utilisateurs, de comptes actifs et de comptes bloqués, et les 5 derniers inscrits. |
| `BackOffice/utilisateurs-liste.php` | Le formulaire de recherche, filtre et tri en GET, puis une boucle `foreach` qui affiche une ligne et ses boutons d'action pour chaque utilisateur. |
| `BackOffice/utilisateur-ajout.php`, `utilisateur-modifier.php` | Les formulaires admin. La modification ne change le mot de passe que s'il est rempli, et l'admin ne peut pas changer son propre rôle ni son statut. |
| `BackOffice/utilisateur-detail.php` | La fiche d'un utilisateur, avec les boutons modifier, bloquer, changer le rôle et supprimer. |
| `BackOffice/utilisateur-supprimer.php`, `utilisateur-statut.php`, `utilisateur-role.php` | Les pages de traitement, sans HTML : POST et jeton, vérification des règles métier, action, message, puis retour à la liste. |
| `assets/js/validation.js` | Vérifie chaque champ selon son attribut `data-regle` quand on le quitte et à l'envoi. S'il y a une erreur, il l'écrit en rouge sous le champ et bloque l'envoi. |

## 2. Les méthodes du contrôleur

Toutes suivent le même schéma : `$db = config::getConnexion();`, puis dans un `try`, `prepare` → `execute` → résultat.
Le `catch` affiche l'erreur et renvoie `false` (ou `[]`, ou `0`).

| Méthode | Ce qu'elle fait |
|---------|-----------------|
| `readUtilisateur()` | Renvoie tous les utilisateurs, du plus récent au plus ancien. |
| `getUtilisateurById($id)` | Renvoie un utilisateur (un tableau) ou `false` s'il n'existe pas. |
| `getUtilisateurByEmail($email)` | Pareil, avec l'e-mail. Utilisée par la connexion. |
| `Create($utilisateur)` | `INSERT` avec les getters du modèle. Le mot de passe arrive déjà haché. Renvoie le nouvel `id` (`lastInsertId`). |
| `Update($utilisateur, $id)` | `UPDATE` du nom, du prénom, de l'e-mail, du téléphone, du rôle et du statut. Ajoute `mot_de_passe` à la requête **seulement s'il est rempli**. |
| `Delete($id)` | `DELETE` de la ligne. |
| `changerMotDePasse($id, $mdp)` | Hache le nouveau mot de passe et l'enregistre (page Mon profil). |
| `changerStatut($id, $statut)` | Met `actif` ou `bloque`. |
| `changerRole($id, $role)` | Met `utilisateur` ou `admin`. |
| `compterAdmins()` | Nombre d'admins actifs. |
| `estDernierAdmin($u)` | `true` si `$u` est le dernier admin actif. On ne doit alors ni le supprimer, ni le bloquer, ni le rétrograder. |
| `verifierConnexion($email, $mdp)` | Cherche le compte par e-mail et compare le mot de passe avec `password_verify`. Renvoie le compte ou `false`. |
| `emailExiste($email, $idExclu)` | `true` si l'e-mail est déjà pris par un **autre** compte. |
| `rechercherUtilisateurs(...)` | Construit le `WHERE` pas à pas (recherche `LIKE`, rôle, statut). Le tri vient d'une liste blanche. |
| `compterUtilisateurs()`, `compterBloques()` | Les chiffres du tableau de bord. |
| `validerMotDePasse($mdp, $conf)` | Au moins 8 caractères, une majuscule, un chiffre, et une confirmation identique. |
| `validerUtilisateur($donnees, ...)` | Vérifie le nom, le prénom, l'e-mail (format et unicité), le téléphone, le rôle, le statut et le mot de passe. Renvoie un tableau `champ => message`, vide si tout est bon. |

## 3. Le parcours : inscription → connexion → Back office

1. **Inscription** (`inscription.php`). Le formulaire contient un champ caché `jeton`.
   `validation.js` vérifie les champs avant l'envoi. En PHP, `verifierFormulaire()` contrôle le jeton, puis `validerUtilisateur()` vérifie les valeurs.
   S'il y a des erreurs, la page se réaffiche avec les messages en rouge et les valeurs gardées.
   Sinon, on crée un objet `Utilisateur` avec `password_hash(...)`, on appelle `Create()`,
   on met « Compte créé avec succès » dans `$_SESSION['message']` et on redirige vers la connexion.
2. **Connexion** (`connexion.php`). `verifierConnexion()` trouve le compte et vérifie le mot de passe.
   Un compte bloqué est refusé. Sinon, `session_regenerate_id(true)` change l'identifiant de session,
   puis on enregistre `id`, `nom`, `prenom`, `email` et `role` dans `$_SESSION['user']`.
   L'admin est redirigé vers `dashboard.php`, l'utilisateur vers l'accueil.
3. **Back office**. Chaque page commence par `exigerAdmin()`. Cette fonction appelle `exigerConnexion()`, qui relit le compte en base
   (bloqué ou supprimé → déconnexion, et le rôle est mis à jour). Si le rôle n'est pas `admin`, elle affiche l'erreur 403.
   L'admin peut ensuite lister, chercher, ajouter, modifier, bloquer, changer le rôle et supprimer.
   Chaque action passe par un formulaire POST avec un jeton, et revient à la liste avec un message.

## 4. Questions de tuteur

1. **Pourquoi séparer le modèle, le contrôleur et la vue ?**
   Chaque fichier a un seul rôle : le modèle transporte les données, le contrôleur parle à la base, la vue affiche. C'est plus facile à lire et à corriger.

2. **À quoi sert `prepare` / `execute` ?**
   La requête et les valeurs sont envoyées séparément. Une valeur comme `' OR '1'='1` reste du texte et ne change pas la requête : c'est la protection contre l'injection SQL.

3. **Pourquoi le tri n'utilise-t-il pas de marqueur `:tri` ?**
   Un marqueur ne peut remplacer qu'une valeur, pas un nom de colonne. On choisit donc le `ORDER BY` dans une liste blanche (`$tris`). Toute autre valeur donne le tri par défaut.

4. **Comment le mot de passe est-il stocké ?**
   Avec `password_hash`, qui donne un hachage `$2y$...` (bcrypt avec un sel aléatoire). Pour la connexion, on utilise `password_verify`. On ne peut pas retrouver le mot de passe à partir du hachage.

5. **Pourquoi `session_regenerate_id(true)` à la connexion ?**
   Il donne un nouvel identifiant de session. Quelqu'un qui connaissait l'ancien identifiant (fixation de session) ne peut donc pas se retrouver connecté.

6. **Comment marche l'expiration de 30 minutes ?**
   À chaque page, on compare `time()` à `$_SESSION['derniere_activite']`. Au-delà de 1800 secondes, on ferme la session et on affiche un message. Sinon, on met l'heure à jour.

7. **Qu'est-ce que le CSRF et comment est-il bloqué ?**
   C'est un autre site qui fait envoyer un formulaire à notre site à l'insu de l'utilisateur. Chaque formulaire contient un jeton aléatoire gardé dans la session. `verifierFormulaire()` refuse (403) si le jeton manque ou ne correspond pas.

8. **Pourquoi `hash_equals` pour comparer le jeton ?**
   Il compare en un temps constant. On ne peut donc pas deviner le jeton caractère par caractère en mesurant le temps de réponse.

9. **Comment le XSS est-il évité ?**
   Tout ce qui vient de l'utilisateur est affiché avec `htmlspecialchars`. `<script>` devient `&lt;script&gt;` et n'est pas exécuté. En plus, la validation refuse les caractères spéciaux dans le nom.

10. **Pourquoi valider en JavaScript ET en PHP ?**
    Le JavaScript aide l'utilisateur avant l'envoi, mais on peut le désactiver ou envoyer une requête sans navigateur. Le PHP est la vraie protection. C'est aussi pour ça que les formulaires ont `novalidate` : on n'utilise pas la validation HTML5.

11. **Que se passe-t-il si un utilisateur simple tape l'URL du Back office ?**
    `exigerAdmin()` affiche la page 403. S'il n'est pas connecté du tout, `exigerConnexion()` le renvoie vers la connexion.

12. **Et si l'admin bloque un compte qui est déjà connecté ?**
    À sa page suivante, `exigerConnexion()` relit le compte en base, voit `bloque`, ferme la session et le renvoie vers la connexion. Un changement de rôle s'applique de la même façon.

13. **Pourquoi un admin ne peut-il pas se supprimer ni se bloquer ?**
    Pour ne pas perdre l'accès au Back office. Plus largement, `estDernierAdmin()` empêche de supprimer, bloquer ou rétrograder le dernier admin actif.

14. **Comment `Update()` sait-il s'il doit changer le mot de passe ?**
    Si `getMotDePasse()` est vide, la requête ne touche pas à la colonne `mot_de_passe`. Sinon, il ajoute `, mot_de_passe = :mot_de_passe` au `SET`. La vue envoie le mot de passe déjà haché, ou une chaîne vide.

15. **Pourquoi la suppression et le blocage se font-ils en POST et pas avec un lien ?**
    Un lien GET peut être déclenché par une simple image ou un clic piégé. En POST avec un jeton, seule l'action volontaire de l'admin sur notre propre page est acceptée. `utilisateur-supprimer.php` ouvert en GET renvoie 403.

---

# Explication du code - Accessibilité, sponsoring et dons (fonctionnalités avancées)

Même principe que le module utilisateur : les **modèles** transportent les données (getters / setters),
les **contrôleurs** contiennent toutes les requêtes SQL (`prepare` puis `execute`), les **vues** affichent.
Les vues ne font jamais de SQL.

## 5. Accessibilité

### Barre d'accessibilité

- **Fichiers** : `FrontOffice/includes/footer.php` (le HTML du bouton ♿ et du panneau), `assets/js/accessibilite.js`,
  `FrontOffice/accessibilite-enregistrer.php`, `ProfilAccessibiliteController::enregistrerPreferences()` et `validerPreferences()`.
- **Idée** : chaque option est une classe CSS posée sur `<html>` (`contraste-fort`, `police-dyslexie`, `grand-curseur`...).
  Le CSS de `vivora.css` fait le reste. Changer une option = ajouter ou enlever une classe.
- **Visiteur** : `accessibilite.js` est chargé dans le `<head>`. Il lit tout de suite `localStorage` et pose les classes
  avant que la page s'affiche (pas de « flash » de la page normale).
- **Utilisateur connecté** : `header.php` met `data-connecte="1"` sur `<html>` et le jeton CSRF dans `<meta name="jeton">`.
  À chaque clic, `fetch()` envoie un POST à `accessibilite-enregistrer.php` avec le jeton. Cette page vérifie la connexion,
  le jeton (`verifierFormulaire()`), les valeurs (liste blanche), enregistre dans `profil_accessibilite`
  et met la session à jour avec `majAccessibilite()`. Elle répond en JSON. Les besoins (visuel, moteur, auditif) ne sont pas touchés.
- **A− / A+** : trois niveaux (`normal`, `grand`, `tres-grand`), les mêmes que dans Mon profil.

### Lecture vocale

- **Fichiers** : `includes/lecture-vocale.php` (les 4 boutons), `assets/js/lecture-vocale.js`.
- La page dit quelles zones lire avec `data-cible` (des `id` séparés par des espaces).
- Le script copie ces zones, enlève les boutons et les icônes (`aria-hidden`), garde le texte, le découpe en phrases
  (Chrome coupe les textes trop longs), puis crée un `SpeechSynthesisUtterance` par morceau avec `lang = 'fr-FR'`.
- Pause, Reprendre et Stop appellent `speechSynthesis.pause()`, `resume()` et `cancel()`. Les boutons s'activent selon l'état.

### Navigation clavier

- Lien « Aller au contenu » caché hors de l'écran, qui apparaît à la première tabulation et envoie le focus sur `<main id="contenu">`.
- `:focus-visible` dessine un contour orange épais sur tout élément atteint au clavier.
- Les icônes décoratives ont `aria-hidden="true"` ; un bouton qui ne contient qu'une icône a un `aria-label`.
- Le menu mobile (une balise `<i>`) a `role="button"`, `tabindex="0"`, et `accessibilite.js` le déclenche avec Entrée ou Espace.

### Score d'accessibilité et partenaires adaptés

- 5 colonnes `TINYINT` dans `partenaire`. `PartenaireController::scoreAccessibilite()` additionne les 5 valeurs (0 ou 1) : score sur 5.
  `etoiles()` transforme le score en ★ et ☆. Le `aria-label` dit « Score d'accessibilité : 4 sur 5 ».
- Filtre fauteuil : `readPartenairesActifs($type, true)` ajoute `AND rampe_acces = 1 AND ascenseur = 1`.
- `correspondAuProfil($p, $profil)` : besoin moteur → rampe et ascenseur ; besoin auditif → langue des signes.
  `partenaires.php` trie avec `usort` pour mettre ces partenaires en premier et leur ajoute un badge.

## 6. Sponsoring et publicités

- **Niveaux** : `ORDER BY FIELD(niveau_sponsor, 'or', 'argent', 'bronze', 'aucun')` met Or en premier.
  `includes/badge-sponsor.php` affiche le badge 🥇 / 🥈 / 🥉.
- **Carrousel** : le HTML Swiper contient sa configuration en JSON (`.swiper-config`) ; `main.js` de Medilab crée le carrousel.
  `carrousel.js` ajoute le bouton Pause et arrête le défilement si l'utilisateur préfère moins d'animations.
- **Vues** : après `readPublicitesActives()`, la page appelle `ajouterVues()` (un `UPDATE ... SET vues = vues + 1` par publicité).
- **Clics** : le lien pointe vers `pub-clic.php?id=X`. La page lit l'id avec `FILTER_VALIDATE_INT`, vérifie avec
  `getPubliciteAffichable()` que la publicité est active et dans ses dates, vérifie le lien avec `lienValide()`
  (URL valide qui commence par http:// ou https://), fait `ajouterClic()` puis `header('Location: ...')`.
- **Taux de clic** : calculé en SQL, `clics * 100 / NULLIF(vues, 0)` (`NULLIF` évite la division par zéro).
  Le tri par performance utilise la liste blanche `PubliciteController::TRIS`.
- **Expiration** : le site n'affiche que `CURDATE() BETWEEN date_debut AND date_fin`. En Back office, `estExpiree()` compare
  `date_fin` à la date du jour. `bientotExpirees(7)` alimente l'alerte du tableau de bord.

## 7. Dons

### Campagnes

- `models/Campagne.php` et `controllers/CampagneController.php` (CRUD complet, `valider()`, `progression()`, `joursRestants()`).
- Le montant collecté est calculé dans la requête :
  `SUM(CASE WHEN d.statut = 'valide' AND d.type_don = 'financier' THEN d.montant ELSE 0 END)` avec un `LEFT JOIN don`.
  `progression()` donne le pourcentage (100 au maximum pour la barre).
- « Contribuer » ouvre `faire-don.php?campagne=X` : la page vérifie que la campagne est en cours, puis pré-remplit
  le partenaire, la campagne et le type financier. À l'envoi, le PHP vérifie que la campagne est en cours et qu'elle
  appartient au partenaire choisi (le JavaScript sélectionne le bon partenaire automatiquement).
- **Besoins urgents** : `readCampagnesEnCours(true)` ne garde que `urgence = 1` ; l'accueil affiche le bandeau rouge.

### Badges et don de sang

- `DonController::statistiquesDonateur()` compte en une requête : le nombre de dons acceptés
  (financier validé, physique validé ou reçu), le total financier validé, les dons de sang et les services bénévoles.
- `badges()` compare ces chiffres aux seuils de `NIVEAUX_DONATEUR`. `prochainBadge()` calcule la progression
  (la meilleure des deux : nombre de dons ou montant) et le texte « Encore 3 don(s) ou 50,00 DT pour le badge Or ».
- `prochainDonSang()` prend la date du dernier don de sang accepté et ajoute 3 mois (`modify('+3 months')`).
  Dans `faire-don.php`, une date de disponibilité plus tôt est refusée en PHP ; en JavaScript, la règle `datefuture`
  lit `data-apres` sur le champ et affiche le même message.

### Reçu et QR code

- `recu-don.php` : `exigerConnexion()`, puis on vérifie que le don appartient à l'utilisateur **ou** qu'il est admin, sinon 403.
- `numeroRecu()` : `VIV-` + année du don + id sur 5 chiffres (`str_pad`).
- Le bouton « Imprimer / PDF » appelle `window.print()`. Le CSS `@media print` cache le menu, le pied de page, les boutons
  et la barre ♿, et force le noir sur blanc (même en contraste fort). Dans la fenêtre d'impression, on choisit « Enregistrer en PDF ».
- `recu.js` crée le QR code avec la bibliothèque qrcodejs (chargée depuis cdnjs avec `integrity`) : il contient l'adresse du reçu.

### Notifications

- `don-statut.php` : après `changerStatut()`, si le statut a vraiment changé et devient validé, refusé ou reçu,
  `messageStatutDon()` écrit la phrase et `NotificationController::Create()` l'enregistre pour le donateur.
- `header.php` appelle `compterNonLues()` pour la pastille de la cloche 🔔.
- `mes-notifications.php` : « Tout marquer comme lu » est un formulaire POST avec jeton → `marquerToutLu()`
  (`UPDATE ... SET lu = 1 WHERE utilisateur_id = :id`, donc seulement ses propres notifications).

## 8. Tableau de bord et export

- `dashboard.php` prépare un tableau `$graphiques` (titre, libellés, valeurs, unité). Il est passé au JavaScript avec
  `json_encode(..., JSON_HEX_TAG | ...)` dans une balise `<script type="application/json">`, ce qui évite qu'un nom de
  partenaire contenant `</script>` casse la page.
- `graphiques.js` lit ce JSON et crée un graphique en barres Chart.js par canvas. Une seule couleur (une seule série par graphique),
  infobulles en français, et sous chaque graphique un tableau « Voir les données du graphique » pour les lecteurs d'écran.
- `donsParMois(6)` prépare les 6 derniers mois à 0, puis remplit avec un `GROUP BY DATE_FORMAT(date_don, '%Y-%m')` :
  un mois sans don apparaît quand même.
- **Export PDF** : `includes/filtres-dons.php` lit et vérifie les filtres (utilisé par la liste ET par
  `dons-export-pdf.php`, donc les mêmes résultats). `ExportPdfService::liste()` génère le tableau en paysage,
  plafonne l'export à 1000 lignes et ajoute un QR code signé pour `verifier-export.php`.

## 9. Questions de tuteur (fonctionnalités avancées)

1. **Comment la barre d'accessibilité garde-t-elle les choix d'un visiteur, et ceux d'un utilisateur connecté ?**
   Visiteur : dans `localStorage`, relu par `accessibilite.js` dans le `<head>` de chaque page. Connecté : un `fetch` POST vers
   `accessibilite-enregistrer.php` enregistre dans `profil_accessibilite` ; ensuite c'est PHP (`classesAccessibilite()`) qui pose
   les classes sur `<html>`, donc les choix suivent l'utilisateur sur n'importe quel ordinateur.

2. **Le `fetch` de la barre est-il protégé contre le CSRF ?**
   Oui. Le jeton de session est dans `<meta name="jeton">` ; le script l'envoie dans le POST et la page appelle
   `verifierFormulaire()`. Sans jeton valide : erreur 403. Les valeurs sont aussi vérifiées par liste blanche (`validerPreferences()`).

3. **Comment marche la lecture vocale, et pourquoi découper le texte ?**
   Elle utilise `speechSynthesis`, intégré au navigateur, avec `lang = 'fr-FR'`. Chrome arrête les textes trop longs au bout de
   quelques secondes, donc on envoie une phrase (ou un petit groupe de phrases) à la fois ; le navigateur les lit à la suite.

4. **Comment est calculé le score d'accessibilité et que fait le filtre fauteuil ?**
   Chaque critère vaut 0 ou 1 ; on additionne les 5 colonnes, ce qui donne une note sur 5 affichée en étoiles.
   Le filtre ajoute `AND rampe_acces = 1 AND ascenseur = 1` à la requête préparée.

5. **Pourquoi passer par `pub-clic.php` au lieu de mettre le lien directement ?**
   Pour compter le clic côté serveur avant de rediriger. La page vérifie que l'id est un entier, que la publicité est affichable
   et que le lien est une vraie URL http/https : on ne peut pas s'en servir pour rediriger vers n'importe quel site ni vers `javascript:`.

6. **Comment calcule-t-on le taux de clic sans diviser par zéro ?**
   En SQL : `clics * 100 / NULLIF(vues, 0)`. Si `vues` vaut 0, `NULLIF` donne `NULL`, la division donne `NULL`
   et `COALESCE(..., 0)` affiche 0 %.

7. **Comment la barre de progression d'une campagne est-elle calculée ?**
   La requête fait un `LEFT JOIN` entre `campagne` et `don`, et additionne seulement les dons financiers validés de la campagne.
   `progression()` divise par l'objectif et multiplie par 100 (plafonné à 100). Un don en attente ou physique ne compte pas.

8. **Comment empêche-t-on un 2e don de sang trop tôt ?**
   `prochainDonSang()` prend la date du dernier don de sang validé ou reçu et ajoute 3 mois. En PHP, `faire-don.php` refuse une
   date de disponibilité plus tôt ; en JavaScript, le champ porte `data-apres` et `validation.js` bloque l'envoi avec le même message.
   Le PHP reste la vraie protection.

9. **Qui peut voir un reçu, et pourquoi tester l'id ne suffit pas ?**
   Seulement le donateur ou un admin. Un utilisateur peut changer `?id=` dans l'URL ; la page compare donc
   `utilisateur_id` du don à `$_SESSION['user']['id']` (ou vérifie `estAdmin()`) et renvoie 403 sinon.

10. **Pourquoi protéger l'export CSV, et comment ?**
    L'export est réservé à l'admin (`exigerAdmin()`), et les filtres passent par une liste blanche. Un message de don comme
    `=HYPERLINK(...)` serait exécuté comme une formule par Excel : `protegerCsv()` ajoute une apostrophe devant les cellules
    qui commencent par `=`, `+`, `-` ou `@`, et Excel les affiche comme du texte.
# Explication du code - Sécurité du compte et gestion admin (fonctionnalités avancées)

Même principe que le reste du module : les contrôleurs font les requêtes préparées, les vues affichent.
Les tables techniques (jetons, tentatives, historique) n'ont pas de modèle : seul le contrôleur s'en sert.
Le journal d'audit a un modèle `JournalAdmin` car on y crée des entrées depuis plusieurs pages.

## 10. Jetons envoyés par e-mail (mot de passe oublié, vérification)

- **Fichiers** : `controllers/JetonController.php`, `controllers/EmailController.php`, `FrontOffice/mot-de-passe-oublie.php`,
  `reinitialiser-mdp.php`, `verifier-email.php`, `renvoyer-verification.php`, `includes/verification-email.php`.
- `JetonController::creer($table, $id, $minutes)` fabrique `bin2hex(random_bytes(32))` (64 caractères imprévisibles),
  enregistre seulement `hash('sha256', $jeton)` avec la date d'expiration, et renvoie le jeton en clair pour le lien.
  Les anciens jetons de l'utilisateur passent à `utilise = 1` : un seul lien valable à la fois.
- `trouverValide($table, $jeton)` refuse tout ce qui n'a pas la forme de 64 caractères hexadécimaux, puis cherche
  le hash avec `utilise = 0 AND expire_le > NOW()`.
- `mot-de-passe-oublie.php` affiche toujours le même message : un pirate ne peut pas savoir si une adresse a un compte.
- `reinitialiser-mdp.php` garde le jeton dans un champ caché, vérifie le jeton CSRF, applique `validerMotDePasse()`,
  enregistre `password_hash`, marque le jeton utilisé et supprime les jetons « se souvenir de moi ».
- `EmailController` envoie avec PHPMailer en SMTP. Sans `config-mail.php`, il range le lien dans
  `$_SESSION['lien_demo']` et `header.php` l'affiche dans l'alerte « Mode démo ».
  Les liens sont construits avec `url_site` de la configuration, pas avec l'en-tête `Host`.

## 11. Vérification de l'e-mail

- Colonne `email_verifie` (0 à l'inscription, 1 pour les comptes de test et ceux créés par l'admin).
- `inscription.php` appelle `envoyerLienVerification()` (jeton de 24 h). `verifier-email.php` met `email_verifie = 1`.
- `connexion.php` : après le bon mot de passe, si l'adresse n'est pas vérifiée, refus + formulaire « Renvoyer le lien »
  (POST + jeton vers `renvoyer-verification.php`, qui répond toujours la même phrase).

## 12. Protection contre la force brute

- `controllers/ConnexionController.php` et la table `tentative_connexion` (une ligne par essai, réussi ou non).
- `nombreEchecs($email, $ip)` compte les échecs des 15 dernières minutes depuis la dernière réussite,
  pour l'e-mail et pour l'IP, et garde le plus grand.
- `minutesBlocage()` : à 5 échecs, la connexion est bloquée jusqu'à ce que le 5e échec le plus récent ait 15 minutes.
  Pendant le blocage, `connexion.php` ne vérifie même pas le mot de passe.
- Captcha : à partir de 3 échecs, `nouveauCaptcha()` garde deux nombres dans `$_SESSION['captcha']`.
  `verifierCaptcha()` compare la réponse puis supprime le captcha : une réponse ne sert qu'une fois.
  Un mauvais captcha compte comme un échec.

## 13. « Se souvenir de moi »

- Table `jeton_connexion` : `selecteur` (pour retrouver la ligne), `validateur_hash` (hash du secret), `expire_le`.
- À la connexion avec la case cochée, `creerJetonSouvenir()` envoie le cookie `vivora_souvenir = sélecteur:validateur`
  (HttpOnly, SameSite=Lax, 30 jours).
- `session.php` : s'il n'y a pas d'utilisateur en session mais un cookie, `connecterParCookie()` cherche le sélecteur,
  compare le hash du validateur avec `hash_equals`, vérifie que le compte est actif et vérifié, supprime l'ancien jeton
  et en crée un nouveau (rotation), puis `ouvrirSession()` fait `session_regenerate_id(true)`.
- `deconnexion.php` appelle `oublierCetAppareil()`. Changer ou réinitialiser son mot de passe appelle
  `supprimerJetonsUtilisateur()`. « Déconnecter mes autres appareils » supprime tous les jetons sauf celui de l'appareil actuel.

## 14. Historique des connexions

- `ouvrirSession()` appelle `enregistrerConnexion()` : date, `$_SERVER['REMOTE_ADDR']` et `navigateurSimplifie()`,
  qui cherche des mots dans le User-Agent (`Edg/` avant `Chrome/`, car le User-Agent d'Edge contient aussi « Chrome »).
- `readHistorique($id, 10)` alimente l'onglet « Sécurité du compte » de Mon profil et la fiche admin.

## 15. Force du mot de passe

- `assets/js/mot-de-passe.js` agit sur tous les `input[type=password]` (bouton 👁) et sur ceux qui ont `data-force`
  (barre et règles). Un point par critère (8 caractères, 12 caractères, majuscules et minuscules, chiffre, symbole) ;
  tant qu'une règle obligatoire manque, le niveau reste « Faible ». Le texte du niveau est dans une zone `aria-live`.

## 16. Photo de profil

- `UtilisateurController::uploadPhoto()` : erreur d'envoi, taille (2 Mo), type réel lu dans le fichier avec `finfo`
  (le nom ne compte pas), `getimagesize()` (une vraie image), extension autorisée, nom généré `profil_xxxx.jpg`,
  `move_uploaded_file`. `changerPhoto()` met à jour la base et supprime l'ancien fichier.
- `uploads/profils/.htaccess` refuse d'exécuter un script, même s'il arrivait à passer.
- `views/avatar.php` : `afficherAvatar()` affiche la photo, ou un rond coloré avec les initiales.
- `assets/js/photo.js` : aperçu avec `URL.createObjectURL` avant l'envoi ; `validation.js` vérifie extension et taille.

## 17. Gestion admin avancée

- `includes/filtres-utilisateurs.php` lit les filtres (liste blanche) et calcule la pagination ; il sert à la liste,
  à la recherche AJAX et à l'export, qui donnent donc toujours les mêmes résultats.
- `rechercherUtilisateurs(..., $page, $parPage)` ajoute `LIMIT :limite OFFSET :decalage` (entiers liés avec `PDO::PARAM_INT`) ;
  `compterRecherche()` donne le total pour le nombre de pages.
- Recherche en direct : `recherche-utilisateurs.js` attend 300 ms après la dernière touche, puis `fetch('utilisateurs-recherche.php?...')`.
  La page PHP (admin seulement) produit les lignes avec le même fichier `lignes-utilisateurs.php` (donc `htmlspecialchars`)
  et renvoie du JSON. Le script remplace le `<tbody>` et la pagination, et met à jour l'adresse avec `history.replaceState`.
- Actions groupées : les cases sont liées au formulaire `actions-groupees` par l'attribut `form` (on ne peut pas mettre
  un formulaire dans un autre). `utilisateurs-groupe.php` vérifie le jeton, l'action et chaque compte (jamais le sien,
  jamais le dernier admin) et écrit une ligne de journal par compte.
- Export PDF : `utilisateurs-export-pdf.php` reprend les filtres GET, exporte uniquement les colonnes d'identité,
  de statut et les besoins d'accessibilité, puis signe un QR de vérification sans inclure de donnée biométrique.
- Journal d'audit : `JournalController::ajouter()` après chaque action réussie ; `journal.php` filtre par action et par période.
- Tableau de bord : `inscriptionsParMois(6)` (les mois sans inscription valent 0) et `repartitionComptes()`,
  dessinés par `graphiques.js` (le même fichier que pour les graphiques des dons).

## 18. Questions de tuteur (sécurité du compte et gestion admin)

1. **Pourquoi enregistrer le hash du jeton et pas le jeton lui-même ?**
   Si la base fuit, le pirate ne voit que des hash SHA-256 : il ne peut pas reconstruire un lien valable. Le jeton en clair
   n'existe que dans l'e-mail. Comme il fait 64 caractères aléatoires, on ne peut pas non plus le deviner.

2. **Pourquoi « mot de passe oublié » affiche-t-il toujours le même message ?**
   Sinon, un pirate pourrait tester des adresses et savoir lesquelles ont un compte (énumération des comptes),
   puis s'attaquer à ces comptes.

3. **Comment le lien de réinitialisation devient-il inutilisable ?**
   De trois façons : il expire (`expire_le` à 1 heure), il est marqué `utilise = 1` après usage, et une nouvelle demande
   annule les anciens liens. `trouverValide()` vérifie les trois conditions dans la même requête.

4. **Comment fonctionne la protection contre la force brute ?**
   Chaque essai est enregistré avec l'e-mail et l'IP. Après 5 échecs en 15 minutes pour l'un ou l'autre, `connexion.php`
   refuse sans vérifier le mot de passe et affiche le temps restant. Dès 3 échecs, un captcha (addition en session) est demandé.
   Compter par e-mail protège un compte ; compter par IP freine quelqu'un qui essaie beaucoup de comptes.

5. **Pourquoi le captcha est-il supprimé de la session après une vérification ?**
   Pour qu'une réponse ne serve qu'une fois. Sinon, un robot pourrait résoudre l'addition une fois et rejouer la même
   réponse pour tous ses essais.

6. **Qu'est-ce que la méthode sélecteur:validateur du « se souvenir de moi » ?**
   Le cookie contient deux parties. Le sélecteur sert à retrouver la ligne en base. Le validateur est le secret : en base,
   il n'y a que son hash, comparé avec `hash_equals` (temps constant). Un vol de la base ne permet donc pas de fabriquer un cookie.
   On remplace le jeton à chaque utilisation, et un compte bloqué ou un cookie faux est refusé.

7. **Pourquoi `session_regenerate_id(true)` lors de la reconnexion automatique ?**
   Comme à la connexion normale : l'utilisateur change de niveau de droits, donc il reçoit un nouvel identifiant de session.
   Un identifiant connu d'un pirate avant (fixation de session) ne sert plus à rien.

8. **Comment la recherche en direct fonctionne-t-elle, et pourquoi n'y a-t-il pas de risque XSS ?**
   À chaque saisie, le JavaScript fait un `fetch` vers `utilisateurs-recherche.php`, qui vérifie `exigerAdmin()`, exécute une requête
   préparée et renvoie du JSON. Les lignes du tableau dans ce JSON sont fabriquées par le même fichier PHP que la page,
   avec `htmlspecialchars` : un nom comme `<img onerror=...>` arrive sous forme de texte `&lt;img ...&gt;`.

9. **Comment un fichier PHP renommé en .png est-il refusé ?**
   On ne se fie pas au nom. `finfo` lit le début du fichier et voit `text/x-php`, pas `image/png` ; `getimagesize` échoue aussi.
   Le fichier n'est jamais enregistré. Même un fichier qui passerait ne serait pas exécuté : le nom est généré avec une extension
   d'image, et le `.htaccess` du dossier refuse les scripts.

10. **À quoi sert le journal d'audit, et pourquoi stocker une description en texte ?**
    Il garde la trace de qui a fait quoi et quand (ajout, blocage, suppression, rôle, export) : utile en cas d'erreur ou d'abus d'un admin.
    La description (nom et e-mail) est copiée en texte, car après une suppression le compte n'existe plus en base : le journal
    doit rester lisible. `admin_id` passe à `NULL` si l'admin lui-même est supprimé (`ON DELETE SET NULL`).

## 19. SMS, Face ID et facture PDF

- `lib/SmsService.php` valide les numéros tunisiens sur 8 chiffres puis ajoute `+216`. Sans `config-sms.php` actif, le message est écrit dans `logs/sms.log`. En mode réel, Twilio reçoit les informations via cURL. Un échec ne bloque jamais l'enregistrement ou le changement de statut d'un don.
- Les filtres Front office utilisent des clauses PDO supplémentaires uniquement pour les valeurs autorisées. Les statistiques des dons restent calculées sur tous les dons de l'utilisateur, pas sur la liste filtrée.
- `lib/FaceService.php` compare localement descripteurs faciaux calculés dans le navigateur avec face-api.js et les modèles hébergés dans `views/FrontOffice/assets/face/`. Les trois empreintes enregistrées sont stockées en JSON dans MySQL; aucune image n'est envoyée ou sauvegardée. L'enregistrement exige mot de passe, consentement, un visage unique et un clignement. Il n'y a ni fournisseur distant ni clé.
- La connexion faciale utilise un défi de session à usage unique, valable deux minutes, ainsi que `tentative_connexion`, le blocage de 15 minutes, `historique_connexion` et `session_regenerate_id()`. Tous les échecs d'authentification affichent le même message. Les comptes admin doivent utiliser leur mot de passe. Le clignement est une vérification de présence simple, pas une garantie contre les photos ou vidéos.
- `lib/PdfService.php` et `lib/QrService.php` utilisent Dompdf et Endroid. `don-facture-pdf.php` vérifie le statut, génère `FAC-ANNÉE-ID` et signe l'identifiant du don avec HMAC-SHA256. `verifier-facture.php` compare la signature en temps constant avec `hash_equals()` sans afficher l'e-mail ou le téléphone.
