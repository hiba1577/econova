# Suivi 2 — Git, GitHub Projects et scénario de démo

## 1. Git : initialiser et pousser
```bash
cd vivora-module3
git init
git branch -M main
git remote add origin https://github.com/<equipe>/vivora.git
git checkout -b feature/module3-rendez-vous
```
Les commits doivent être **réguliers et significatifs** : faites-les au fil de vos séances de travail, pas tous
d'un coup la veille. Découpage conseillé (un commit par étape, message à l'impératif) :

1. `chore: structure MVC et configuration du module 3`
2. `feat(db): schéma vivora_db (professionnel, rendez_vous) + jeux d'essai`
3. `feat(core): connexion PDO singleton, routeur, contrôleur de base`
4. `feat(model): entités Professionnel et RendezVous (POO)`
5. `feat(dao): ProfessionnelDAO avec recherche filtrée et jointure`
6. `feat(dao): RendezVousDAO avec jointure professionnel/utilisateur`
7. `feat(back): CRUD Professionnels (liste, ajout, modification, suppression)`
8. `feat(back): validation / refus des professionnels`
9. `feat(back): CRUD Rendez-vous + confirmer / refuser / annuler`
10. `feat(front): annuaire des professionnels avec filtres`
11. `feat(front): prise de rendez-vous et page « Mes rendez-vous »`
12. `feat(validation): validation JavaScript des formulaires`
13. `feat(validation): validation PHP (Validator) alignée sur le JS`
14. `feat(rules): règles métiers simples (créneaux, dimanche, délais)`
15. `feat(rules): anti double-réservation et règle des 24 h`
16. `feat(rules): disponibilités en temps réel (AJAX) et prochain créneau`
17. `feat(back): tableau de bord statistique`
18. `docs: README, règles métiers`

Ensuite : `git push -u origin feature/module3-rendez-vous`, ouvrir une **Pull Request** vers `main`, et demander
une relecture à un membre de l'équipe avant de fusionner.

## 2. GitHub Projects — Project Board
Créer un Project (vue **Board**) avec les colonnes : `Backlog` · `À faire` · `En cours` · `En revue` · `Terminé`.
Créer une *issue* par carte, assignée à Nour, avec le label `module-3`, puis la lier aux commits (`closes #n`).

| Issue | Colonne conseillée |
|---|---|
| Conception base de données (professionnel, rendez_vous) | Terminé |
| Structure MVC + connexion PDO | Terminé |
| CRUD Professionnel — Back Office | Terminé |
| CRUD Rendez-vous — Back Office | Terminé |
| Annuaire + fiche professionnel — Front Office | Terminé |
| Prise de RDV + Mes rendez-vous — Front Office | Terminé |
| Validation JavaScript des formulaires | Terminé |
| Validation PHP des formulaires | Terminé |
| Règles métiers simples | En revue |
| Règles métiers avancées (créneaux AJAX, 24 h, états) | En revue |
| Intégration du vrai template Medilab (Front) | À faire |
| Intégration du vrai template AdminLTE (Back) | À faire |
| Branchement de l'authentification (Module 1) | À faire |
| Tests et correction de bugs | En cours |
| Disponibilités par professionnel / espace Professionnel | Backlog |

Ajustez les colonnes à la réalité de votre avancement : le tableau doit refléter ce qui est vraiment fait.

## 3. Scénario de démo (5 minutes) pour la séance
1. **Front** : accueil → recherche « Cabinet accessible » → fiche d'un professionnel (prochain créneau libre).
2. **Réservation** : choisir une date → les créneaux pris sont grisés → envoyer. Montrer l'erreur JS (champ vide) puis l'erreur PHP (désactiver JS ou forcer un dimanche).
3. **Règles** : réserver deux fois le même créneau → refus ; 3e demande en attente → refus ; annuler à moins de 24 h → refus.
4. **Mes rendez-vous** : modifier une demande (elle repasse « en attente »), puis annuler.
5. **Back** (se connecter en admin) : dashboard → confirmer une demande → valider un professionnel en attente → tenter de supprimer un professionnel ayant des RDV (refusé).
6. **Code** : montrer `RendezVousService::valider`, un DAO avec sa jointure, et l'historique Git.

## 4. Points à discuter avec l'enseignante
- Les règles avancées proposées (voir `REGLES_METIER.md`) sont-elles suffisantes / pertinentes ?
- Faut-il une table `disponibilite` par professionnel ?
- Qui confirme les rendez-vous : l'admin seul, ou un espace Professionnel dédié ?
