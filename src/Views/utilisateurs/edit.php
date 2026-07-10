<div class="card" style="max-width: 700px; margin: 0 auto;">
    <div class="card-header">
        <h2><i class="fas fa-user-edit" style="color: var(--gold);"></i> Modifier l'utilisateur</h2>
        <a href="/utilisateurs" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <?php if (empty($utilisateur)): ?>
        <div class="alert alert-danger" style="padding: 20px; background: #FED7D7; border-radius: 8px; color: #9B2C2C;">
            <i class="fas fa-exclamation-circle"></i> Utilisateur introuvable.
        </div>
    <?php else: ?>
        <form action="/api/utilisateurs/<?= htmlspecialchars($utilisateur['id']) ?>" method="POST" class="ajax-form">
            <input type="hidden" name="_method" value="PUT">
            
            <div class="row">
                <div class="col">
                    <div class="form-group">
                        <label>Prénom *</label>
                        <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($utilisateur['prenom'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="col">
                    <div class="form-group">
                        <label>Nom *</label>
                        <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($utilisateur['nom'] ?? '') ?>" required>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($utilisateur['email'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="col">
                    <div class="form-group">
                        <label>Téléphone *</label>
                        <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($utilisateur['telephone'] ?? '') ?>" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                <input type="password" name="mot_de_passe" class="form-control" placeholder="Nouveau mot de passe...">
            </div>
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Mettre à jour</button>
                <a href="/utilisateurs" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('.ajax-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            // Désactiver le bouton pour éviter les doubles soumissions
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> En cours...';

            const formData = new FormData(this);
            const jsonData = {};
            let method = this.method || 'POST';
            
            formData.forEach((val, key) => {
                if (key === '_method') { method = val; return; }
                jsonData[key] = val;
            });

            fetch(this.action, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(jsonData)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Popup de succès + redirection après 2s
                    showToast('success', data.message || 'Mise à jour réussie !', '/utilisateurs');
                } else {
                    // Popup d'erreur (on reste sur la page)
                    showToast('error', data.error || 'Une erreur est survenue.');
                    // Réactiver le bouton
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
    }
});
</script>
