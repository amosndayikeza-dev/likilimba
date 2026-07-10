<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-user-plus" style="color: var(--gold);"></i> Ajouter un membre</h2>
        <a href="/groupes/<?= $groupe['id'] ?>/membres" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <form id="addMembreForm">
        <div class="form-row">
            <div class="form-group">
                <label>Sélectionner un utilisateur *</label>
                <select name="utilisateur_id" class="form-control" required>
                    <option value="">-- Choisir un utilisateur --</option>
                    <?php foreach ($availableUsers as $user): ?>
                        <option value="<?= $user['id'] ?>">
                            <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom'] . ' (' . $user['email'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (empty($availableUsers)): ?>
                    <small style="color: var(--danger);">Aucun utilisateur disponible. <a href="/utilisateurs/creer">Créez-en un</a> d'abord.</small>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Rôle</label>
                <select name="role" class="form-control">
                    <option value="MEMBRE">Membre</option>
                    <option value="GERANT">Gérant</option>
                </select>
            </div>
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" id="submitBtn" <?= empty($availableUsers) ? 'disabled' : '' ?>>
                <i class="fas fa-save"></i> Ajouter
            </button>
            <a href="/groupes/<?= $groupe['id'] ?>/membres" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
document.getElementById('addMembreForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitBtn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ajout...';

    const formData = new FormData(this);
    const jsonData = {};
    formData.forEach((val, key) => { jsonData[key] = val; });

    fetch('/api/groupes/<?= $groupe['id'] ?>/membres', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(jsonData)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('success', data.message || 'Membre ajouté avec succès !', '/groupes/<?= $groupe['id'] ?>/membres');
        } else {
            showToast('error', data.error || 'Erreur lors de l\'ajout.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Ajouter';
        }
    })
    .catch(err => {
        showToast('error', 'Erreur réseau : ' + err.message);
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Ajouter';
    });
});
</script>
