<?php
/**
 * VIVORA – Vue Back : Tableau de bord du Module 4
 * Affiche les 4 cartes de statistiques du module Lieux & Événements.
 * Variables attendues depuis EvenementController::adminDashboard() :
 *   $stats (array) – nb_lieux, nb_evenements, evenements_a_venir, lieux_accessibles
 *   $stats['nb_inscriptions'] – total inscriptions
 *   $stats['taux_remplissage_moyen'] – taux moyen de remplissage
 *   $stats['nb_besoins_specifiques'] – inscriptions avec besoin d'accessibilité
 *   $stats['evenement_populaire'] – événement le plus demandé
 *   $dernieresInscriptions (array) – dernières inscriptions reçues
 */

$titreOnglet = 'Tableau de bord – Lieux & Événements';
$pageActive  = 'dashboard';
$menuActif   = 'lieux-evenements';

$titre = $titreOnglet;
$menu = 'le-dashboard';
$cssPage = ['assets/css/lieux-evenements.css'];
include __DIR__ . '/../includes/header.php';
?>


<!-- ── Contenu ───────────────────────────────────────────────── -->
<section class="content">
  <div class="container-fluid">

    <!-- ── Cartes statistiques (Small Boxes AdminLTE) ────────── -->
    <div class="row">

      <!-- Carte 1 : Nombre de lieux -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-vert"
             role="region" aria-label="Statistique : nombre de lieux">
          <div class="inner">
            <h3><?= (int) ($stats['nb_lieux'] ?? 0) ?></h3>
            <p>Lieux enregistrés</p>
          </div>
          <i class="small-box-icon bi bi-geo-alt-fill" aria-hidden="true"></i>
          <a href="lieux-liste.php"
             class="small-box-footer">
            Gérer les lieux
            <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <!-- Carte 2 : Nombre d'événements -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-sarcelle"
             role="region" aria-label="Statistique : nombre d'événements">
          <div class="inner">
            <h3><?= (int) ($stats['nb_evenements'] ?? 0) ?></h3>
            <p>Événements au total</p>
          </div>
          <i class="small-box-icon bi bi-calendar-event-fill" aria-hidden="true"></i>
          <a href="evenements-liste.php"
             class="small-box-footer">
            Gérer les événements
            <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <!-- Carte 3 : Événements à venir -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-corail"
             role="region" aria-label="Statistique : événements à venir">
          <div class="inner">
            <h3><?= (int) ($stats['evenements_a_venir'] ?? 0) ?></h3>
            <p>Événements à venir</p>
          </div>
          <i class="small-box-icon bi bi-clock-fill" aria-hidden="true"></i>
          <a href="evenements-liste.php"
             class="small-box-footer">
            Voir l'agenda
            <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <!-- Carte 4 : Lieux 100 % accessibles -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-clair"
             role="region" aria-label="Statistique : lieux 100 % accessibles">
          <div class="inner">
            <h3><?= (int) ($stats['lieux_accessibles'] ?? 0) ?></h3>
            <p>Lieux 100 % accessibles</p>
          </div>
          <i class="small-box-icon bi bi-award-fill" aria-hidden="true"></i>
          <a href="lieux-liste.php"
             class="small-box-footer"
             style="color: var(--vivora-vert-profond);">
            Voir les lieux
            <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
          </a>
        </div>
      </div>

    </div><!-- Fin row cartes stats -->

    <!-- ── Section actions rapides ───────────────────────────── -->
    <div class="row">

      <!-- Accès rapide Lieux -->
      <div class="col-md-6">
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">
              <i class="bi bi-geo-alt me-2" aria-hidden="true"></i>
              Gestion des lieux
            </h2>
            <div class="card-tools">
              <a href="lieux-liste.php"
                 class="btn btn-sm btn-vivora">
                Voir tout
              </a>
            </div>
          </div>
          <div class="card-body">
            <p>Ajoutez, modifiez ou supprimez des lieux accessibles et renseignez leurs critères d'accessibilité PMR.</p>
            <div class="d-flex gap-2 flex-wrap">
              <a href="lieu-ajout.php"
                 class="btn btn-vivora-cta">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>
                Ajouter un lieu
              </a>
              <a href="lieux-liste.php"
                 class="btn btn-vivora">
                <i class="bi bi-list-ul me-1" aria-hidden="true"></i>
                Liste des lieux
              </a>
            </div>
          </div>
        </div>
      </div>

      <!-- Accès rapide Événements -->
      <div class="col-md-6">
        <div class="card">
          <div class="card-header">
            <h2 class="card-title">
              <i class="bi bi-calendar-event me-2" aria-hidden="true"></i>
              Gestion des événements
            </h2>
            <div class="card-tools">
              <a href="evenements-liste.php"
                 class="btn btn-sm btn-vivora">
                Voir tout
              </a>
            </div>
          </div>
          <div class="card-body">
            <p>Planifiez des événements accessibles, gérez les inscriptions et consultez la liste des participants.</p>
            <div class="d-flex gap-2 flex-wrap">
              <a href="evenement-ajout.php"
                 class="btn btn-vivora-cta">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>
                Ajouter un événement
              </a>
              <a href="evenements-liste.php"
                 class="btn btn-vivora">
                <i class="bi bi-list-ul me-1" aria-hidden="true"></i>
                Liste des événements
              </a>
            </div>
          </div>
        </div>
      </div>

    </div><!-- Fin row actions rapides -->

    <!-- ── Partie avancée : statistiques des inscriptions ───── -->
    <div class="row mt-2">

      <!-- Inscriptions reçues -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-clair" role="region" aria-label="Statistique : total inscriptions">
          <div class="inner" style="color: var(--vivora-vert-profond);">
            <h3 style="color: var(--vivora-vert-profond);"><?= (int) ($stats['nb_inscriptions'] ?? 0) ?></h3>
            <p style="color: var(--vivora-vert-profond);">Inscriptions reçues</p>
          </div>
          <i class="small-box-icon bi bi-person-check-fill" aria-hidden="true"></i>
          <a href="evenements-participations.php"
             class="small-box-footer" style="color: var(--vivora-vert-profond);">
            Voir les participants
            <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <!-- Taux de remplissage moyen -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-clair" role="region" aria-label="Statistique : remplissage moyen">
          <div class="inner" style="color: var(--vivora-vert-profond);">
            <h3 style="color: var(--vivora-vert-profond);"><?= (int) ($stats['taux_remplissage_moyen'] ?? 0) ?>%</h3>
            <p style="color: var(--vivora-vert-profond);">Remplissage moyen</p>
          </div>
          <i class="small-box-icon bi bi-speedometer" aria-hidden="true"></i>
          <a href="evenements-participations.php"
             class="small-box-footer" style="color: var(--vivora-vert-profond);">
            Détail par événement
            <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <!-- Besoins spécifiques -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-clair" role="region" aria-label="Statistique : besoins spécifiques">
          <div class="inner" style="color: var(--vivora-vert-profond);">
            <h3 style="color: var(--vivora-vert-profond);"><?= (int) ($stats['nb_besoins_specifiques'] ?? 0) ?></h3>
            <p style="color: var(--vivora-vert-profond);">Besoins spécifiques déclarés</p>
          </div>
          <i class="small-box-icon bi bi-universal-access" aria-hidden="true"></i>
        </div>
      </div>

      <!-- Événement le plus demandé -->
      <div class="col-lg-3 col-6">
        <div class="small-box bg-vivora-clair" role="region" aria-label="Statistique : événement populaire">
          <div class="inner" style="color: var(--vivora-vert-profond);">
            <?php if (!empty($stats['evenement_populaire'])): ?>
              <h3 style="color: var(--vivora-vert-profond);"><?= (int) $stats['evenement_populaire']['nb_inscrits'] ?></h3>
              <p style="color: var(--vivora-vert-profond);">
                Inscrits – <?= htmlspecialchars($stats['evenement_populaire']['titre']) ?>
              </p>
            <?php else: ?>
              <h3 style="color: var(--vivora-vert-profond);">—</h3>
              <p style="color: var(--vivora-vert-profond);">Aucune inscription pour l'instant</p>
            <?php endif; ?>
          </div>
          <i class="small-box-icon bi bi-trophy-fill" aria-hidden="true"></i>
          <?php if (!empty($stats['evenement_populaire'])): ?>
            <a href="evenement-participants.php?id=<?= (int) $stats['evenement_populaire']['id'] ?>"
               class="small-box-footer" style="color: var(--vivora-vert-profond);">
              Voir ces participants
              <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>

    </div><!-- Fin row partie avancée -->

    <!-- ── Dernières inscriptions ─────────────────────────── -->
    <?php if (!empty($dernieresInscriptions)): ?>
      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h2 class="card-title mb-0">
            <i class="bi bi-clock-history me-2" aria-hidden="true"></i>
            Dernières inscriptions
          </h2>
          <a href="evenements-participations.php"
             class="btn btn-sm btn-vivora">
            Tout voir
          </a>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover mb-0" aria-label="Dernières inscriptions reçues">
              <thead>
                <tr>
                  <th scope="col">Participant</th>
                  <th scope="col">Événement</th>
                  <th scope="col">Besoin d'accessibilité</th>
                  <th scope="col">Date d'inscription</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($dernieresInscriptions as $d): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?></strong></td>
                  <td><?= htmlspecialchars($d['titre_evenement']) ?></td>
                  <td>
                    <?php if (!empty(trim((string) $d['besoin_accessibilite']))): ?>
                      <span class="badge" style="background-color: var(--vivora-sarcelle); color: #fff;">
                        <i class="bi bi-universal-access" aria-hidden="true"></i>
                        Oui
                      </span>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($d['date_inscription'] ?? ($d['created_at'] ?? '')))) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- ── Note ─────────────────────────────────────────────── -->
    <div class="callout callout-info" role="note" aria-label="Note">
      <h3 class="h5">
        <i class="bi bi-info-circle me-2" aria-hidden="true"></i>
        Statistiques dynamiques
      </h3>
      <p class="mb-0">
        Tous les chiffres sont calculés en direct depuis la base de données.
        Le suivi des inscriptions est accessible depuis
        <a href="evenements-participations.php"
           style="color: var(--vivora-sarcelle);">Participants &amp; inscriptions</a> dans le menu.
      </p>
    </div>

  </div><!-- Fin container-fluid -->
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
