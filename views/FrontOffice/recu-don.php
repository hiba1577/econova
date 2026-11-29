<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/DonController.php';

exigerConnexion();

$donController = new DonController();
$id = (int) ($_GET['id'] ?? 0);
$don = $donController->getDonDetail($id);

if (!$don) {
    $_SESSION['erreur'] = 'Ce don est introuvable.';
    header('Location: mes-dons.php');
    exit;
}

// Seul le donateur ou un administrateur peut voir le reçu
if ((int) $don['utilisateur_id'] !== (int) $_SESSION['user']['id'] && !estAdmin()) {
    http_response_code(403);
    include __DIR__ . '/../erreur-403.php';
    exit;
}

$numero = $donController->numeroRecu($don);
$statuts = [
    'en_attente' => ['En attente de validation', 'bg-warning text-dark'],
    'valide' => ['Validé', 'bg-success'],
    'refuse' => ['Refusé', 'bg-danger'],
    'recu' => ['Reçu par le partenaire', 'bg-info text-dark']
];
$moyens = ['carte' => 'Carte bancaire', 'virement' => 'Virement', 'especes' => 'Espèces'];

$titre = 'Reçu ' . $numero;
$sousTitre = 'Reçu de votre don à ' . $don['partenaire_nom'];
$pageActive = 'dons';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <div class="actions-recu d-flex flex-wrap gap-2 mb-3">
              <button type="button" class="btn btn-vivora" data-imprimer><i class="bi bi-printer" aria-hidden="true"></i> Imprimer / PDF</button>
              <a href="mes-dons.php" class="btn btn-outline-vivora"><i class="bi bi-arrow-left" aria-hidden="true"></i> Mes dons</a>
            </div>

            <article class="recu-don" id="recu-don" aria-labelledby="titre-recu">
              <header class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
                <div>
                  <p class="nom-site mb-1">Vivora</p>
                  <p class="small mb-0">La santé et le bien-être accessibles à tous<br>Esprit, Ariana - contact@vivora.tn</p>
                </div>
                <div class="text-end">
                  <h2 class="h4 mb-1" id="titre-recu">Reçu de don</h2>
                  <p class="numero-recu mb-0">N° <?= htmlspecialchars($numero) ?></p>
                </div>
              </header>

              <?php $zoneLecture = 'recu-don'; include __DIR__ . '/includes/lecture-vocale.php'; ?>

              <div class="row">
                <div class="col-sm-8">
                  <dl class="row mb-0">
                    <dt class="col-sm-5">Date du don</dt>
                    <dd class="col-sm-7"><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($don['date_don']))) ?></dd>
                    <dt class="col-sm-5">Donateur</dt>
                    <dd class="col-sm-7"><?= $don['utilisateur_nom'] !== null ? htmlspecialchars($don['utilisateur_prenom'] . ' ' . $don['utilisateur_nom']) : 'Compte supprimé' ?></dd>
                    <dt class="col-sm-5">Partenaire</dt>
                    <dd class="col-sm-7"><?= htmlspecialchars($don['partenaire_nom']) ?><br><span class="small"><?= htmlspecialchars($don['partenaire_adresse']) ?></span></dd>
                    <?php if (!empty($don['campagne_titre'])): ?>
                      <dt class="col-sm-5">Campagne</dt>
                      <dd class="col-sm-7"><?= htmlspecialchars($don['campagne_titre']) ?></dd>
                    <?php endif; ?>
                    <dt class="col-sm-5">Type de don</dt>
                    <dd class="col-sm-7"><?= $don['type_don'] === 'physique' ? 'Don physique (' . htmlspecialchars(DonPhysiqueController::CATEGORIES[$don['categorie']]) . ')' : 'Don financier' ?></dd>
                    <?php if ($don['type_don'] === 'financier'): ?>
                      <dt class="col-sm-5">Montant</dt>
                      <dd class="col-sm-7 montant-recu"><?= htmlspecialchars(number_format((float) $don['montant'], 2, ',', ' ')) ?> DT</dd>
                      <dt class="col-sm-5">Paiement</dt>
                      <dd class="col-sm-7"><?= htmlspecialchars($moyens[$don['moyen_paiement']] ?? '-') ?></dd>
                    <?php else: ?>
                      <dt class="col-sm-5">Détail</dt>
                      <dd class="col-sm-7"><?= htmlspecialchars($donController->detail($don)) ?></dd>
                      <?php if ($don['date_disponibilite']): ?>
                        <dt class="col-sm-5">Disponible le</dt>
                        <dd class="col-sm-7"><?= htmlspecialchars(date('d/m/Y', strtotime($don['date_disponibilite']))) ?></dd>
                      <?php endif; ?>
                      <?php if ($don['mode_remise']): ?>
                        <dt class="col-sm-5">Remise</dt>
                        <dd class="col-sm-7"><?= htmlspecialchars(DonPhysiqueController::MODES_REMISE[$don['mode_remise']]) ?></dd>
                      <?php endif; ?>
                    <?php endif; ?>
                    <dt class="col-sm-5">Statut</dt>
                    <dd class="col-sm-7"><span class="badge <?= $statuts[$don['statut']][1] ?>"><?= $statuts[$don['statut']][0] ?></span></dd>
                  </dl>
                </div>
                <div class="col-sm-4 text-center">
                  <div id="qrcode-recu" class="qrcode-recu" data-id="<?= (int) $don['id'] ?>" role="img" aria-label="QR code qui renvoie vers ce reçu"></div>
                  <p class="small mt-2 mb-0">Scannez pour retrouver ce reçu</p>
                </div>
              </div>

              <?php if ($don['statut'] === 'en_attente' || $don['statut'] === 'refuse'): ?>
                <p class="note-recu mt-4 mb-0"><i class="bi bi-info-circle" aria-hidden="true"></i> Ce reçu ne sert de justificatif qu'une fois le don validé par l'équipe Vivora.</p>
              <?php else: ?>
                <p class="note-recu mt-4 mb-0">Merci pour votre générosité. Ce reçu confirme votre don au partenaire indiqué.</p>
              <?php endif; ?>
            </article>
          </div>
        </div>
      </div>
    </section>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha512-CNgIRecGo7nphbeZ04Sc13ka07paqdeTu0WR1IM4kNcpmBAUSHSQX0FslNhTDadL4O5SAGapGt4FodqL8My0mA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script src="assets/js/recu.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
