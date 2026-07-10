<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-edit" style="color: var(--gold);"></i> Modifier le groupe</h2>
        <a href="/groupes" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <?php if (empty($groupe)): ?>
        <div class="alert alert-danger" style="padding: 20px; background: #FED7D7; border-radius: 8px; color: #9B2C2C;">
            <i class="fas fa-exclamation-circle"></i> Groupe introuvable.
        </div>
    <?php else: ?>
        <?php $p = $groupe['parametres'] ?? []; ?>
        <form action="/api/groupes/<?= htmlspecialchars($groupe['id']) ?>" method="POST" class="ajax-form" id="editGroupeForm">
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="form_token" value="<?= htmlspecialchars($form_token ?? '') ?>">

            <div class="row">
                <div class="col">
                    <div class="form-group">
                        <label>Nom du groupe *</label>
                        <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($groupe['nom'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="col">
                    <div class="form-group">
                        <label>Statut</label>
                        <select name="statut" class="form-control">
                            <option value="ACTIF" <?= ($groupe['statut'] ?? '') === 'ACTIF' ? 'selected' : '' ?>>Actif</option>
                            <option value="FERME" <?= ($groupe['statut'] ?? '') === 'FERME' ? 'selected' : '' ?>>Fermé</option>
                        </select>
                    </div>
                </div>
            </div>

            <hr style="margin: 24px 0; border-color: var(--gray-200);">

            <h4 style="color: var(--primary-dark); margin-bottom: 16px;"><i class="fas fa-cog"></i> Paramètres financiers</h4>

            <div class="row">
                <div class="col">
                    <div class="form-group">
                        <label>Montant de la cotisation (F) *</label>
                        <input type="number" name="montant_cotisation" class="form-control" step="0.01" value="<?= htmlspecialchars($p['montant_cotisation'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="col">
                    <div class="form-group">
                        <label>Fréquence *</label>
                        <select name="frequence" class="form-control" required>
                            <option value="HEBDOMADAIRE" <?= ($p['frequence_cotisation'] ?? '') === 'HEBDOMADAIRE' ? 'selected' : '' ?>>Hebdomadaire</option>
                            <option value="MENSUELLE" <?= ($p['frequence_cotisation'] ?? '') === 'MENSUELLE' ? 'selected' : '' ?>>Mensuelle</option>
                            <option value="TRIMESTRIELLE" <?= ($p['frequence_cotisation'] ?? '') === 'TRIMESTRIELLE' ? 'selected' : '' ?>>Trimestrielle</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col">
                    <div class="form-group">
                        <label>Politique de rétribution *</label>
                        <select name="politique_retribution" class="form-control" required>
                            <option value="PART_EQUITABLE" <?= ($p['politique_retribution'] ?? '') === 'PART_EQUITABLE' ? 'selected' : '' ?>>Part équitable</option>
                            <option value="PONDEREE_PAR_COTISATION" <?= ($p['politique_retribution'] ?? '') === 'PONDEREE_PAR_COTISATION' ? 'selected' : '' ?>>Pondérée par cotisation</option>
                        </select>
                    </div>
                </div>
                <div class="col">
                    <div class="form-group">
                        <label>Durée du cycle (jours) *</label>
                        <input type="number" name="duree_cycle" class="form-control" value="<?= htmlspecialchars($p['duree_cycle_retribution'] ?? '30') ?>" required>
                    </div>
                </div>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-primary" id="submitBtn"><i class="fas fa-save"></i> Mettre à jour</button>
                <a href="/groupes" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php $scripts = <<<JS
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editGroupeForm');
    const submitBtn = document.getElementById('submitBtn');
    let submitting = false;

    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        if (submitting) return;
        submitting = true;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> En cours...';

        const formData = new FormData(form);
        const jsonData = {};
        let method = form.method || 'POST';
        const token = formData.get('form_token');
        formData.forEach((val, key) => {
            if (key === '_method') { method = val; return; }
            if (key === 'form_token') return; // ne pas envoyer le jeton dans le corps
            jsonData[key] = val;
        });

        fetch(form.action, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-Request-Token': token
            },
            body: JSON.stringify(jsonData)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Mise à jour réussie !', '/groupes');
            } else {
                showToast('error', data.error || 'Erreur lors de la mise à jour.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
                submitting = false;
            }
        })
        .catch(err => {
            showToast('error', 'Erreur réseau : ' + err.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Mettre à jour';
            submitting = false;
        });
    });
});
</script>
JS;
?>
