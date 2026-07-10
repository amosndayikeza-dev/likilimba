<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-plus-circle" style="color: var(--gold);"></i> Créer une organisation</h2>
        <a href="/organisations" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <form id="createOrganisationForm">
        <div class="form-row">
            <div class="form-group">
                <label>Nom de l'organisation *</label>
                <input type="text" name="nom" class="form-control" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Adresse</label>
                <input type="text" name="adresse" class="form-control">
            </div>
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" id="submitBtn"><i class="fas fa-save"></i> Enregistrer</button>
            <a href="/organisations" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('createOrganisationForm');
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
        formData.forEach((val, key) => { jsonData[key] = val; });

        fetch('/api/organisations', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(jsonData)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast('success', data.message || 'Organisation créée avec succès !', '/organisations');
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
