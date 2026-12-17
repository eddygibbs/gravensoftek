  </main>

  <footer class="a-foot">
    <p>Gravensoft Tech CMS &middot; signed in as <?= esc(current_user()['email']) ?></p>
    <p><a href="<?= esc($SITE_BASE) ?>" target="_blank" rel="noopener">Open the website</a></p>
  </footer>

</div><!-- /.a-main -->

<!-- Shared confirmation dialog for destructive actions -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title h5" id="confirmModalLabel">Confirm</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0" data-confirm-message>Are you sure?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" data-confirm-accept>Delete</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= esc($SITE_BASE) ?>assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= esc($SITE_BASE . asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
