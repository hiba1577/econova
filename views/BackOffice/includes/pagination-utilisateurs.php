<?php if ($pages > 1): ?>
  <nav aria-label="Pages de la liste des utilisateurs">
    <ul class="pagination pagination-sm justify-content-center mb-0">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
        <a class="page-link" href="utilisateurs-liste.php?<?= htmlspecialchars(http_build_query(array_merge($filtres, ['page' => $page - 1]))) ?>" data-page="<?= $page - 1 ?>" aria-label="Page précédente">«</a>
      </li>
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="utilisateurs-liste.php?<?= htmlspecialchars(http_build_query(array_merge($filtres, ['page' => $i]))) ?>" data-page="<?= $i ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        </li>
      <?php endfor; ?>
      <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
        <a class="page-link" href="utilisateurs-liste.php?<?= htmlspecialchars(http_build_query(array_merge($filtres, ['page' => $page + 1]))) ?>" data-page="<?= $page + 1 ?>" aria-label="Page suivante">»</a>
      </li>
    </ul>
  </nav>
<?php endif; ?>
