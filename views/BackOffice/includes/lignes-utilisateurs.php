<?php require_once __DIR__ . '/../../avatar.php'; ?>
    <?php if (empty($utilisateurs)): ?>
      <tr><td colspan="10" class="text-center">Aucun utilisateur trouvé.</td></tr>
    <?php endif; ?>
    <?php foreach ($utilisateurs as $u): ?>
      <tr>
        <td>
          <?php if ((int) $u['id'] !== (int) $_SESSION['user']['id']): ?>
            <input class="form-check-input case-utilisateur" type="checkbox" name="ids[]" value="<?= (int) $u['id'] ?>" form="actions-groupees" aria-label="Sélectionner <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>">
          <?php endif; ?>
        </td>
        <td><?= (int) $u['id'] ?></td>
        <td class="text-nowrap"><?= afficherAvatar($u['prenom'], $u['nom'], $u['photo'], 'petit') ?> <?= htmlspecialchars($u['nom'] . ' ' . $u['prenom']) ?></td>
        <td><?= htmlspecialchars($u['email']) ?></td>
        <td><?= htmlspecialchars($u['telephone']) ?></td>
        <td><span class="badge <?= $u['role'] === 'admin' ? 'text-bg-dark' : 'text-bg-secondary' ?>"><?= htmlspecialchars($u['role']) ?></span></td>
        <td><span class="badge <?= $u['statut'] === 'actif' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= $u['statut'] === 'actif' ? 'Actif' : 'Bloqué' ?></span><?php if (!$u['email_verifie']): ?> <span class="badge text-bg-warning">Non vérifié</span><?php endif; ?></td>
        <td>
          <?php if (!empty($u['besoin_visuel'])): ?><i class="bi bi-eye" role="img" aria-label="Visuel" title="Visuel"></i><?php endif; ?>
          <?php if (!empty($u['besoin_moteur'])): ?><i class="bi bi-person-wheelchair" role="img" aria-label="Moteur" title="Moteur"></i><?php endif; ?>
          <?php if (!empty($u['besoin_auditif'])): ?><i class="bi bi-ear" role="img" aria-label="Auditif" title="Auditif"></i><?php endif; ?>
        </td>
        <td><?= htmlspecialchars(date('d/m/Y', strtotime($u['date_inscription']))) ?></td>
        <td class="text-end text-nowrap">
          <a href="utilisateur-detail.php?id=<?= (int) $u['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Détail" aria-label="Détail"><i class="bi bi-eye" aria-hidden="true"></i></a>
          <a href="utilisateur-modifier.php?id=<?= (int) $u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil" aria-hidden="true"></i></a>
          <?php if ((int) $u['id'] !== (int) $_SESSION['user']['id']): ?>
            <form method="post" action="utilisateur-statut.php" class="d-inline">
              <?= champJeton() ?>
              <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <?php if ($u['statut'] === 'actif'): ?>
                <input type="hidden" name="statut" value="bloque">
                <button type="submit" class="btn btn-sm btn-outline-warning" title="Bloquer" aria-label="Bloquer"><i class="bi bi-lock" aria-hidden="true"></i></button>
              <?php else: ?>
                <input type="hidden" name="statut" value="actif">
                <button type="submit" class="btn btn-sm btn-outline-success" title="Réactiver" aria-label="Réactiver"><i class="bi bi-unlock" aria-hidden="true"></i></button>
              <?php endif; ?>
            </form>
            <form method="post" action="utilisateur-role.php" class="d-inline">
              <?= champJeton() ?>
              <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'utilisateur' : 'admin' ?>">
              <button type="submit" class="btn btn-sm btn-outline-dark" title="<?= $u['role'] === 'admin' ? 'Retirer le rôle admin' : 'Rendre admin' ?>" aria-label="<?= $u['role'] === 'admin' ? 'Retirer le rôle admin' : 'Rendre admin' ?>"><i class="bi bi-shield<?= $u['role'] === 'admin' ? '-slash' : '-check' ?>" aria-hidden="true"></i></button>
            </form>
            <form method="post" action="utilisateur-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cet utilisateur ?');">
              <?= champJeton() ?>
              <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer" aria-label="Supprimer"><i class="bi bi-trash" aria-hidden="true"></i></button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
