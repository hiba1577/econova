<?php
/**
 * Carte d'activité réutilisée par la liste, la fiche et le programme.
 * Variables attendues : $a (ligne SQL), $activiteController, $besoinsProfil
 */
$recommandee = $activiteController->estRecommandee($a, $besoinsProfil);
$couverts = $activiteController->besoinsCouverts($a);
?>
        <div class="col-lg-4 col-md-6">
          <article class="carte-activite">
            <div class="bandeau couleur-<?= (int) $a['categorie_id'] % 4 ?>" aria-hidden="true">
              <i class="bi <?= htmlspecialchars($a['categorie_icone']) ?>"></i>
              <?php if ($recommandee): ?><span class="badge-recommandee"><i class="bi bi-stars"></i> Pour vous</span><?php endif; ?>
            </div>
            <div class="corps">
              <span class="badge badge-vivora align-self-start mb-2"><?= htmlspecialchars($a['categorie_nom']) ?></span>
              <h3 class="h5"><?= htmlspecialchars($a['nom']) ?></h3>
              <p><?= htmlspecialchars(mb_strimwidth($a['description'], 0, 110, '...')) ?></p>
              <p class="mb-2">
                <span class="pastille-info"><i class="bi bi-calendar-event"></i><?= htmlspecialchars(ActiviteController::JOURS[$a['jour']]) ?></span>
                <span class="pastille-info"><i class="bi bi-clock"></i><?= htmlspecialchars(substr($a['heure'], 0, 5)) ?></span>
                <span class="pastille-info"><i class="bi bi-hourglass-split"></i><?= (int) $a['duree_minutes'] ?> min</span>
              </p>
              <p class="mb-3">
                <?php foreach ($couverts as $infos): ?>
                  <span class="pastille-besoin"><i class="bi <?= $infos[2] ?>" aria-hidden="true"></i> <?= $infos[1] ?></span>
                <?php endforeach; ?>
                <span class="visually-hidden">Adaptée aux besoins : <?= htmlspecialchars(implode(', ', array_map(function ($i) { return strtolower($i[1]); }, $couverts))) ?></span>
              </p>
              <a href="activite-detail.php?id=<?= (int) $a['id'] ?>" class="btn btn-outline-vivora btn-sm mt-auto stretched-link">Voir la fiche<span class="visually-hidden"> de <?= htmlspecialchars($a['nom']) ?></span></a>
            </div>
          </article>
        </div>
