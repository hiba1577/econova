      </div>
    </div>
  </main>

  <footer class="app-footer">
    <div class="float-end d-none d-sm-inline">Groupe Econova - 2A9</div>
    <strong>© 2026-2027 <a href="../FrontOffice/index.php" class="text-decoration-none">Vivora</a>.</strong> Santé et bien-être inclusif.
  </footer>

</div>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/adminlte.min.js"></script>
<script src="assets/js/validation.js"></script>
<?php foreach (($jsPage ?? []) as $js): ?>
<script src="<?= htmlspecialchars($js) ?>"></script>
<?php endforeach; ?>
<script src="assets/js/mot-de-passe.js"></script>
</body>
</html>
