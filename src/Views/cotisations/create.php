<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-plus-circle" style="color: var(--gold);"></i> Nouvelle cotisation</h2>
        <a href="/groupes/<?= $groupe['id'] ?>/cotisations" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <form id="createCotisationForm">
        <div class="form-row">
            <div class="form-group">
                <label>Membre *</label>
                <select name="adhesion_id" class="form-control" required>
                    <option value="">-- Choisir un membre --</option>
                    <?php foreach ($membres as $m): ?>
                        <option value="<?= $m['adhesion_id'] ?>">
                            <?= htmlspecialchars($m['prenom'] . ' ' . $m['nom'] . ' (' . $m['email'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($membres)): ?>
                    <small style="color: var(--danger);">Aucun membre actif dans ce groupe.</small>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Montant (F) *</label>
                <input type="number" name="montant" class="form-control" step="0.01" required>
            </div>
            <div class="form-group">
                <label>Moyen de paiement *</label>
                <select name="moyen_paiement" class="form-control" required>
                    <option value="ESPECES">💰 Espèces</option>
                    <option value="MTN">📱 MTN Mobile Money</option>
                    <option value="ORANGE">📱 Orange Money</option>
                    <option value="BANQUE">🏦 Banque</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Cycle *</label>
                <input type="text" name="cycle" class="form-control" placeholder="ex: Janvier 2026" required>
                <?php if (!empty($cycles)): ?>
                    <small style="color: var(--gray-600);">Cycles existants : <?= implode(', ', array_column($cycles, 'cycle_cotisation')) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label>Description (optionnel)</label>
            <input type="text" name="description" class="form-control" placeholder="ex: Cotisation mensuelle">
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" id="submitBtn" <?= empty($membres) ? 'disabled' : '' ?>>
                <i class="fas fa-save"></i> Enregistrer
            </button>
            <a href="/groupes/<?= $groupe['id'] ?>/cotisations" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
document.getElementById('createCotisationForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enregistrement...';

    const formData = new FormData(this);
    const jsonData = {};
    formData.forEach((val, key) => { jsonData[key] = val; });

    fetch('/api/groupes/<?= $groupe['id'] ?>/cotisations', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(jsonData)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message || 'Cotisation enregistrée !', '/groupes/<?= $groupe['id'] ?>/cotisations');
        } else {
            showToast('error', data.error || 'Erreur lors de l\'enregistrement.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
        }
    })
    .catch(err => {
        showToast('error', 'Erreur réseau : ' + err.message);
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
    });
});
</script>
