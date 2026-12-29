# Règles métiers — Module 3 (Rendez-vous santé)

Toutes les règles sont centralisées dans `services/` : les contrôleurs ne font que les appeler.
Les paramètres (horaires, délais, maximums) se changent dans `config/config.php`.

## Règles simples (contraintes et vérifications)
| # | Règle | Où |
|---|---|---|
| RS1 | Nom/prénom : lettres uniquement, 2 à 50 caractères | `ProfessionnelService`, `validation.js` |
| RS2 | E-mail valide et **unique** par professionnel | `ProfessionnelService::valider` |
| RS3 | Téléphone tunisien : 8 chiffres (commence par 2, 3, 4, 5, 7 ou 9) | `Validator::phone` |
| RS4 | Spécialité choisie dans une liste fermée ; tarif entre 0 et 500 DT | `Validator::in / number` |
| RS5 | Un professionnel n'est **réservable que s'il est validé** par l'administrateur | `RendezVousService::valider` (RM1) |
| RS6 | Créneaux de 30 min entre 08:00 et 18:00 | RM2 |
| RS7 | Pas de rendez-vous le dimanche | RM3 |
| RS8 | Réservation au moins 2 h à l'avance, et au plus 60 jours | RM4, RM5 |
| RS9 | Motif obligatoire (5 à 255 caractères) | `Validator::length` |
| RS10 | On ne supprime pas un professionnel qui a des RDV actifs à venir | `ProfessionnelService::peutEtreSupprime` |
| RS11 | Un RDV confirmé à venir ne se supprime pas : il doit d'abord être annulé | `peutEtreSupprime` (RM10) |

## Règles de cohérence (anti-conflits)
| # | Règle |
|---|---|
| RC1 | **Pas de double réservation** : un créneau déjà pris (en attente ou confirmé) pour ce professionnel est refusé (RM6) |
| RC2 | Un patient ne peut pas avoir **deux RDV au même moment** chez deux professionnels (RM7) |
| RC3 | Maximum **2 demandes « en attente »** par patient et par professionnel (RM8) |

## Règles avancées (valeur ajoutée)
| # | Fonctionnalité | Détail |
|---|---|---|
| RA1 | **Disponibilités en temps réel** | Quand le patient choisit une date, `creneaux.js` interroge le serveur (fetch/JSON) et grise les créneaux pris ou trop proches. Un jour fermé est signalé. |
| RA2 | **Prochain créneau libre** | Sur chaque carte et fiche professionnel, calcul du premier créneau disponible sur 21 jours (une seule requête SQL par professionnel). |
| RA3 | **Cycle de vie des rendez-vous** (machine à états) | `en_attente → confirmé / refusé / annulé` ; `confirmé → annulé` ; les autres statuts sont finaux. Toute transition interdite est rejetée (admin et API). |
| RA4 | **Règle des 24 h** | Le patient ne peut modifier ou annuler qu'à plus de 24 h du rendez-vous. Passé ce délai, il doit contacter le cabinet. Une modification remet la demande « en attente » pour reconfirmation. |
| RA5 | **Expiration automatique** | Une demande jamais traitée dont la date est passée devient « expirée » (exécuté à chaque requête). |
| RA6 | **Workflow de validation des professionnels** | Un nouveau professionnel est « en attente » ; seul l'admin le valide ou le refuse (refus impossible s'il a des RDV actifs). |
| RA7 | **Filtres d'inclusion** | Recherche par spécialité, ville, texte et **cabinet accessible (PMR)** — lien direct avec l'objectif ODD 10 du projet. |
| RA8 | **Alerte « moins de 24 h »** | Badge sur les rendez-vous imminents (Front et Back). |
| RA9 | **Tableau de bord statistique** | RDV par statut, spécialités les plus demandées, RDV de la semaine, professionnels à valider (Chart.js). |

## Idées à discuter avec l'enseignante (non implémentées)
- Disponibilités personnalisées par professionnel (table `disponibilite`) au lieu d'horaires communs.
- Espace « Professionnel » : le professionnel confirme lui-même ses RDV (aujourd'hui fait par l'admin).
- Rappel e-mail 24 h avant ; export du rendez-vous au format `.ics` (agenda).
- Liste d'attente quand un professionnel est complet.
