<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-edit" style="color: var(--gold);"></i> Modifier l'organisation</h2>
        <a href="/organisations" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <form action="/api/organisations/<?= $organisation['id'] ?>" method="POST" id="editOrganisationForm">
        <input type="hidden" name="_method" value="PUT">
        <input type="hidden" name="form_token" value="<?= htmlspecialchars($form_token ?? '') ?>">

        <div class="form-row">
            <div class="form-group">
                <label>Nom de l'organisation *</label>
                <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($organisation['nom'] ?? '') ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Adresse</label>
                <input type="text" name="adresse" class="form-control" value="<?= htmlspecialchars($organisation['adresse'] ?? '') ?>">
            </div>
        </div>

        <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary" id="submitBtn"><i class="fas fa-save"></i> Mettre à jour</button>
            <a href="/organisations" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editOrganisationForm');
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
        let method = form.method || 'POST';
        const token = formData.get('form_token');
        formData.forEach((val, key) => {
            if (key === '_method') { method = val; return; }
            if (key === 'form_token') return;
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
                showToast('success', data.message || 'Organisation mise à jour !', '/organisations');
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
