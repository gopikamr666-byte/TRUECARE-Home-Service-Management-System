    </main>
  </div>
</div>

<div class="modal-backdrop" id="confirmModal" role="dialog" aria-modal="true">
  <div class="modal-box">
    <h3 style="margin-bottom:0.5rem;">Confirm Action</h3>
    <p id="confirmModalMessage" class="text-muted">Are you sure you want to continue?</p>
    <div style="display:flex;justify-content:flex-end;gap:0.75rem;margin-top:1.25rem;">
      <button type="button" class="btn btn-secondary btn-sm" id="confirmModalNo">Cancel</button>
      <button type="button" class="btn btn-primary btn-sm" id="confirmModalYes">Confirm</button>
    </div>
  </div>
</div>

<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
