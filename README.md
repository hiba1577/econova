# Vivora - Module 1 : Utilisateurs, partenariats et dons

Groupe Econova - 2A9 - Esprit 2026-2027
Thème : Santé et bien-être inclusif
Responsable du module : Hiba Sakka

## Site complet : tous les modules intégrés

| Module | Thème | Responsable | Pages principales |
|--------|-------|-------------|-------------------|
| 1 | Utilisateurs, profils d'accessibilité, sécurité | Hiba Sakka | `connexion.php`, `inscription.php`, `mon-profil.php`, `utilisateurs-liste.php` |
| 2 | Activités adaptées | Zeineb Chebbi | `activites.php`, `programme-semaine.php`, `activites-liste.php`, `categories-liste.php` |
| 3 | Partenariats et dons | Hiba Sakka | `partenaires.php`, `faire-don.php`, `partenaires-liste.php`, `dons-liste.php` |
| 4 | Lieux et événements | (voir dépôt) | `lieux.php`, `evenements.php`, `lieux-liste.php`, `evenements-liste.php` |
| 5 | Communauté (articles, commentaires, modération) | Skander | `articles.php`, `mes-articles.php`, `articles-liste.php`, `moderer-contenus.php` |
| Rendez-vous | à ajouter (module en cours) | - | voir `docs/INTEGRATION.md`, section « Ajouter le module Rendez-vous » |

**Installation rapide (XAMPP)** : copier le dossier dans `htdocs`, importer `database/vivora_complet.sql`
dans phpMyAdmin, copier chaque `config-*.exemple.php` en `config-*.php`, puis ouvrir
`http://localhost/vivora/views/FrontOffice/index.php`. Détails et comptes de test : `docs/INTEGRATION.md`.

Vivora (vie + vitalité) est une plateforme de santé et de bien-être accessible à tous.
Ce module gère les comptes utilisateurs et leur profil d'accessibilité, les partenaires
(associations, cliniques, pharmacies, sponsors), leurs publicités et les dons.

Le projet est écrit en PHP 8 avec PDO et MySQL, en architecture MVC, sans framework.

- Front office : template **Medilab** (`views/FrontOffice/`)
- Back office : template **AdminLTE 4** (`views/BackOffice/`)

## Fonctionnalités

### Front office

| Page | Rôle |
|------|------|
| `index.php` | Accueil : bandeau rouge des besoins urgents, carrousel des publicités actives triées par niveau de sponsor, section « Nos sponsors », lecture vocale |
| `inscription.php` | Création du compte et du profil d'accessibilité (le rôle est toujours `utilisateur`), indicateur de force du mot de passe, puis envoi du lien d'activation |
| `verifier-email.php` | Lien d'activation reçu par e-mail (valable 24 h, une seule fois) |
| `renvoyer-verification.php` | Bouton « Renvoyer le lien » (POST + jeton) |
| `connexion.php` | Connexion : compte bloqué ou e-mail non vérifié refusé, protection contre la force brute (captcha après 3 échecs, blocage après 5), case « Se souvenir de moi ». L'admin est redirigé vers le Back office |
| `mot-de-passe-oublie.php` | Demande d'un lien de réinitialisation (message toujours identique) |
| `reinitialiser-mdp.php` | Nouveau mot de passe avec le lien reçu (valable 1 h, une seule fois) |
| `deconnexion.php` | Déconnexion (avec jeton) : supprime aussi le jeton « se souvenir de moi » de l'appareil |
| `mon-profil.php` | Onglet « Mon compte » : badges de donateur, photo de profil, informations, mot de passe, profil d'accessibilité, suppression du compte. Onglet « Sécurité du compte » : 10 dernières connexions et « Déconnecter mes autres appareils » |
| `partenaires.php` | Partenaires actifs (sponsors Or en premier), filtre par type, filtre « accessibles en fauteuil », score d'accessibilité en étoiles, partenaires adaptés aux besoins de l'utilisateur mis en avant |
| `partenaire-detail.php` | Fiche d'un partenaire : score et critères d'accessibilité, badge sponsor, ses publicités, lecture vocale et bouton « Faire un don » |
| `campagnes.php` | Campagnes de dons en cours : barre de progression, jours restants, bouton « Contribuer » |
| `faire-don.php` | Don financier ou physique (utilisateur connecté), rattaché ou non à une campagne, délai de 3 mois entre deux dons de sang, récapitulatif avec lecture vocale |
| `mes-dons.php` | Historique de ses propres dons avec leur statut, lien vers le reçu, badges et date du prochain don de sang |
| `recu-don.php` | Reçu d'un don (donateur ou admin seulement) : numéro VIV-ANNÉE-ID, impression / PDF, QR code |
| `mes-notifications.php` | Notifications sur ses dons, « Tout marquer comme lu » |
| `pub-clic.php` | Compte le clic sur une publicité puis redirige vers son lien |
| `accessibilite-enregistrer.php` | Reçoit (fetch POST + jeton) les choix de la barre d'accessibilité d'un utilisateur connecté |

Les préférences d'accessibilité s'appliquent à tout le site grâce à des classes posées sur la balise `<html>` :
`texte-grand`, `texte-tres-grand`, `contraste-fort`, `lecture-facile`, `police-dyslexie`, `surligner-liens` et `grand-curseur`.

### Back office (rôle admin)

| Groupe | Pages |
|--------|-------|
| Tableau de bord | `dashboard.php` : utilisateurs, comptes bloqués et non vérifiés, partenaires, publicités actives, total des dons validés, dons en attente, derniers dons, alerte des publicités qui expirent dans moins de 7 jours, 7 graphiques Chart.js (inscriptions par mois, répartition des comptes et 5 graphiques des dons) |
| Utilisateurs | `utilisateurs-liste.php` (jointure avec le profil, recherche en direct AJAX, filtres par rôle, statut et e-mail non vérifié, tri, pagination de 10, actions groupées, export PDF), `utilisateurs-recherche.php` (JSON), `utilisateurs-groupe.php`, `utilisateurs-export-pdf.php`, `utilisateur-ajout.php`, `utilisateur-modifier.php`, `utilisateur-detail.php` (photo, profil, historique de connexion, dons), `utilisateur-supprimer.php`, `utilisateur-statut.php`, `utilisateur-role.php`, `utilisateurs-par-besoin.php` (INNER JOIN), `journal.php` (journal d'audit) |
| Partenariats | `partenaires-liste.php` (export PDF avec détails, accessibilité et agrégats des dons), `partenaires-export-pdf.php`, `partenaire-ajout.php`, `partenaire-modifier.php`, `partenaire-detail.php` (avec ses publicités et ses dons), `partenaire-supprimer.php`, `publicites-liste.php`, `publicite-ajout.php`, `publicite-modifier.php`, `publicite-supprimer.php`, `publicite-statut.php` (activer / désactiver). Partenaire : niveau de sponsor et 5 critères d'accessibilité. Publicités : vues, clics, taux de clic, tri par performance, badge « Expirée » |
| Dons | `dons-liste.php` (filtre par type, catégorie, statut, partenaire et campagne, bouton « Exporter en PDF »), `dons-export-pdf.php`, `don-detail.php` (lien vers le reçu), `don-statut.php` (valider, refuser, marquer comme reçu + notification au donateur), `don-supprimer.php`, `dons-par-partenaire.php` (total par partenaire) |
| Campagnes | `campagnes-liste.php` (progression, jours restants, urgence), `campagne-ajout.php`, `campagne-modifier.php`, `campagne-supprimer.php` |

Chaque action d'un admin sur un compte (ajout, modification, suppression, blocage, déblocage, rôle, export) est inscrite dans le journal d'audit.

Upload d'images (publicités et logos) dans `uploads/` : jpg, png ou webp uniquement
(extension et type MIME réel vérifiés), 2 Mo maximum, nom de fichier généré au hasard.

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

## Entités et relations

| Table | Champs |
|-------|--------|
| `utilisateur` | id, nom, prenom, email (UNIQUE), mot_de_passe, telephone, role (utilisateur, admin), statut (actif, bloque), date_inscription, email_verifie, photo |
| `profil_accessibilite` | id, user_id (UNIQUE, FK), besoin_visuel, besoin_moteur, besoin_auditif, taille_texte (normal, grand, tres-grand), contraste_fort, lecture_facile, police_dyslexie, surligner_liens, grand_curseur |
| `partenaire` | id, nom, type (association, clinique, pharmacie, sponsor), email, telephone, adresse, description, logo, statut (actif, inactif), date_debut, rampe_acces, ascenseur, parking_handicap, toilettes_adaptees, langue_des_signes, niveau_sponsor (aucun, bronze, argent, or) |
| `publicite` | id, partenaire_id (FK), titre, description, image, lien, date_debut, date_fin, statut (active, inactive), vues, clics |
| `campagne` | id, partenaire_id (FK), titre, description, objectif_montant, date_debut, date_fin, statut (active, inactive), urgence |
| `don` | id, utilisateur_id (FK), partenaire_id (FK), campagne_id (FK, NULL si pas de campagne), type_don (financier, physique), montant (NULL pour un don physique), date_don, moyen_paiement (carte, virement, especes, NULL pour un don physique), message, statut (en_attente, valide, refuse, recu) |
| `don_physique` | id, don_id (UNIQUE, FK), categorie (sang, equipement, medicament, service, autre), puis les champs de chaque catégorie (voir « Dons physiques ») |
| `notification` | id, utilisateur_id (FK), message, lu, date_creation |
| `reinitialisation_mdp`, `verification_email` | id, utilisateur_id (FK), token_hash (SHA-256), expire_le, utilise |
| `tentative_connexion` | id, email, ip, date_tentative, reussie |
| `jeton_connexion` | id, utilisateur_id (FK), selecteur, validateur_hash, expire_le |
| `historique_connexion` | id, utilisateur_id (FK), date_connexion, ip, navigateur |
| `journal_admin` | id, admin_id (FK, NULL si l'admin est supprimé), action, cible_id, details, date_action |

- Utilisateur **1 - 1** ProfilAccessibilite (`ON DELETE CASCADE`)
- Don **1 - 0..1** DonPhysique, composition (`ON DELETE CASCADE`)
- Partenaire **1 - n** Publicite (`ON DELETE CASCADE`)
- Partenaire **1 - n** Campagne (`ON DELETE CASCADE`)
- Partenaire **1 - n** Don (`ON DELETE CASCADE`)
- Campagne **0..1 - n** Don (`ON DELETE SET NULL` : supprimer une campagne garde ses dons)
- Utilisateur **1 - n** Don (`ON DELETE SET NULL` : le don reste dans l'historique du partenaire si le compte est supprimé)
- Utilisateur **1 - n** Notification (`ON DELETE CASCADE`)
- Utilisateur **1 - n** jetons (réinitialisation, vérification, « se souvenir de moi ») et historique de connexion (`ON DELETE CASCADE`)
- Utilisateur (admin) **1 - n** JournalAdmin (`ON DELETE SET NULL` : le journal reste lisible)

Les diagrammes sont dans `docs/` :

- `docs/cas-utilisation.puml` : diagramme de cas d'utilisation
- `docs/diagramme-classes.puml` : diagramme de classes

Pour obtenir les images PNG, ouvrir les fichiers avec l'extension PlantUML de VS Code
(clic droit, « Export Current Diagram ») ou avec `java -jar plantuml.jar docs/*.puml`.

## SMS, Face ID et facture PDF

Installer les dépendances après avoir activé les extensions `gd` et `zip` dans XAMPP :

```bash
C:\xampp\php\php.exe C:\xampp\php\composer.phar install
```

- Copier `config-sms.exemple.php` vers `config-sms.php` (ignoré par Git). Tant que `actif` vaut `false`, les SMS sont écrits dans `logs/sms.log`.
- Importer `database/faceid.sql` puis `database/faceid-local.sql` dans MySQL. Face ID s'exécute localement avec face-api.js et ses modèles dans `views/FrontOffice/assets/face/`; aucun service externe ni clé n'est utilisé. Activez `actif` et réglez `seuil` dans votre configuration Face ID locale.
- Le navigateur détecte un clignement, puis calcule localement trois empreintes de 128 nombres. Seules ces empreintes sont envoyées et stockées; aucune image ou vidéo ne quitte le navigateur. Les comptes admin ne peuvent pas activer ni utiliser Face ID. Le clignement est un contrôle de présence élémentaire et ne garantit pas une protection contre les attaques par photo ou vidéo; utilisez HTTPS et conservez un mot de passe fort.
- Copier `config-app.exemple.php` vers `config-app.php` (ignoré par Git) et remplacer le secret QR. `url_site` doit pointer vers la racine Vivora pour les QR téléphonés.
- Les factures PDF sont disponibles uniquement pour les dons validés ou reçus. La vérification publique masque les données personnelles inutiles.

## Dons physiques

En plus des dons financiers, un utilisateur connecté peut faire un **don physique** depuis `faire-don.php` :

1. Il choisit le type de don avec deux grandes cartes : « Don financier » ou « Don physique ».
2. Pour un don physique, il choisit une catégorie parmi 5 cartes. Seul le formulaire de cette catégorie s'affiche (en JavaScript). Sans JavaScript, tous les blocs restent visibles et la validation PHP ne vérifie que la catégorie choisie.
3. Après l'envoi, une page de confirmation affiche le récapitulatif du don.

| Catégorie | Champs et règles |
|-----------|------------------|
| Sang | groupe sanguin (A+ à O-), date de disponibilité (aujourd'hui ou plus tard), 3 cases obligatoires : plus de 18 ans, plus de 50 kg, pas de don depuis 3 mois |
| Équipement médical | type (fauteuil roulant, béquilles, déambulateur, lit médicalisé, appareil auditif, lunettes, autre), état (neuf, bon, usagé), quantité de 1 à 20, mode de remise (dépôt ou récupération), adresse obligatoire seulement pour une récupération |
| Médicaments | nom, nombre de boîtes de 1 à 50, date d'expiration au moins 3 mois après aujourd'hui, case obligatoire « Emballage fermé et non entamé » |
| Service de santé bénévole | domaine (médecin, infirmier, kinésithérapeute, psychologue, aide à domicile, accompagnement, transport, autre), au moins un jour disponible, 1 à 100 heures par mois, expérience ou qualifications (10 à 500 caractères) |
| Autre | description obligatoire (10 à 500 caractères) |

- Toutes les catégories ont une zone facultative « Autre type ou article non mentionné » (300 caractères maximum, avec un compteur).
- Le partenaire est obligatoire. Pour le sang et les médicaments, seuls les cliniques et les pharmacies sont acceptées.
- Les champs des autres catégories sont ignorés et enregistrés en `NULL`.
- `DonController::CreatePhysique()` insère le don (`type_don = physique`, `montant = NULL`), puis la ligne `don_physique` avec le `lastInsertId`, dans une transaction PDO (`beginTransaction`, `commit`, `rollBack`).
- La connexion PDO active le mode SQL strict : une valeur hors ENUM ou un NULL interdit provoque une vraie erreur, et donc un `rollBack`.

Côté Back office :

- `dons-liste.php` se filtre par type et par catégorie et affiche une colonne Détail (par exemple « Sang O+ » ou « Fauteuil roulant × 1 (bon état) ») ;
- `don-detail.php` affiche toutes les informations du don (jointure don + don_physique + utilisateur + partenaire), avec les boutons Valider, Refuser et « Marquer comme reçu » (POST + CSRF). « Reçu » est réservé aux dons physiques ;
- le tableau de bord affiche le nombre de dons physiques et leur répartition par catégorie. Le total financier ne compte que les dons financiers validés ;
- la sidebar contient le lien « Dons physiques » (`dons-liste.php?type=physique`).

Les données de test contiennent 2 dons de sang, 2 équipements, 1 lot de médicaments, 1 service bénévole et 1 don « autre ».

## Accessibilité avancée

| Fonctionnalité | Fonctionnement |
|----------------|----------------|
| Barre d'accessibilité | Bouton ♿ en bas à gauche de toutes les pages du Front office (`includes/footer.php`, `assets/js/accessibilite.js`) : A− / A+, contraste fort, lecture facile, police adaptée à la dyslexie (Verdana, espacement des lettres, des mots et des lignes), surligner les liens, curseur agrandi, « Réinitialiser ». Un **visiteur** garde ses choix dans `localStorage` ; un **utilisateur connecté** les enregistre dans `profil_accessibilite` par un `fetch` POST vers `accessibilite-enregistrer.php`, avec le jeton CSRF (balise `<meta name="jeton">`). La touche Échap ferme le panneau. |
| Lecture vocale | Bouton « 🔊 Écouter » sur l'accueil, la fiche d'un partenaire, le récapitulatif d'un don et le reçu (`includes/lecture-vocale.php`, `assets/js/lecture-vocale.js`). `speechSynthesis` du navigateur en `fr-FR`, texte découpé en phrases, boutons Pause, Reprendre et Stop. Aucune bibliothèque. |
| Navigation clavier | Lien « Aller au contenu » (Front et Back office), focus visible (contour orange, jaune en contraste fort), menu mobile utilisable avec Entrée / Espace, `aria-hidden` sur les icônes décoratives, `aria-label` sur les boutons qui ne contiennent qu'une icône, `alt` sur les images. |
| Score d'accessibilité | 5 critères par partenaire (rampe, ascenseur, parking handicapé, toilettes adaptées, langue des signes). Score sur 5 affiché en étoiles (★★★★☆) sur la liste et la fiche. Filtre « Partenaires accessibles en fauteuil » (rampe **et** ascenseur). |
| Partenaires adaptés à mes besoins | Pour un utilisateur connecté, `partenaires.php` affiche d'abord, avec un badge, les partenaires qui correspondent à son profil : besoin moteur → rampe et ascenseur ; besoin auditif → langue des signes. |

## Sponsoring et publicités

| Fonctionnalité | Fonctionnement |
|----------------|----------------|
| Niveaux de sponsor | `niveau_sponsor` (aucun, bronze, argent, or). Les sponsors Or apparaissent en premier (`ORDER BY FIELD(...)`) avec un badge 🥇, sur l'accueil (« Nos sponsors ») et dans la liste. |
| Carrousel | Les publicités actives défilent sur l'accueil avec Swiper (déjà dans Medilab), triées par niveau de sponsor. Bouton Pause ; pas de défilement automatique avec `prefers-reduced-motion` ou le mode lecture facile. |
| Statistiques | Chaque affichage sur l'accueil ou la fiche partenaire augmente `vues`. Le lien passe par `pub-clic.php?id=X` : l'id doit exister, la publicité doit être affichable et le lien une URL http/https valide ; `clics` augmente puis le navigateur est redirigé. En Back office : vues, clics, taux de clic (%) et tri par performance. |
| Expiration | Une publicité dont `date_fin` est passée n'est plus affichée et apparaît « Expirée » en Back office (avec un filtre). Le tableau de bord affiche une alerte pour celles qui expirent dans moins de 7 jours. |

## Dons : campagnes, badges, reçus, notifications

| Fonctionnalité | Fonctionnement |
|----------------|----------------|
| Campagnes | Table `campagne`, CRUD en Back office (validation PHP + JS : objectif entre 100 et 1 000 000 DT, date de fin après la date de début). Un don peut être rattaché à une campagne (`don.campagne_id`). `campagnes.php` : barre de progression (somme des dons **financiers validés** / objectif), jours restants, bouton « Contribuer » qui pré-remplit `faire-don.php` (partenaire + campagne). |
| Besoins urgents | Une campagne en cours marquée `urgence` affiche un bandeau rouge « Besoin urgent » en haut de l'accueil. |
| Badges | Calculés à partir des dons acceptés (financiers validés, physiques validés ou reçus) : 🥉 Bronze (1er don), 🥈 Argent (5 dons ou 200 DT), 🥇 Or (10 dons ou 500 DT), 🩸 Donneur de sang, 🤝 Bénévole. Affichés dans Mon profil et Mes dons avec la progression vers le badge suivant. |
| Don de sang | Après un don de sang validé ou reçu, la date du prochain don possible (3 mois après) est affichée. Une date de disponibilité avant ce jour est refusée en PHP et en JavaScript. |
| Reçu | `recu-don.php?id=X`, réservé au donateur et aux admins (403 sinon). Numéro `VIV-ANNÉE-ID`, bouton « Imprimer / PDF » (`window.print()` + CSS `@media print`), QR code généré en JS (qrcodejs depuis cdnjs) qui renvoie vers le reçu. |
| Notifications | Table `notification`. Quand l'admin valide, refuse ou marque reçu un don, le donateur reçoit une notification. Cloche 🔔 avec le nombre de non lues dans le header, page `mes-notifications.php`, bouton « Tout marquer comme lu ». |

## Tableau de bord et export

- 5 graphiques Chart.js (cdnjs) : dons financiers validés par mois (6 derniers mois), dons physiques par catégorie,
  top 5 des partenaires qui reçoivent le plus, progression des campagnes, taux de clic des publicités.
  Une seule couleur vérifiée (contraste, daltonisme), un `aria-label` et un tableau « Voir les données du graphique » sous chaque graphique.
- Les exports PDF des dons reprennent les filtres appliqués (`includes/filtres-dons.php`) et joignent un QR code de vérification. Les exports PDF partenaires et utilisateurs incluent leurs détails pertinents et un QR code vérifiable sans exposer de données personnelles sur la page publique.

Chart.js et qrcodejs sont chargés depuis cdnjs avec l'attribut `integrity` (SRI) : il faut une connexion Internet.
Sans Internet, le site fonctionne, les graphiques sont remplacés par un message (les tableaux de données restent) et le reçu affiche l'adresse au lieu du QR code.

## Sécurité

- `session.php` est inclus en premier dans chaque page :
  - `session.use_strict_mode`, `session.cookie_httponly` et `session.cookie_samesite=Lax` avant `session_start()` ;
  - expiration après 30 minutes d'inactivité ;
  - `session_regenerate_id(true)` à la connexion et au changement de mot de passe ;
  - en-têtes `X-Frame-Options: DENY` et `X-Content-Type-Options: nosniff` ;
  - fonctions `estConnecte()`, `estAdmin()`, `exigerConnexion()`, `exigerAdmin()`, `creerJeton()`, `verifierJeton($jeton)` (avec `hash_equals`), `champJeton()`, `verifierFormulaire()` et `fermerSession()`.
- `exigerAdmin()` en haut de chaque page du Back office : un utilisateur simple reçoit une erreur 403.
- `exigerConnexion()` relit le compte en base à chaque page : un compte bloqué ou supprimé pendant sa session est déconnecté, et un changement de rôle s'applique tout de suite.
- Un jeton CSRF dans tous les formulaires POST. Suppressions, changements de statut et de rôle se font uniquement en POST.
- Mots de passe hachés avec `password_hash` et vérifiés avec `password_verify`.
- Requêtes préparées PDO partout (`EMULATE_PREPARES` à false). Le tri passe par une liste blanche.
- `htmlspecialchars` à chaque affichage.
- Un utilisateur ne voit que ses propres dons : l'identifiant vient toujours de la session.
- Un admin ne peut pas se supprimer, se bloquer ni changer son propre rôle.
- Il reste toujours au moins un admin actif (`UtilisateurController::estDernierAdmin()`).
- Le reçu d'un don n'est visible que par son donateur ou un admin (sinon erreur 403).
- `accessibilite-enregistrer.php` et « Tout marquer comme lu » : POST + jeton CSRF ; les préférences sont vérifiées (liste blanche).
- `pub-clic.php` ne redirige que vers le lien d'une publicité affichable, et seulement si c'est une URL http/https (pas de redirection ouverte, pas de `javascript:`).
- Données des graphiques passées au JavaScript avec `json_encode` et les options `JSON_HEX_*` (pas d'injection de HTML).
- Export CSV : les cellules qui commencent par `=`, `+`, `-` ou `@` sont précédées d'une apostrophe (injection de formules dans Excel).
- Bibliothèques externes chargées avec `integrity` (SRI) et `crossorigin`.
- Jetons des e-mails et validateur « se souvenir de moi » : seulement leur hash SHA-256 en base, comparaison avec `hash_equals`.
- Pages avec un jeton dans l'adresse : en-tête `Referrer-Policy: no-referrer`.
- Recherche AJAX réservée à l'admin ; le HTML renvoyé passe par `htmlspecialchars` comme la page.
- Export CSV sans mots de passe ; les cellules qui commencent par `=`, `+`, `-` ou `@` sont neutralisées.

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
| `majAccessibilite($profil)`, `classesAccessibilite()` | Garder les préférences d'affichage en session et donner les classes à poser sur `<html>` |
| `ouvrirSession($utilisateur)` | Après une connexion réussie (formulaire ou cookie) : `session_regenerate_id`, remplit `$_SESSION['user']` et enregistre la connexion dans l'historique |

L'utilisateur connecté est dans `$_SESSION['user']` : `id`, `nom`, `prenom`, `email`, `role`, `photo`.

## Validation des saisies

- PHP : `UtilisateurController::validerUtilisateur()` pour les comptes, et une méthode `valider()` dans les autres contrôleurs.
  Les messages s'affichent en rouge sous chaque champ, un message général s'affiche en haut du formulaire,
  et les valeurs saisies sont gardées (sauf les mots de passe).
- JavaScript : `assets/js/validation.js` (Front et Back) vérifie les mêmes règles avant l'envoi. Les formulaires ont l'attribut `novalidate`.

| Champ | Règle |
|-------|-------|
| Nom, prénom | 2 à 50 lettres |
| E-mail | format valide et unique |
| Téléphone | 8 chiffres |
| Mot de passe | au moins 8 caractères, une majuscule et un chiffre, confirmation identique |
| Montant du don | entre 1 et 10000 DT |
| Dates de publicité | `date_fin` après `date_debut` |
| Listes (enum) | valeurs autorisées seulement |
| Lien de publicité | URL valide en http ou https |
| Niveau de sponsor | aucun, bronze, argent ou or |
| Campagne : titre, description | 3 à 150 caractères, 10 à 1000 caractères |
| Campagne : objectif | entre 100 et 1 000 000 DT |
| Campagne : dates | `date_fin` après `date_debut` |
| Don rattaché à une campagne | campagne en cours, du même partenaire que le don |
| Don de sang | date de disponibilité au moins 3 mois après le dernier don de sang validé |
| Préférences de la barre | taille normal / grand / tres-grand, options 0 ou 1 |
| Rôle, statut | valeurs autorisées seulement |
| Captcha | nombre entier, égal à l'addition affichée |
| Photo de profil | jpg, png ou webp (type réel vérifié), 2 Mo maximum |
| Actions groupées | action en liste blanche, au moins une case cochée |
| Journal (filtre) | dates valides, date de fin après la date de début |

## Installation avec XAMPP

1. Copier le dossier `vivora` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans le panneau XAMPP.
3. Ouvrir http://localhost/phpmyadmin, onglet **Importer**, choisir `database/vivora_db.sql` puis **Exécuter**.
   Le script crée la base `vivora_db`, les 14 tables et les données de test (dates calculées à partir du jour de l'import :
   inscriptions et dons répartis sur les 6 derniers mois, campagnes et publicités en cours, historique et journal).
   En ligne de commande : `mysql -u root --default-character-set=utf8mb4 < database/vivora_db.sql`
   (sans `--default-character-set`, les accents sont abîmés sous Windows).
4. Ouvrir http://localhost/vivora/ (sans configuration des e-mails, le site est en mode démo).

La connexion à la base est dans `config.php` (hôte `localhost`, base `vivora_db`, utilisateur `root`, sans mot de passe).

## Comptes de test

| Rôle | E-mail | Mot de passe | Remarque |
|------|--------|--------------|----------|
| Admin | admin@vivora.tn | Admin123! | accès au Back office (graphiques, campagnes, journal, exports CSV) |
| Utilisateur | sami.benali@vivora.tn | Vivora123 | texte grand et contraste fort ; badge Argent (90 % vers Or) ; don de sang récent, donc **bloqué** pendant 3 mois ; 1 notification non lue ; historique de connexion rempli |
| Utilisateur | amira.trabelsi@vivora.tn | Vivora123 | besoin moteur (partenaires adaptés : rampe + ascenseur) ; badges Or et Bénévole |
| Utilisateur | youssef.gharbi@vivora.tn | Vivora123 | **compte bloqué** |
| Utilisateur | nour.mansouri@vivora.tn | Vivora123 | besoin auditif (partenaire adapté : langue des signes), texte très grand et lecture facile ; peut redonner son sang |
| Utilisateur | karim.jaziri@exemple.tn | Vivora123 | **e-mail non vérifié** (connexion refusée, « Renvoyer le lien ») |

Ces comptes sont vérifiés, sauf Karim Jaziri et Fares Belhaj. La base contient aussi 11 autres comptes
`...@exemple.tn` (mot de passe `Vivora123`) inscrits sur les 6 derniers mois, pour la pagination et le graphique.

## Adresses

- Front office : http://localhost/vivora/views/FrontOffice/index.php
- Connexion : http://localhost/vivora/views/FrontOffice/connexion.php
- Back office : http://localhost/vivora/views/BackOffice/dashboard.php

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
│   ├── ProfilAccessibiliteController.php
│   ├── PartenaireController.php
│   ├── PubliciteController.php
│   ├── DonController.php
│   ├── DonPhysiqueController.php
│   ├── CampagneController.php
│   ├── NotificationController.php
│   ├── ConnexionController.php     tentatives, « se souvenir de moi », historique
│   ├── JetonController.php         jetons des e-mails (réinitialisation, vérification)
│   ├── EmailController.php         envoi avec PHPMailer, mode démo
│   └── JournalController.php       journal d'audit
├── models/
│   ├── Utilisateur.php
│   ├── ProfilAccessibilite.php
│   ├── Partenaire.php
│   ├── Publicite.php
│   ├── Don.php
│   ├── DonPhysique.php
│   ├── Campagne.php
│   ├── Notification.php
│   └── JournalAdmin.php
├── lib/PHPMailer/              bibliothèque PHPMailer (src, licence, traduction française)
├── views/
│   ├── erreur-403.php
│   ├── avatar.php              photo de profil ou avatar avec les initiales
│   ├── FrontOffice/
│   │   ├── includes/           header.php, footer.php, lecture-vocale.php, badges.php, badge-sponsor.php, verification-email.php
│   │   ├── assets/             template Medilab + css/vivora.css
│   │   │   └── js/             validation.js, accessibilite.js, lecture-vocale.js, carrousel.js, recu.js, mot-de-passe.js, photo.js
│   │   └── index.php, campagnes.php, faire-don.php, recu-don.php, mes-notifications.php, mot-de-passe-oublie.php, ...
│   └── BackOffice/
│       ├── includes/           header.php, footer.php, partenaire-options.php, campagne-formulaire.php, filtres-dons.php,
│       │                       filtres-utilisateurs.php, lignes-utilisateurs.php, pagination-utilisateurs.php, carte-graphique.php
│       ├── assets/             template AdminLTE + css/vivora-admin.css + js/validation.js, graphiques.js, mot-de-passe.js,
│       │                       recherche-utilisateurs.js, actions-groupees.js
│       └── dashboard.php, campagnes-liste.php, dons-export-pdf.php, journal.php, utilisateurs-*.php, ...
├── uploads/                    images des publicités et logos ; profils/ : photos de profil (un .htaccess bloque les scripts)
├── database/vivora_db.sql      base de données et données de test
└── docs/                       diagrammes PlantUML, explication-code.md
```

## Usage de l'IA

### Module utilisateur (branche `module-utilisateur`)

Le module utilisateur a été réalisé avec l'aide de **Claude** (Claude Code, modèle Claude Opus 5.5, Anthropic).

- **Claude** a écrit le code : la base, `config.php`, `session.php`, le modèle, le contrôleur (CRUD, connexion,
  validation, recherche, rôles, règle du dernier admin), les vues Front et Back office et `validation.js`.
  Au départ, Hiba devait écrire elle-même le CRUD, la connexion, la validation et la liste, avec Claude comme guide.
  Faute de temps avant la validation, elle a demandé à Claude d'écrire aussi ces parties.
  Claude a écrit et lancé les tests (49 vérifications sur http://localhost/vivora/), corrigé les bugs trouvés,
  fusionné `module-utilisateur` dans cette branche en résolvant les conflits, et rédigé la documentation
  (`docs/explication-code.md`).
- **Hiba** a défini le besoin (fonctionnalités, rôles, règles métier, style MVC de l'atelier « Club Sportif », règles Git),
  testé chaque fonctionnalité dans le navigateur et dans phpMyAdmin (c'est elle qui a trouvé le bug de l'inscription
  sans message), et relu le code fichier par fichier avec `docs/explication-code.md`.
- **Ce qu'elle a appris** : le schéma MVC ; pourquoi utiliser des requêtes préparées, `htmlspecialchars`, un jeton CSRF,
  `password_hash` et `session_regenerate_id` ; pourquoi valider en JavaScript et en PHP ;
  et qu'un code généré doit toujours être testé et relu.

### Accessibilité, partenariats et dons : première version

*À compléter par Hiba : préciser quelles parties de la première version (profil d'accessibilité, partenaires,
publicités, dons financiers et physiques, commits du 20/11/2026) ont été écrites avec l'aide de l'IA et lesquelles à la main.*

### Accessibilité, sponsoring et dons : fonctionnalités avancées

Les fonctionnalités avancées (barre d'accessibilité, lecture vocale, navigation clavier, score d'accessibilité,
partenaires adaptés, niveaux de sponsor, carrousel, statistiques et expiration des publicités, campagnes,
besoins urgents, badges, délai du don de sang, reçu avec QR code, notifications, graphiques, export CSV)
ont été réalisées avec **Claude** (Claude Code, modèle Claude Opus 5.5, Anthropic).

- **Hiba** a écrit le cahier des charges complet : la liste des fonctionnalités, les règles métier (seuils des badges,
  délai de 3 mois pour le sang, objectif d'une campagne entre 100 et 1 000 000 DT, taux de clic, alerte à 7 jours),
  les contraintes de sécurité, le style MVC de l'atelier et les règles Git (une branche, un commit par fonctionnalité, pas de `--force`).
- **Claude** a écrit tout le code de ces fonctionnalités (modèles, contrôleurs, vues, JavaScript, CSS, SQL),
  les données de test, les diagrammes mis à jour, ce README et `docs/explication-code.md`.
  Claude a aussi écrit et lancé les tests : requêtes `curl` sur http://localhost/vivora/ (droits, CSRF, XSS, validation PHP)
  et tests dans un navigateur Edge sans interface piloté par script (barre d'accessibilité, lecture vocale, clavier,
  carrousel, QR code, impression, graphiques), puis corrigé les problèmes trouvés (par exemple le reçu illisible
  à l'impression en mode contraste fort).
- **Ce qui reste à faire par Hiba** : tester elle-même chaque fonctionnalité dans son navigateur (en particulier la lecture
  vocale, qui dépend des voix installées), relire le code avec `docs/explication-code.md` et s'entraîner
  avec les questions de tuteur des sections 9 et 18 de `docs/explication-code.md`.

### Module utilisateur : fonctionnalités avancées (sécurité du compte et gestion admin)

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

La fusion de `module-utilisateur` dans cette branche (conflits dans 19 fichiers) a été faite par Claude :
chaque conflit a été résolu en gardant les deux côtés (par exemple `ouvrirSession()` applique aussi le profil d'accessibilité,
et la base `vivora_db.sql` réunit les 14 tables), puis toutes les fonctionnalités ont été retestées.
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
