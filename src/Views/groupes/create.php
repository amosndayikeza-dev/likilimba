<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-plus-circle" style="color: var(--gold);"></i> Créer un nouveau groupe</h2>
        <a href="/groupes" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <form action="/api/groupes" method="POST" class="ajax-form" id="createGroupeForm">
        <!-- Jeton anti-double-soumission -->
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($form_token ?? '') ?>">

        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>Nom du groupe *</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Statut</label>
                    <select name="statut" class="form-control">
                        <option value="ACTIF">Actif</option>
                        <option value="FERME">Fermé</option>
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
                    <input type="number" name="montant_cotisation" class="form-control" step="0.01" required>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Fréquence *</label>
                    <select name="frequence" class="form-control" required>
                        <option value="HEBDOMADAIRE">Hebdomadaire</option>
                        <option value="MENSUELLE" selected>Mensuelle</option>
                        <option value="TRIMESTRIELLE">Trimestrielle</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <div class="form-group">
                    <label>Politique de rétribution *</label>
                    <select name="politique_retribution" class="form-control" required>
                        <option value="PART_EQUITABLE">Part équitable</option>
                        <option value="PONDEREE_PAR_COTISATION">Pondérée par cotisation</option>
                    </select>
                </div>
            </div>
            <div class="col">
                <div class="form-group">
                    <label>Durée du cycle (jours) *</label>
                    <input type="number" name="duree_cycle" class="form-control" value="30" required>
                </div>
            </div>
        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn btn-primary" id="submitBtn"><i class="fas fa-save"></i> Enregistrer</button>
            <a href="/groupes" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<?php $scripts = <<<JS
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('createGroupeForm');
    const submitBtn = document.getElementById('submitBtn');
    let submitting = false;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        if (submitting) return;
        submitting = true;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> En cours...';

        const formData = new FormData(form);
        const jsonData = {};
        // Récupérer le jeton depuis le champ caché
        const token = formData.get('form_token');
        formData.forEach((val, key) => { jsonData[key] = val; });

        fetch(form.action, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Request-Token': token  // Envoyer le jeton dans l'en-tête
            },
            body: JSON.stringify(jsonData)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Groupe créé avec succès !', '/groupes');
            } else {
                showToast('error', data.error || 'Erreur lors de la création.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
                submitting = false;
            }
        })
        .catch(err => {
            showToast('error', 'Erreur réseau : ' + err.message);
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Enregistrer';
            submitting = false;
        });
    });
});
</script>
JS;
?>
