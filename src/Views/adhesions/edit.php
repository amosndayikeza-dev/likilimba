<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-user-edit" style="color: var(--gold);"></i> Modifier le statut du membre</h2>
        <a href="/groupes/<?= $groupe['id'] ?>/membres" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <div style="margin-bottom: 20px; padding: 16px; background: var(--gray-100); border-radius: 8px;">
        <div style="display: flex; flex-wrap: wrap; gap: 16px;">
            <div><strong>Membre :</strong> <?= htmlspecialchars($adhesion['prenom']) ?> <?= htmlspecialchars($adhesion['nom']) ?></div>
            <div><strong>Email :</strong> <?= htmlspecialchars($adhesion['email']) ?></div>
            <div><strong>Téléphone :</strong> <?= htmlspecialchars($adhesion['telephone']) ?></div>
        </div>
    </div>

    <form id="editAdhesionForm" action="/api/adhesions/<?= $adhesion['id'] ?>" method="POST">
        <input type="hidden" name="_method" value="PUT">

        <div class="form-row">
            <div class="form-group">
                <label>Statut</label>
                <select name="statut" class="form-control">
                    <option value="ACTIF" <?= $adhesion['statut'] === 'ACTIF' ? 'selected' : '' ?>>Actif</option>
                    <option value="SUSPENDU" <?= $adhesion['statut'] === 'SUSPENDU' ? 'selected' : '' ?>>Suspendu</option>
                    <option value="SORTANT" <?= $adhesion['statut'] === 'SORTANT' ? 'selected' : '' ?>>Sortant</option>
                </select>
                <small style="color:var(--gray-600);">Le statut "Sortant" retire définitivement le membre du groupe.</small>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Rôle</label>
                <select name="role" class="form-control">
                    <option value="MEMBRE" <?= $adhesion['role'] === 'MEMBRE' ? 'selected' : '' ?>>Membre</option>
                    <option value="GERANT" <?= $adhesion['role'] === 'GERANT' ? 'selected' : '' ?>>Gérant</option>
                </select>
            </div>
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" id="submitBtn"><i class="fas fa-save"></i> Mettre à jour</button>
            <a href="/groupes/<?= $groupe['id'] ?>/membres" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
// Script simple et robuste pour la soumission du formulaire
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editAdhesionForm');
    const submitBtn = document.getElementById('submitBtn');
    let submitting = false;

    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        if (submitting) return;
        submitting = true;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> En cours...';

        // Récupérer les données du formulaire
        const formData = new FormData(form);
        const jsonData = {};
        let method = 'PUT'; // On force PUT
        formData.forEach((val, key) => {
            if (key === '_method') return; // On ignore _method
            jsonData[key] = val;
        });

        // L'URL est déjà dans l'action du formulaire
        const url = form.action;

        fetch(url, {
            method: 'PUT', // On utilise PUT directement
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(jsonData)
        })
        .then(function(res) {
            return res.json();
        })
        .then(function(data) {
            if (data.success) {
                showToast('success', data.message || 'Mise à jour réussie !', '/groupes/<?= $groupe['id'] ?>/membres');
            } else {
                showToast('error', data.error || 'Erreur lors de la mise à jour.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
                submitting = false;
            }
        })
        .catch(function(err) {
            showToast('error', 'Erreur réseau : ' + err.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
            submitting = false;
        });
    });
});
</script>
