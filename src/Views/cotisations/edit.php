<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-edit" style="color: var(--gold);"></i> Modifier la cotisation</h2>
        <a href="/groupes/<?= $groupe['id'] ?>/cotisations" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <div style="margin-bottom: 20px; padding: 16px; background: var(--gray-100); border-radius: 8px;">
        <div style="display: flex; flex-wrap: wrap; gap: 16px;">
            <div><strong>Membre :</strong> <?= htmlspecialchars($cotisation['prenom']) ?> <?= htmlspecialchars($cotisation['nom']) ?></div>
            <div><strong>Email :</strong> <?= htmlspecialchars($cotisation['email']) ?></div>
            <div><strong>Cycle :</strong> <?= htmlspecialchars($cotisation['cycle_cotisation']) ?></div>
            <div><strong>Date :</strong> <?= date('d/m/Y H:i', strtotime($cotisation['date_transaction'])) ?></div>
        </div>
    </div>

    <form id="editCotisationForm" action="/api/cotisations/<?= $cotisation['id'] ?>" method="POST">
        <input type="hidden" name="_method" value="PUT">

        <div class="form-row">
            <div class="form-group">
                <label>Montant (F) *</label>
                <input type="number" name="montant" class="form-control" step="0.01" value="<?= $cotisation['montant'] ?>" required>
            </div>
            <div class="form-group">
                <label>Moyen de paiement *</label>
                <select name="moyen_paiement" class="form-control" required>
                    <option value="ESPECES" <?= $cotisation['moyen_paiement'] === 'ESPECES' ? 'selected' : '' ?>>💰 Espèces</option>
                    <option value="MTN" <?= $cotisation['moyen_paiement'] === 'MTN' ? 'selected' : '' ?>>📱 MTN Mobile Money</option>
                    <option value="ORANGE" <?= $cotisation['moyen_paiement'] === 'ORANGE' ? 'selected' : '' ?>>📱 Orange Money</option>
                    <option value="BANQUE" <?= $cotisation['moyen_paiement'] === 'BANQUE' ? 'selected' : '' ?>>🏦 Banque</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Cycle *</label>
                <input type="text" name="cycle_cotisation" class="form-control" value="<?= htmlspecialchars($cotisation['cycle_cotisation']) ?>" required>
            </div>
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control">
                    <option value="EFFECTUEE" <?= $cotisation['statut'] === 'EFFECTUEE' ? 'selected' : '' ?>>Effectuée</option>
                    <option value="EN_ATTENTE" <?= $cotisation['statut'] === 'EN_ATTENTE' ? 'selected' : '' ?>>En attente</option>
                    <option value="ECHOUE" <?= $cotisation['statut'] === 'ECHOUE' ? 'selected' : '' ?>>Échoué</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Description</label>
            <input type="text" name="description" class="form-control" value="<?= htmlspecialchars($cotisation['description'] ?? '') ?>" placeholder="Description">
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" id="submitBtn"><i class="fas fa-save"></i> Mettre à jour</button>
            <a href="/groupes/<?= $groupe['id'] ?>/cotisations" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
document.getElementById('editCotisationForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> En cours...';

    const formData = new FormData(this);
    const jsonData = {};
    let method = 'PUT';
    formData.forEach((val, key) => {
        if (key === '_method') return;
        jsonData[key] = val;
    });

    fetch(this.action, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(jsonData)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message || 'Cotisation mise à jour !', '/groupes/<?= $groupe['id'] ?>/cotisations');
        } else {
            showToast('error', data.error || 'Erreur lors de la mise à jour.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
        }
    })
    .catch(err => {
        showToast('error', 'Erreur réseau : ' + err.message);
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
    });
});
</script>
